<?php

declare(strict_types=1);

require_once __DIR__ . '/EstadoCuentaPdfClaveServicio.php';

function estado_cuenta_pdf_extraer(string $ruta, string $clave = ''): array
{
    if (!is_file($ruta)) {
        return ['ok' => false, 'mensaje' => 'No se encontró el PDF del estado de cuenta.'];
    }

    $raw = file_get_contents($ruta);
    if ($raw === false || $raw === '') {
        return ['ok' => false, 'mensaje' => 'No se pudo leer el PDF del estado de cuenta.'];
    }

    if (!str_starts_with($raw, '%PDF')) {
        return ['ok' => false, 'mensaje' => 'El archivo no es un PDF válido.'];
    }

    $preparado = estado_cuenta_pdf_preparar_clave($raw, $clave);
    if (empty($preparado['ok'])) {
        return $preparado;
    }

    $objetos = estado_cuenta_pdf_objetos($raw, $preparado['cifrado'] ?? null);
    $paginas = estado_cuenta_pdf_paginas($objetos);
    $fragmentos = [];

    if ($paginas === []) {
        foreach ($objetos as $objeto) {
            $contenido = (string) ($objeto['stream'] ?? '');
            if ($contenido !== '' && str_contains($contenido, 'BT')) {
                $fragmentos = array_merge($fragmentos, estado_cuenta_pdf_fragmentos($contenido, 1, []));
            }
        }
        $paginas = $fragmentos === [] ? [] : [1];
    } else {
        foreach ($paginas as $indice => $pagina) {
            $numero = $indice + 1;
            $fuentes = estado_cuenta_pdf_fuentes_pagina($objetos, $pagina);
            foreach (estado_cuenta_pdf_contenidos_pagina($objetos, $pagina) as $contenido) {
                $fragmentos = array_merge($fragmentos, estado_cuenta_pdf_fragmentos($contenido, $numero, $fuentes));
            }
        }
    }

    $lineas = estado_cuenta_pdf_agrupar_lineas($fragmentos);
    if ($lineas === []) {
        return [
            'ok' => false,
            'mensaje' => 'No se pudo leer texto en el PDF. Si es un estado de cuenta escaneado, el archivo tiene que tener texto seleccionable.',
        ];
    }

    return [
        'ok' => true,
        'paginas' => max(1, count($paginas)),
        'lineas' => $lineas,
    ];
}

function estado_cuenta_pdf_objetos(string $raw, ?array $cifrado = null): array
{
    $objetos = [];
    $offset = 0;
    $largo = strlen($raw);
    $encryptId = $cifrado !== null ? estado_cuenta_pdf_encrypt_id($raw) : null;

    while ($offset < $largo && preg_match('/(\d+)\s+(\d+)\s+obj\b/', $raw, $inicio, PREG_OFFSET_CAPTURE, $offset) === 1) {
        $id = (int) $inicio[1][0];
        $gen = (int) $inicio[2][0];
        $cuerpoInicio = $inicio[0][1] + strlen($inicio[0][0]);
        $streamPos = stripos($raw, 'stream', $cuerpoInicio);
        $endobjPos = stripos($raw, 'endobj', $cuerpoInicio);

        if ($endobjPos === false) {
            break;
        }

        $diccionario = '';
        $stream = null;

        if ($streamPos !== false && $streamPos < $endobjPos) {
            $diccionario = substr($raw, $cuerpoInicio, $streamPos - $cuerpoInicio);
            $datosInicio = $streamPos + 6;
            if (substr($raw, $datosInicio, 2) === "\r\n") {
                $datosInicio += 2;
            } elseif (isset($raw[$datosInicio]) && ($raw[$datosInicio] === "\n" || $raw[$datosInicio] === "\r")) {
                $datosInicio += 1;
            }

            $largoStream = estado_cuenta_pdf_largo_stream($diccionario);
            if ($largoStream !== null && $datosInicio + $largoStream <= $largo) {
                $datos = substr($raw, $datosInicio, $largoStream);
                $finStream = stripos($raw, 'endstream', $datosInicio + $largoStream);
            } else {
                $finStream = stripos($raw, 'endstream', $datosInicio);
                $datos = $finStream === false ? '' : substr($raw, $datosInicio, $finStream - $datosInicio);
                $datos = preg_replace("/\r\n$|\n$|\r$/", '', $datos) ?? $datos;
            }

            if ($cifrado !== null && $id !== $encryptId && estado_cuenta_pdf_debe_descifrar($diccionario, $cifrado)) {
                $datos = estado_cuenta_pdf_descifrar_datos($cifrado, $id, $gen, (string) $datos, (string) $cifrado['stm']);
                $diccionario = estado_cuenta_pdf_descifrar_dict($diccionario, $cifrado, $id, $gen);
            }

            $stream = estado_cuenta_pdf_descomprimir($diccionario, (string) $datos);
            $offset = $finStream === false ? $endobjPos + 6 : $finStream + 9;
        } else {
            $diccionario = substr($raw, $cuerpoInicio, $endobjPos - $cuerpoInicio);
            if ($cifrado !== null && $id !== $encryptId && estado_cuenta_pdf_debe_descifrar($diccionario, $cifrado)) {
                $diccionario = estado_cuenta_pdf_descifrar_dict($diccionario, $cifrado, $id, $gen);
            }
            $offset = $endobjPos + 6;
        }

        $objetos[$id] = [
            'id' => $id,
            'gen' => $gen,
            'dict' => $diccionario,
            'stream' => $stream,
        ];
    }

    foreach ($objetos as $objeto) {
        if (!estado_cuenta_pdf_dict_tiene($objeto['dict'], 'Type', 'ObjStm') || !is_string($objeto['stream'])) {
            continue;
        }

        foreach (estado_cuenta_pdf_objetos_comprimidos($objeto) as $interno) {
            $objetos[$interno['id']] = $interno;
        }
    }

    return $objetos;
}

function estado_cuenta_pdf_debe_descifrar(string $diccionario, array $cifrado): bool
{
    if (!empty($cifrado['encrypt_metadata'])) {
        return true;
    }

    return !estado_cuenta_pdf_dict_tiene($diccionario, 'Type', 'Metadata');
}

function estado_cuenta_pdf_objetos_comprimidos(array $objeto): array
{
    $stream = (string) $objeto['stream'];
    $cantidad = estado_cuenta_pdf_dict_entero($objeto['dict'], 'N') ?? 0;
    $primero = estado_cuenta_pdf_dict_entero($objeto['dict'], 'First') ?? 0;
    if ($cantidad <= 0 || $primero <= 0 || $primero > strlen($stream)) {
        return [];
    }

    $cabecera = substr($stream, 0, $primero);
    if (preg_match_all('/(\d+)\s+(\d+)/', $cabecera, $pares, PREG_SET_ORDER) < 1) {
        return [];
    }

    $internos = [];
    $total = min($cantidad, count($pares));
    for ($i = 0; $i < $total; $i++) {
        $id = (int) $pares[$i][1];
        $inicio = $primero + (int) $pares[$i][2];
        $fin = $i + 1 < $total ? $primero + (int) $pares[$i + 1][2] : strlen($stream);
        $internos[] = [
            'id' => $id,
            'dict' => substr($stream, $inicio, max(0, $fin - $inicio)),
            'stream' => null,
        ];
    }

    return $internos;
}

function estado_cuenta_pdf_paginas(array $objetos): array
{
    $paginas = [];
    foreach ($objetos as $objeto) {
        if (estado_cuenta_pdf_dict_tiene($objeto['dict'], 'Type', 'Page')
            && !estado_cuenta_pdf_dict_tiene($objeto['dict'], 'Type', 'Pages')
        ) {
            $paginas[] = $objeto;
        }
    }

    return $paginas;
}

function estado_cuenta_pdf_contenidos_pagina(array $objetos, array $pagina): array
{
    $ids = estado_cuenta_pdf_referencias($pagina['dict'], 'Contents');
    $contenidos = [];

    foreach ($ids as $id) {
        $objeto = $objetos[$id] ?? null;
        if ($objeto === null) {
            continue;
        }
        if (is_string($objeto['stream']) && $objeto['stream'] !== '') {
            $contenidos[] = $objeto['stream'];
        }
    }

    return $contenidos;
}

function estado_cuenta_pdf_fuentes_pagina(array $objetos, array $pagina): array
{
    $recursos = estado_cuenta_pdf_dict_bloque($pagina['dict'], 'Resources');
    if ($recursos === '' && preg_match('/\/Resources\s+(\d+)\s+\d+\s+R/', $pagina['dict'], $ref) === 1) {
        $recursos = (string) (($objetos[(int) $ref[1]]['dict'] ?? ''));
    }

    $fuentesDict = estado_cuenta_pdf_dict_bloque($recursos, 'Font');
    if ($fuentesDict === '' && preg_match('/\/Font\s+(\d+)\s+\d+\s+R/', $recursos, $refFuente) === 1) {
        $fuentesDict = (string) (($objetos[(int) $refFuente[1]]['dict'] ?? ''));
    }

    $fuentes = [];
    if (preg_match_all('/\/([A-Za-z0-9]+)\s+(\d+)\s+\d+\s+R/', $fuentesDict, $pares, PREG_SET_ORDER) < 1) {
        return $fuentes;
    }

    foreach ($pares as $par) {
        $fuente = $objetos[(int) $par[2]] ?? null;
        if ($fuente === null) {
            continue;
        }
        $fuentes[$par[1]] = estado_cuenta_pdf_mapa_fuente($objetos, $fuente);
    }

    return $fuentes;
}

function estado_cuenta_pdf_mapa_fuente(array $objetos, array $fuente): array
{
    $mapa = [];
    $toUnicode = estado_cuenta_pdf_referencias($fuente['dict'], 'ToUnicode');
    foreach ($toUnicode as $id) {
        $cmap = (string) (($objetos[$id]['stream'] ?? ''));
        if ($cmap !== '') {
            $mapa = estado_cuenta_pdf_cmap($cmap);
        }
    }

    return $mapa;
}

function estado_cuenta_pdf_cmap(string $cmap): array
{
    $mapa = [];

    if (preg_match_all('/beginbfchar(.*?)endbfchar/s', $cmap, $bloques) > 0) {
        foreach ($bloques[1] as $bloque) {
            if (preg_match_all('/<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>/', $bloque, $pares, PREG_SET_ORDER) < 1) {
                continue;
            }
            foreach ($pares as $par) {
                $mapa[strtoupper($par[1])] = estado_cuenta_pdf_hex_unicode($par[2]);
            }
        }
    }

    if (preg_match_all('/beginbfrange(.*?)endbfrange/s', $cmap, $rangos) > 0) {
        foreach ($rangos[1] as $bloque) {
            if (preg_match_all('/<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>/', $bloque, $pares, PREG_SET_ORDER) < 1) {
                continue;
            }
            foreach ($pares as $par) {
                $desde = hexdec($par[1]);
                $hasta = hexdec($par[2]);
                $destino = hexdec($par[3]);
                $ancho = strlen($par[1]);
                for ($codigo = $desde; $codigo <= $hasta; $codigo++, $destino++) {
                    $clave = strtoupper(str_pad(dechex($codigo), $ancho, '0', STR_PAD_LEFT));
                    $mapa[$clave] = estado_cuenta_pdf_codigo_unicode($destino);
                }
            }
        }
    }

    return $mapa;
}

function estado_cuenta_pdf_fragmentos(string $contenido, int $pagina, array $fuentes): array
{
    $tokens = estado_cuenta_pdf_tokens($contenido);
    $fragmentos = [];
    $pila = [];
    $enTexto = false;
    $x = 0.0;
    $y = 0.0;
    $inicioLineaX = 0.0;
    $inicioLineaY = 0.0;
    $tamano = 10.0;
    $leading = 12.0;
    $fuente = '';
    $total = count($tokens);

    for ($i = 0; $i < $total; $i++) {
        $token = $tokens[$i];

        if ($token['tipo'] !== 'op') {
            $pila[] = $token;
            continue;
        }

        $op = $token['valor'];

        if ($op === 'BT') {
            $enTexto = true;
            $x = 0.0;
            $y = 0.0;
            $inicioLineaX = 0.0;
            $inicioLineaY = 0.0;
            $pila = [];
            continue;
        }

        if ($op === 'ET') {
            $enTexto = false;
            $pila = [];
            continue;
        }

        if (!$enTexto) {
            $pila = [];
            continue;
        }

        if ($op === 'Tf' && count($pila) >= 2) {
            $tamanoToken = array_pop($pila);
            $fuenteToken = array_pop($pila);
            $tamano = (float) ($tamanoToken['valor'] ?? 10);
            $fuente = (string) ($fuenteToken['valor'] ?? '');
            if ($leading < $tamano) {
                $leading = $tamano * 1.2;
            }
        } elseif ($op === 'Td' && count($pila) >= 2) {
            $dy = (float) array_pop($pila)['valor'];
            $dx = (float) array_pop($pila)['valor'];
            $inicioLineaX += $dx;
            $inicioLineaY += $dy;
            $x = $inicioLineaX;
            $y = $inicioLineaY;
        } elseif ($op === 'TD' && count($pila) >= 2) {
            $dy = (float) array_pop($pila)['valor'];
            $dx = (float) array_pop($pila)['valor'];
            $leading = -$dy;
            $inicioLineaX += $dx;
            $inicioLineaY += $dy;
            $x = $inicioLineaX;
            $y = $inicioLineaY;
        } elseif ($op === 'Tm' && count($pila) >= 6) {
            $f = (float) array_pop($pila)['valor'];
            $e = (float) array_pop($pila)['valor'];
            array_pop($pila);
            array_pop($pila);
            array_pop($pila);
            array_pop($pila);
            $x = $e;
            $y = $f;
            $inicioLineaX = $e;
            $inicioLineaY = $f;
        } elseif ($op === 'T*') {
            $inicioLineaY -= $leading;
            $x = $inicioLineaX;
            $y = $inicioLineaY;
        } elseif ($op === 'TL' && $pila !== []) {
            $leading = (float) array_pop($pila)['valor'];
        } elseif (in_array($op, ['Tj', "'", '"'], true) && $pila !== []) {
            if ($op === "'" || $op === '"') {
                $inicioLineaY -= $leading;
                $x = $inicioLineaX;
                $y = $inicioLineaY;
            }
            $textoToken = array_pop($pila);
            $texto = estado_cuenta_pdf_texto_token($textoToken, $fuentes[$fuente] ?? []);
            if ($texto !== '') {
                $fragmentos[] = [
                    'pagina' => $pagina,
                    'x' => $x,
                    'y' => $y,
                    'tamano' => $tamano,
                    'texto' => $texto,
                ];
                $x += estado_cuenta_pdf_ancho($texto, $tamano);
            }
        } elseif ($op === 'TJ' && $pila !== []) {
            $arreglo = array_pop($pila);
            $partes = is_array($arreglo['valor'] ?? null) ? $arreglo['valor'] : [];
            $texto = '';
            foreach ($partes as $parte) {
                if (($parte['tipo'] ?? '') === 'num') {
                    $ajuste = (float) $parte['valor'];
                    if ($ajuste < -80) {
                        $texto .= ' ';
                    }
                    $x -= ($ajuste / 1000) * $tamano;
                    continue;
                }
                $texto .= estado_cuenta_pdf_texto_token($parte, $fuentes[$fuente] ?? []);
            }
            $texto = trim($texto);
            if ($texto !== '') {
                $fragmentos[] = [
                    'pagina' => $pagina,
                    'x' => $x,
                    'y' => $y,
                    'tamano' => $tamano,
                    'texto' => $texto,
                ];
                $x += estado_cuenta_pdf_ancho($texto, $tamano);
            }
        }

        $pila = [];
    }

    return $fragmentos;
}

function estado_cuenta_pdf_agrupar_lineas(array $fragmentos): array
{
    if ($fragmentos === []) {
        return [];
    }

    usort($fragmentos, static function (array $a, array $b): int {
        return [$a['pagina'], -$a['y'], $a['x']] <=> [$b['pagina'], -$b['y'], $b['x']];
    });

    $lineas = [];
    $actual = null;

    foreach ($fragmentos as $fragmento) {
        $texto = trim(preg_replace('/\s+/u', ' ', (string) $fragmento['texto']) ?? '');
        if ($texto === '') {
            continue;
        }

        $mismaLinea = $actual !== null
            && $actual['pagina'] === $fragmento['pagina']
            && abs($actual['y'] - $fragmento['y']) <= max(2.2, ((float) $fragmento['tamano']) * 0.35);

        if (!$mismaLinea) {
            if ($actual !== null && $actual['texto'] !== '') {
                $lineas[] = $actual;
            }
            $actual = [
                'pagina' => (int) $fragmento['pagina'],
                'y' => (float) $fragmento['y'],
                'texto' => $texto,
                'x' => (float) $fragmento['x'],
            ];
            continue;
        }

        $separador = ($fragmento['x'] - $actual['x']) > 1.5 ? ' ' : '';
        $actual['texto'] .= $separador . $texto;
        $actual['x'] = (float) $fragmento['x'] + estado_cuenta_pdf_ancho($texto, (float) $fragmento['tamano']);
    }

    if ($actual !== null && $actual['texto'] !== '') {
        $lineas[] = $actual;
    }

    $resultado = [];
    $numeroPorPagina = [];
    foreach ($lineas as $linea) {
        $pagina = (int) $linea['pagina'];
        $numeroPorPagina[$pagina] = ($numeroPorPagina[$pagina] ?? 0) + 1;
        $texto = trim((string) $linea['texto']);
        if ($texto === '') {
            continue;
        }
        $resultado[] = [
            'pagina' => $pagina,
            'numero_linea' => $numeroPorPagina[$pagina],
            'texto' => mb_substr($texto, 0, 1000),
        ];
    }

    return $resultado;
}

function estado_cuenta_pdf_tokens(string $contenido): array
{
    $tokens = [];
    $largo = strlen($contenido);
    $i = 0;

    while ($i < $largo) {
        $c = $contenido[$i];

        if ($c === ' ' || $c === "\n" || $c === "\r" || $c === "\t" || $c === "\f" || $c === "\0") {
            $i++;
            continue;
        }

        if ($c === '%') {
            while ($i < $largo && $contenido[$i] !== "\n" && $contenido[$i] !== "\r") {
                $i++;
            }
            continue;
        }

        if ($c === '(') {
            [$valor, $i] = estado_cuenta_pdf_leer_literal($contenido, $i);
            $tokens[] = ['tipo' => 'str', 'valor' => $valor];
            continue;
        }

        if ($c === '<' && ($contenido[$i + 1] ?? '') !== '<') {
            [$valor, $i] = estado_cuenta_pdf_leer_hex($contenido, $i);
            $tokens[] = ['tipo' => 'hex', 'valor' => $valor];
            continue;
        }

        if ($c === '[') {
            $i++;
            $items = [];
            while ($i < $largo && $contenido[$i] !== ']') {
                if ($contenido[$i] === ' ' || $contenido[$i] === "\n" || $contenido[$i] === "\r" || $contenido[$i] === "\t") {
                    $i++;
                    continue;
                }
                if ($contenido[$i] === '(') {
                    [$valor, $i] = estado_cuenta_pdf_leer_literal($contenido, $i);
                    $items[] = ['tipo' => 'str', 'valor' => $valor];
                    continue;
                }
                if ($contenido[$i] === '<' && ($contenido[$i + 1] ?? '') !== '<') {
                    [$valor, $i] = estado_cuenta_pdf_leer_hex($contenido, $i);
                    $items[] = ['tipo' => 'hex', 'valor' => $valor];
                    continue;
                }
                if (preg_match('/[+\-]?(?:\d+\.\d*|\.\d+|\d+)/', $contenido, $num, 0, $i) === 1 && strpos($contenido, $num[0], $i) === $i) {
                    $items[] = ['tipo' => 'num', 'valor' => $num[0]];
                    $i += strlen($num[0]);
                    continue;
                }
                $i++;
            }
            if ($i < $largo && $contenido[$i] === ']') {
                $i++;
            }
            $tokens[] = ['tipo' => 'arr', 'valor' => $items];
            continue;
        }

        if ($c === '/' ) {
            $i++;
            $nombre = '';
            while ($i < $largo && !preg_match('/[\s\[\]()<>\/%]/', $contenido[$i])) {
                $nombre .= $contenido[$i];
                $i++;
            }
            $tokens[] = ['tipo' => 'name', 'valor' => $nombre];
            continue;
        }

        if (preg_match('/[+\-]?(?:\d+\.\d*|\.\d+|\d+)/', $contenido, $num, 0, $i) === 1 && strpos($contenido, $num[0], $i) === $i) {
            $tokens[] = ['tipo' => 'num', 'valor' => $num[0]];
            $i += strlen($num[0]);
            continue;
        }

        if (preg_match('/[A-Za-z*\'"]+/', $contenido, $op, 0, $i) === 1 && strpos($contenido, $op[0], $i) === $i) {
            $tokens[] = ['tipo' => 'op', 'valor' => $op[0]];
            $i += strlen($op[0]);
            continue;
        }

        $i++;
    }

    return $tokens;
}

function estado_cuenta_pdf_leer_literal(string $contenido, int $inicio): array
{
    $i = $inicio + 1;
    $largo = strlen($contenido);
    $valor = '';
    $nivel = 1;

    while ($i < $largo && $nivel > 0) {
        $c = $contenido[$i];
        if ($c === '\\') {
            $siguiente = $contenido[$i + 1] ?? '';
            $mapa = ['n' => "\n", 'r' => "\r", 't' => "\t", 'b' => "\x08", 'f' => "\x0c", '(' => '(', ')' => ')', '\\' => '\\'];
            if (isset($mapa[$siguiente])) {
                $valor .= $mapa[$siguiente];
                $i += 2;
                continue;
            }
            if (preg_match('/[0-7]{1,3}/', substr($contenido, $i + 1, 3), $oct) === 1) {
                $valor .= chr(octdec($oct[0]));
                $i += 1 + strlen($oct[0]);
                continue;
            }
            $i += 2;
            continue;
        }
        if ($c === '(') {
            $nivel++;
            $valor .= $c;
            $i++;
            continue;
        }
        if ($c === ')') {
            $nivel--;
            if ($nivel === 0) {
                $i++;
                break;
            }
            $valor .= $c;
            $i++;
            continue;
        }
        $valor .= $c;
        $i++;
    }

    return [$valor, $i];
}

function estado_cuenta_pdf_leer_hex(string $contenido, int $inicio): array
{
    $fin = strpos($contenido, '>', $inicio + 1);
    if ($fin === false) {
        return ['', strlen($contenido)];
    }

    $hex = preg_replace('/\s+/', '', substr($contenido, $inicio + 1, $fin - $inicio - 1)) ?? '';
    if (strlen($hex) % 2 === 1) {
        $hex .= '0';
    }

    return [$hex, $fin + 1];
}

function estado_cuenta_pdf_texto_token(array $token, array $mapa): string
{
    $tipo = (string) ($token['tipo'] ?? '');
    if ($tipo === 'hex') {
        return estado_cuenta_pdf_decodificar_hex((string) $token['valor'], $mapa);
    }
    if ($tipo === 'str') {
        return estado_cuenta_pdf_decodificar_bytes((string) $token['valor'], $mapa);
    }

    return '';
}

function estado_cuenta_pdf_decodificar_hex(string $hex, array $mapa): string
{
    if ($mapa !== []) {
        $ancho = strlen((string) array_key_first($mapa));
        $texto = '';
        for ($i = 0; $i + $ancho <= strlen($hex); $i += $ancho) {
            $clave = strtoupper(substr($hex, $i, $ancho));
            $texto .= $mapa[$clave] ?? '';
        }
        return $texto;
    }

    $bytes = hex2bin($hex);
    if ($bytes === false) {
        return '';
    }

    if (str_starts_with($bytes, "\xFE\xFF")) {
        $convertido = mb_convert_encoding(substr($bytes, 2), 'UTF-8', 'UTF-16BE');
        return is_string($convertido) ? $convertido : '';
    }

    return estado_cuenta_pdf_decodificar_bytes($bytes, []);
}

function estado_cuenta_pdf_decodificar_bytes(string $bytes, array $mapa): string
{
    if ($mapa !== []) {
        $ancho = max(2, strlen((string) array_key_first($mapa)));
        $hex = strtoupper(bin2hex($bytes));
        $texto = '';
        for ($i = 0; $i + $ancho <= strlen($hex); $i += $ancho) {
            $texto .= $mapa[substr($hex, $i, $ancho)] ?? '';
        }
        if ($texto !== '') {
            return $texto;
        }
    }

    if (str_starts_with($bytes, "\xFE\xFF")) {
        $convertido = mb_convert_encoding(substr($bytes, 2), 'UTF-8', 'UTF-16BE');
        return is_string($convertido) ? $convertido : '';
    }

    if (mb_check_encoding($bytes, 'UTF-8') && preg_match('/[^\x20-\x7E]/', $bytes) === 1) {
        return $bytes;
    }

    $convertido = mb_convert_encoding($bytes, 'UTF-8', 'Windows-1252');
    return is_string($convertido) ? $convertido : $bytes;
}

function estado_cuenta_pdf_hex_unicode(string $hex): string
{
    $hex = strtoupper($hex);
    if (strlen($hex) % 4 !== 0) {
        $hex = str_pad($hex, (int) (ceil(strlen($hex) / 4) * 4), '0', STR_PAD_LEFT);
    }

    $texto = '';
    for ($i = 0; $i < strlen($hex); $i += 4) {
        $texto .= estado_cuenta_pdf_codigo_unicode(hexdec(substr($hex, $i, 4)));
    }

    return $texto;
}

function estado_cuenta_pdf_codigo_unicode(int $codigo): string
{
    if ($codigo <= 0) {
        return '';
    }

    $convertido = mb_convert_encoding(pack('N', $codigo), 'UTF-8', 'UTF-32BE');
    return is_string($convertido) ? $convertido : '';
}

function estado_cuenta_pdf_ancho(string $texto, float $tamano): float
{
    return max(1, mb_strlen($texto)) * $tamano * 0.48;
}

function estado_cuenta_pdf_descomprimir(string $diccionario, string $datos): string
{
    if (preg_match('/\/Filter\s*\/FlateDecode\b/', $diccionario) === 1
        || preg_match('/\/Filter\s*\[\s*\/FlateDecode\s*\]/', $diccionario) === 1
    ) {
        $plano = @gzuncompress($datos);
        if ($plano === false) {
            $plano = @gzinflate($datos);
        }
        if ($plano === false) {
            $plano = @gzinflate(substr($datos, 2));
        }
        return $plano === false ? '' : $plano;
    }

    return $datos;
}

function estado_cuenta_pdf_largo_stream(string $diccionario): ?int
{
    if (preg_match('/\/Length\s+(\d+)(?!\s+\d+\s+R)/', $diccionario, $m) === 1) {
        return (int) $m[1];
    }

    return null;
}

function estado_cuenta_pdf_dict_tiene(string $dict, string $clave, string $valor): bool
{
    return preg_match('/\/' . preg_quote($clave, '/') . '\s*\/' . preg_quote($valor, '/') . '\b/', $dict) === 1;
}

function estado_cuenta_pdf_dict_entero(string $dict, string $clave): ?int
{
    if (preg_match('/\/' . preg_quote($clave, '/') . '\s+(\d+)/', $dict, $m) === 1) {
        return (int) $m[1];
    }

    return null;
}

function estado_cuenta_pdf_referencias(string $dict, string $clave): array
{
    if (preg_match('/\/' . preg_quote($clave, '/') . '\s*\[(.*?)\]/s', $dict, $bloque) === 1) {
        preg_match_all('/(\d+)\s+\d+\s+R/', $bloque[1], $refs);
        return array_map('intval', $refs[1] ?? []);
    }

    if (preg_match('/\/' . preg_quote($clave, '/') . '\s+(\d+)\s+\d+\s+R/', $dict, $ref) === 1) {
        return [(int) $ref[1]];
    }

    return [];
}

function estado_cuenta_pdf_dict_bloque(string $dict, string $clave): string
{
    $marca = '/' . $clave;
    $pos = strpos($dict, $marca);
    if ($pos === false) {
        return '';
    }

    $inicio = strpos($dict, '<<', $pos);
    if ($inicio === false) {
        return '';
    }

    $nivel = 0;
    $largo = strlen($dict);
    for ($i = $inicio; $i < $largo - 1; $i++) {
        if ($dict[$i] === '<' && $dict[$i + 1] === '<') {
            $nivel++;
            $i++;
            continue;
        }
        if ($dict[$i] === '>' && $dict[$i + 1] === '>') {
            $nivel--;
            $i++;
            if ($nivel === 0) {
                return substr($dict, $inicio, $i - $inicio + 1);
            }
        }
    }

    return '';
}

function estado_cuenta_interpretar_linea(string $texto): array
{
    $fecha = null;
    $descripcion = null;
    $monto = null;
    $saldo = null;

    if (preg_match('/^(\d{1,2}[\/\-]\d{1,2}(?:[\/\-]\d{2,4})?)\b(.*)$/u', $texto, $m) === 1) {
        $fecha = estado_cuenta_fecha_iso($m[1]);
        $resto = trim($m[2]);
    } else {
        $resto = $texto;
    }

    if (preg_match_all('/-?\d{1,3}(?:[.,]\d{3})*[.,]\d{2}|-?\d+[.,]\d{2}/', $resto, $montos) > 0) {
        $valores = array_map('estado_cuenta_monto_decimal', $montos[0]);
        if (count($valores) >= 2) {
            $saldo = $valores[count($valores) - 1];
            $monto = $valores[count($valores) - 2];
        } elseif (count($valores) === 1 && $fecha !== null) {
            $monto = $valores[0];
        }

        $descripcion = trim((string) preg_replace('/-?\d{1,3}(?:[.,]\d{3})*[.,]\d{2}|-?\d+[.,]\d{2}/', '', $resto));
        $descripcion = trim(preg_replace('/\s+/u', ' ', $descripcion) ?? $descripcion);
        if ($descripcion === '') {
            $descripcion = null;
        }
    }

    return [
        'fecha' => $fecha,
        'descripcion' => $descripcion,
        'monto' => $monto,
        'saldo' => $saldo,
    ];
}

function estado_cuenta_fecha_iso(string $fecha): ?string
{
    $fecha = str_replace('-', '/', $fecha);
    $partes = explode('/', $fecha);
    if (count($partes) < 2) {
        return null;
    }

    $dia = (int) $partes[0];
    $mes = (int) $partes[1];
    $anio = isset($partes[2]) ? (int) $partes[2] : (int) date('Y');
    if ($anio < 100) {
        $anio += 2000;
    }

    if (!checkdate($mes, $dia, $anio)) {
        return null;
    }

    return sprintf('%04d-%02d-%02d', $anio, $mes, $dia);
}

function estado_cuenta_monto_decimal(string $monto): float
{
    $monto = trim($monto);
    $negativo = str_starts_with($monto, '-');
    $monto = ltrim($monto, '-');

    if (preg_match('/,\d{2}$/', $monto) === 1) {
        $monto = str_replace('.', '', $monto);
        $monto = str_replace(',', '.', $monto);
    } else {
        $monto = str_replace(',', '', $monto);
    }

    $valor = (float) $monto;
    return $negativo ? -$valor : $valor;
}
