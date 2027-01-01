<?php

declare(strict_types=1);

require_once __DIR__ . '/EstadoCuentaPdfClaveServicio.php';

function estado_cuenta_pdf_normalizar(string $raw): ?string
{
    if (str_starts_with($raw, "\xEF\xBB\xBF")) {
        $raw = substr($raw, 3);
    }

    $raw = ltrim($raw, "\r\n\t \0");
    if (str_starts_with($raw, '%PDF')) {
        return $raw;
    }

    $pos = strpos(substr($raw, 0, 1024), '%PDF');
    if ($pos === false) {
        return null;
    }

    return substr($raw, $pos);
}

function estado_cuenta_pdf_preparar_lectura(): void
{
    @set_time_limit(180);
    @ini_set('memory_limit', '256M');
    @ignore_user_abort(true);
}

function estado_cuenta_pdf_extraer(string $ruta, string $clave = ''): array
{
    estado_cuenta_pdf_preparar_lectura();

    if (!is_file($ruta)) {
        return ['ok' => false, 'mensaje' => 'No se encontró el PDF del estado de cuenta.'];
    }

    $raw = file_get_contents($ruta);
    if ($raw === false || $raw === '') {
        return ['ok' => false, 'mensaje' => 'No se pudo leer el PDF del estado de cuenta.'];
    }

    $raw = estado_cuenta_pdf_normalizar($raw);
    if ($raw === null) {
        return ['ok' => false, 'mensaje' => 'El archivo no es un PDF válido.'];
    }

    $preparado = estado_cuenta_pdf_preparar_clave($raw, $clave);
    if (empty($preparado['ok'])) {
        return $preparado;
    }

    $objetos = estado_cuenta_pdf_objetos($raw, $preparado['cifrado'] ?? null);
    unset($raw);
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
            foreach (estado_cuenta_pdf_formularios_pagina($objetos, $pagina) as $formulario) {
                $fuentesFormulario = array_merge($fuentes, estado_cuenta_pdf_fuentes_pagina($objetos, $formulario));
                $stream = (string) ($formulario['stream'] ?? '');
                if ($stream !== '') {
                    $fragmentos = array_merge($fragmentos, estado_cuenta_pdf_fragmentos($stream, $numero, $fuentesFormulario));
                }
            }
        }
    }

    if ($fragmentos === []) {
        foreach ($objetos as $objeto) {
            $contenido = (string) ($objeto['stream'] ?? '');
            if ($contenido !== '' && (str_contains($contenido, 'BT') || str_contains($contenido, 'Tj') || str_contains($contenido, 'TJ'))) {
                $fragmentos = array_merge($fragmentos, estado_cuenta_pdf_fragmentos($contenido, 1, []));
            }
        }
        if ($fragmentos !== [] && $paginas === []) {
            $paginas = [1];
        }
    }

    if (estado_cuenta_pdf_resumen_lineas($fragmentos) !== []) {
        return [
            'ok' => false,
            'mensaje' => 'Este PDF es un resumen de operaciones. Súbelo en Banco > Resumen.',
        ];
    }

    $lineas = estado_cuenta_pdf_agrupar_lineas($fragmentos);
    if ($lineas === []) {
        return [
            'ok' => false,
            'mensaje' => 'Este PDF no tiene texto seleccionable. Sube el original del banco y, si pide contraseña, escríbela. La copia impresa no sirve porque el texto queda como imagen.',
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

            if (estado_cuenta_pdf_dict_tiene($diccionario, 'Subtype', 'Image')) {
                $stream = null;
            } else {
                if ($cifrado !== null && $id !== $encryptId && estado_cuenta_pdf_debe_descifrar($diccionario, $cifrado)) {
                    $datos = estado_cuenta_pdf_descifrar_datos($cifrado, $id, $gen, (string) $datos, (string) $cifrado['stm']);
                    $diccionario = estado_cuenta_pdf_descifrar_dict($diccionario, $cifrado, $id, $gen);
                }

                $stream = estado_cuenta_pdf_descomprimir($diccionario, (string) $datos);
            }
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

function estado_cuenta_pdf_formularios_pagina(array $objetos, array $pagina): array
{
    $vistos = [];
    return estado_cuenta_pdf_formularios($objetos, (string) $pagina['dict'], $vistos);
}

function estado_cuenta_pdf_formularios(array $objetos, string $dict, array &$vistos): array
{
    $recursos = estado_cuenta_pdf_dict_bloque($dict, 'Resources');
    if ($recursos === '' && preg_match('/\/Resources\s+(\d+)\s+\d+\s+R/', $dict, $ref) === 1) {
        $recursos = (string) (($objetos[(int) $ref[1]]['dict'] ?? ''));
    }

    $bloque = estado_cuenta_pdf_dict_bloque($recursos, 'XObject');
    if ($bloque === '' && preg_match('/\/XObject\s+(\d+)\s+\d+\s+R/', $recursos, $refX) === 1) {
        $bloque = (string) (($objetos[(int) $refX[1]]['dict'] ?? ''));
    }

    $formularios = [];
    if (preg_match_all('/\/[A-Za-z0-9]+\s+(\d+)\s+\d+\s+R/', $bloque, $refs) < 1) {
        return $formularios;
    }

    foreach ($refs[1] as $idTexto) {
        $id = (int) $idTexto;
        if (isset($vistos[$id]) || !isset($objetos[$id])) {
            continue;
        }
        $objeto = $objetos[$id];
        if (!estado_cuenta_pdf_dict_tiene((string) $objeto['dict'], 'Subtype', 'Form')) {
            continue;
        }
        $vistos[$id] = true;
        $formularios[] = $objeto;
        foreach (estado_cuenta_pdf_formularios($objetos, (string) $objeto['dict'], $vistos) as $interno) {
            $formularios[] = $interno;
        }
    }

    return $formularios;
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
    $i = 0;
    $largo = strlen($contenido);

    while ($i < $largo) {
        if (!$enTexto) {
            if (!estado_cuenta_pdf_buscar_bt($contenido, $i, $largo)) {
                break;
            }
            $enTexto = true;
            $x = 0.0;
            $y = 0.0;
            $inicioLineaX = 0.0;
            $inicioLineaY = 0.0;
            $pila = [];
            continue;
        }

        $token = estado_cuenta_pdf_siguiente_token($contenido, $i, $largo);
        if ($token === null) {
            break;
        }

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

function estado_cuenta_pdf_extraer_resumen(string $ruta, string $clave = ''): array
{
    estado_cuenta_pdf_preparar_lectura();

    if (!is_file($ruta)) {
        return ['ok' => false, 'mensaje' => 'No se encontró el PDF del resumen.'];
    }

    $raw = file_get_contents($ruta);
    if ($raw === false || $raw === '') {
        return ['ok' => false, 'mensaje' => 'No se pudo leer el PDF del resumen.'];
    }

    $raw = estado_cuenta_pdf_normalizar($raw);
    if ($raw === null) {
        return ['ok' => false, 'mensaje' => 'El archivo no es un PDF válido.'];
    }

    $preparado = estado_cuenta_pdf_preparar_clave($raw, $clave);
    if (empty($preparado['ok'])) {
        return $preparado;
    }

    $objetos = estado_cuenta_pdf_objetos($raw, $preparado['cifrado'] ?? null);
    unset($raw);
    $paginas = estado_cuenta_pdf_paginas($objetos);
    $fragmentos = [];
    foreach ($paginas as $indice => $pagina) {
        $numero = $indice + 1;
        $fuentes = estado_cuenta_pdf_fuentes_pagina($objetos, $pagina);
        foreach (estado_cuenta_pdf_contenidos_pagina($objetos, $pagina) as $contenido) {
            $fragmentos = array_merge($fragmentos, estado_cuenta_pdf_fragmentos($contenido, $numero, $fuentes));
        }
        foreach (estado_cuenta_pdf_formularios_pagina($objetos, $pagina) as $formulario) {
            $fuentesFormulario = array_merge($fuentes, estado_cuenta_pdf_fuentes_pagina($objetos, $formulario));
            $stream = (string) ($formulario['stream'] ?? '');
            if ($stream !== '') {
                $fragmentos = array_merge($fragmentos, estado_cuenta_pdf_fragmentos($stream, $numero, $fuentesFormulario));
            }
        }
    }

    $lineas = estado_cuenta_pdf_resumen_lineas($fragmentos);
    if ($lineas === []) {
        return ['ok' => false, 'mensaje' => 'Este PDF no es un resumen de operaciones del banco.'];
    }

    return [
        'ok' => true,
        'paginas' => max(1, count($paginas)),
        'lineas' => $lineas,
    ];
}

function estado_cuenta_pdf_resumen_lineas(array $fragmentos): array
{
    $hayFecha = false;
    $hayCausal = false;
    $hayOperacion = false;
    foreach ($fragmentos as $fragmento) {
        $texto = strtoupper(trim((string) ($fragmento['texto'] ?? '')));
        if ($texto === 'FECHA') {
            $hayFecha = true;
        } elseif ($texto === 'CAUSAL') {
            $hayCausal = true;
        } elseif ($texto === 'NRO_OPERACION') {
            $hayOperacion = true;
        }
    }
    if (!$hayFecha || !$hayCausal || !$hayOperacion) {
        return [];
    }

    $cabeceras = estado_cuenta_pdf_cabeceras_resumen($fragmentos);
    $filas = [];
    foreach ($fragmentos as $fragmento) {
        $texto = trim(preg_replace('/\s+/u', ' ', (string) ($fragmento['texto'] ?? '')) ?? '');
        if ($texto === '') {
            continue;
        }
        $pagina = (int) ($fragmento['pagina'] ?? 1);
        $y = (float) ($fragmento['y'] ?? 0);
        $clave = $pagina . ':' . (string) round($y, 0);
        $x = (float) ($fragmento['x'] ?? 0);
        $columna = $cabeceras === []
            ? estado_cuenta_pdf_columna_resumen($x)
            : estado_cuenta_pdf_ajustar_columna_resumen(
                estado_cuenta_pdf_columna_por_cabeceras($x, $cabeceras),
                $texto,
                $x,
                $cabeceras
            );
        $filas[$clave]['pagina'] = $pagina;
        $filas[$clave]['y'] = $y;
        $filas[$clave]['cols'][$columna][] = $texto;
    }

    $operaciones = [];
    $continuaciones = [];
    foreach ($filas as $fila) {
        $fecha = trim(implode(' ', $fila['cols']['fecha'] ?? []));
        if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $fecha) === 1) {
            $operaciones[] = $fila;
            continue;
        }
        $continuaciones[] = $fila;
    }

    foreach ($continuaciones as $continuacion) {
        $mejor = null;
        $distancia = 999.0;
        foreach ($operaciones as $indice => $operacion) {
            if ((int) $operacion['pagina'] !== (int) $continuacion['pagina']) {
                continue;
            }
            $actual = abs((float) $operacion['y'] - (float) $continuacion['y']);
            if ($actual < $distancia) {
                $distancia = $actual;
                $mejor = $indice;
            }
        }
        if ($mejor === null || $distancia > 12) {
            continue;
        }
        foreach ($continuacion['cols'] as $columna => $textos) {
            foreach ($textos as $texto) {
                $operaciones[$mejor]['cols'][$columna][] = $texto;
            }
        }
    }

    usort($operaciones, static function (array $a, array $b): int {
        return [$a['pagina'], -$a['y']] <=> [$b['pagina'], -$b['y']];
    });

    $lineas = [];
    $numeroPorPagina = [];
    foreach ($operaciones as $operacion) {
        $pagina = (int) $operacion['pagina'];
        $numeroPorPagina[$pagina] = ($numeroPorPagina[$pagina] ?? 0) + 1;
        $fechaTexto = trim(implode(' ', $operacion['cols']['fecha'] ?? []));
        $descripcion = estado_cuenta_pdf_unir_columna($operacion['cols']['descripcion'] ?? [], ' ');
        $causal = strtoupper(estado_cuenta_pdf_unir_columna($operacion['cols']['causal'] ?? [], ' '));
        $moneda = estado_cuenta_pdf_unir_columna($operacion['cols']['moneda'] ?? [], '');
        $montoTexto = estado_cuenta_pdf_unir_columna($operacion['cols']['monto'] ?? [], '');
        $hora = estado_cuenta_pdf_unir_columna($operacion['cols']['hora'] ?? [], '');
        $nro = estado_cuenta_pdf_unir_columna($operacion['cols']['nro_operacion'] ?? [], '');
        $cuenta = estado_cuenta_pdf_normalizar_cuenta(estado_cuenta_pdf_unir_columna($operacion['cols']['cuenta'] ?? [], ''));
        $nombre = estado_cuenta_pdf_unir_columna($operacion['cols']['nombre'] ?? [], ' ');
        $monto = preg_match('/\d/', $montoTexto) === 1 ? estado_cuenta_monto_decimal($montoTexto) : null;
        $cargo = $causal === 'CARGO' ? $monto : null;
        $abono = $causal === 'ABONO' ? $monto : null;
        $texto = trim($fechaTexto . ' ' . $descripcion . ' ' . $causal . ' ' . $moneda . ' ' . $montoTexto . ' ' . $hora . ' ' . $nro . ' ' . $cuenta . ' ' . $nombre);

        $lineas[] = [
            'pagina' => $pagina,
            'numero_linea' => $numeroPorPagina[$pagina],
            'texto' => mb_substr($texto, 0, 1000),
            'fecha' => estado_cuenta_fecha_iso($fechaTexto),
            'fecha_valor' => null,
            'descripcion' => $descripcion !== '' ? mb_substr($descripcion, 0, 500) : null,
            'causal' => $causal !== '' ? mb_substr($causal, 0, 20) : null,
            'moneda' => $moneda !== '' ? mb_substr($moneda, 0, 10) : null,
            'monto' => $monto,
            'cargo' => $cargo,
            'abono' => $abono,
            'saldo' => null,
            'hora' => $hora !== '' ? mb_substr($hora, 0, 8) : null,
            'nro_operacion' => $nro !== '' ? mb_substr($nro, 0, 20) : null,
            'cuenta_mov' => $cuenta !== '' ? mb_substr($cuenta, 0, 40) : null,
            'nombre' => $nombre !== '' ? mb_substr($nombre, 0, 180) : null,
        ];
    }

    return $lineas;
}

function estado_cuenta_pdf_columna_resumen(float $x): string
{
    return match (true) {
        $x < 120 => 'fecha',
        $x < 228 => 'descripcion',
        $x < 268 => 'causal',
        $x < 308 => 'moneda',
        $x < 348 => 'monto',
        $x < 390 => 'hora',
        $x < 455 => 'nro_operacion',
        $x < 545 => 'cuenta',
        default => 'nombre',
    };
}

function estado_cuenta_pdf_cabeceras_resumen(array $fragmentos): array
{
    $nombres = [
        'FECHA' => 'fecha',
        'DESCRIPCION' => 'descripcion',
        'CAUSAL' => 'causal',
        'MONEDA' => 'moneda',
        'MONTO' => 'monto',
        'HORA' => 'hora',
        'NRO_OPERACION' => 'nro_operacion',
        'CUENTA' => 'cuenta',
        'NOMBRE' => 'nombre',
    ];
    $filas = [];
    foreach ($fragmentos as $fragmento) {
        $texto = estado_cuenta_pdf_nombre_cabecera((string) ($fragmento['texto'] ?? ''));
        if (!isset($nombres[$texto])) {
            continue;
        }
        $clave = (int) ($fragmento['pagina'] ?? 1) . ':' . (string) round((float) ($fragmento['y'] ?? 0), 0);
        $filas[$clave][$nombres[$texto]] = (float) ($fragmento['x'] ?? 0);
    }

    foreach ($filas as $columnas) {
        if (!isset($columnas['fecha'], $columnas['descripcion'], $columnas['causal'], $columnas['moneda'], $columnas['monto'], $columnas['hora'])) {
            continue;
        }
        $cabeceras = [];
        foreach ($columnas as $columna => $x) {
            $cabeceras[] = ['columna' => $columna, 'x' => $x];
        }
        usort($cabeceras, static fn(array $a, array $b): int => $a['x'] <=> $b['x']);

        return $cabeceras;
    }

    return [];
}

function estado_cuenta_pdf_nombre_cabecera(string $texto): string
{
    $texto = strtoupper(trim($texto));
    $texto = strtr($texto, [
        'Á' => 'A',
        'É' => 'E',
        'Í' => 'I',
        'Ó' => 'O',
        'Ú' => 'U',
    ]);

    return $texto;
}

function estado_cuenta_pdf_ajustar_columna_resumen(string $columna, string $texto, float $x, array $cabeceras): string
{
    $texto = strtoupper(trim($texto));
    $causalX = null;
    foreach ($cabeceras as $cabecera) {
        if (($cabecera['columna'] ?? '') === 'causal') {
            $causalX = (float) $cabecera['x'];
            break;
        }
    }
    if (($texto === 'ABONO' || $texto === 'CARGO') && $causalX !== null && abs($x - $causalX) <= 30) {
        return 'causal';
    }
    if ($columna === 'causal' && $causalX !== null && $x < $causalX - 8) {
        return 'descripcion';
    }

    return $columna;
}

function estado_cuenta_pdf_columna_por_cabeceras(float $x, array $cabeceras): string
{
    $elegida = (string) $cabeceras[0]['columna'];
    $total = count($cabeceras);
    for ($i = 1; $i < $total; $i++) {
        $limite = ((float) $cabeceras[$i - 1]['x'] + (float) $cabeceras[$i]['x']) / 2;
        if ($x < $limite) {
            return $elegida;
        }
        $elegida = (string) $cabeceras[$i]['columna'];
    }

    return $elegida;
}

function estado_cuenta_pdf_unir_columna(array $textos, string $separador): string
{
    $limpios = [];
    foreach ($textos as $texto) {
        $texto = trim((string) $texto);
        if ($texto !== '') {
            $limpios[] = $texto;
        }
    }

    return trim(preg_replace('/\s+/u', ' ', implode($separador, $limpios)) ?? '');
}

function estado_cuenta_pdf_normalizar_cuenta(string $cuenta): string
{
    $cuenta = preg_replace('/\s+/', '', $cuenta) ?? $cuenta;
    return trim($cuenta, '-');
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

        $separador = ((float) $fragmento['x'] - (float) $actual['x']) > 1.2 ? ' ' : '';
        $actual['texto'] .= $separador . $texto;
        $actual['x'] = (float) $fragmento['x'];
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

function estado_cuenta_pdf_buscar_bt(string $contenido, int &$i, int $largo): bool
{
    while ($i < $largo) {
        $i += strspn($contenido, " \n\r\t\f\0", $i);
        if ($i >= $largo) {
            break;
        }
        $c = $contenido[$i];

        if ($c === '%') {
            while ($i < $largo && $contenido[$i] !== "\n" && $contenido[$i] !== "\r") {
                $i++;
            }
            continue;
        }

        if ($c === '(') {
            [, $i] = estado_cuenta_pdf_leer_literal($contenido, $i);
            continue;
        }

        if ($c === '<' && ($contenido[$i + 1] ?? '') !== '<') {
            [, $i] = estado_cuenta_pdf_leer_hex($contenido, $i);
            continue;
        }

        if ($c === '[') {
            $i++;
            while ($i < $largo && $contenido[$i] !== ']') {
                if ($contenido[$i] === '(') {
                    [, $i] = estado_cuenta_pdf_leer_literal($contenido, $i);
                    continue;
                }
                if ($contenido[$i] === '<' && ($contenido[$i + 1] ?? '') !== '<') {
                    [, $i] = estado_cuenta_pdf_leer_hex($contenido, $i);
                    continue;
                }
                $i++;
            }
            if ($i < $largo && $contenido[$i] === ']') {
                $i++;
            }
            continue;
        }

        if ($c === '/') {
            $i++;
            $i += strcspn($contenido, " \n\r\t\f\0[]()<>/%", $i);
            continue;
        }

        if ($c === '+' || $c === '-' || $c === '.' || ($c >= '0' && $c <= '9')) {
            if (estado_cuenta_pdf_leer_numero($contenido, $i, $numero)) {
                continue;
            }
        }

        if (($c >= 'A' && $c <= 'Z') || ($c >= 'a' && $c <= 'z') || $c === '*' || $c === "'" || $c === '"') {
            $inicio = $i;
            $i += strspn($contenido, 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz*\'"', $i);
            if (substr($contenido, $inicio, $i - $inicio) === 'BT') {
                return true;
            }
            continue;
        }

        $i++;
    }

    return false;
}

function estado_cuenta_pdf_siguiente_token(string $contenido, int &$i, int $largo): ?array
{
    while ($i < $largo) {
        $i += strspn($contenido, " \n\r\t\f\0", $i);
        if ($i >= $largo) {
            break;
        }
        $c = $contenido[$i];

        if ($c === '%') {
            while ($i < $largo && $contenido[$i] !== "\n" && $contenido[$i] !== "\r") {
                $i++;
            }
            continue;
        }

        if ($c === '(') {
            [$valor, $i] = estado_cuenta_pdf_leer_literal($contenido, $i);
            return ['tipo' => 'str', 'valor' => $valor];
        }

        if ($c === '<' && ($contenido[$i + 1] ?? '') !== '<') {
            [$valor, $i] = estado_cuenta_pdf_leer_hex($contenido, $i);
            return ['tipo' => 'hex', 'valor' => $valor];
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
                if (estado_cuenta_pdf_leer_numero($contenido, $i, $numero)) {
                    $items[] = ['tipo' => 'num', 'valor' => $numero];
                    continue;
                }
                $i++;
            }
            if ($i < $largo && $contenido[$i] === ']') {
                $i++;
            }
            return ['tipo' => 'arr', 'valor' => $items];
        }

        if ($c === '/') {
            $i++;
            $inicioNombre = $i;
            $i += strcspn($contenido, " \n\r\t\f\0[]()<>/%", $i);
            return ['tipo' => 'name', 'valor' => substr($contenido, $inicioNombre, $i - $inicioNombre)];
        }

        if (estado_cuenta_pdf_leer_numero($contenido, $i, $numero)) {
            return ['tipo' => 'num', 'valor' => $numero];
        }

        if (($c >= 'A' && $c <= 'Z') || ($c >= 'a' && $c <= 'z') || $c === '*' || $c === "'" || $c === '"') {
            $inicio = $i;
            $i += strspn($contenido, 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz*\'"', $i);
            return ['tipo' => 'op', 'valor' => substr($contenido, $inicio, $i - $inicio)];
        }

        $i++;
    }

    return null;
}

function estado_cuenta_pdf_leer_numero(string $contenido, int &$i, ?string &$numero): bool
{
    $largo = strlen($contenido);
    $inicio = $i;
    $c = $contenido[$i] ?? '';
    if ($c === '+' || $c === '-') {
        $i++;
        $c = $contenido[$i] ?? '';
    }

    $enteros = strspn($contenido, '0123456789', $i);
    $i += $enteros;
    $digitos = $enteros;

    if (($contenido[$i] ?? '') === '.') {
        $i++;
        $decimales = strspn($contenido, '0123456789', $i);
        $i += $decimales;
        $digitos += $decimales;
    }

    if ($digitos === 0) {
        $i = $inicio;
        return false;
    }

    $numero = substr($contenido, $inicio, $i - $inicio);
    return true;
}

function estado_cuenta_pdf_leer_literal(string $contenido, int $inicio): array
{
    $i = $inicio + 1;
    $largo = strlen($contenido);
    $valor = '';
    $nivel = 1;

    while ($i < $largo && $nivel > 0) {
        $avance = strcspn($contenido, "\\()", $i);
        if ($avance > 0) {
            $valor .= substr($contenido, $i, $avance);
            $i += $avance;
            if ($i >= $largo) {
                break;
            }
        }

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
    $filtros = [];
    if (preg_match('/\/Filter\s*\[(.*?)\]/s', $diccionario, $lista) === 1) {
        preg_match_all('/\/([A-Za-z0-9]+)/', $lista[1], $nombres);
        $filtros = $nombres[1] ?? [];
    } elseif (preg_match('/\/Filter\s*\/([A-Za-z0-9]+)/', $diccionario, $unico) === 1) {
        $filtros = [$unico[1]];
    }

    $plano = $datos;
    foreach ($filtros as $filtro) {
        if ($filtro !== 'FlateDecode') {
            continue;
        }
        $inflado = @gzuncompress($plano);
        if ($inflado === false) {
            $inflado = @gzinflate($plano);
        }
        if ($inflado === false) {
            $inflado = @gzinflate(substr($plano, 2));
        }
        $plano = $inflado === false ? '' : $inflado;
    }

    if ($plano === '') {
        return '';
    }

    return estado_cuenta_pdf_predictor($diccionario, $plano);
}

function estado_cuenta_pdf_predictor(string $diccionario, string $datos): string
{
    $predictor = 1;
    $columnas = 1;
    $colores = 1;
    $bits = 8;
    if (preg_match('/\/DecodeParms\s*<<(.*?)>>/s', $diccionario, $parms) === 1) {
        if (preg_match('/\/Predictor\s+(\d+)/', $parms[1], $m) === 1) {
            $predictor = (int) $m[1];
        }
        if (preg_match('/\/Columns\s+(\d+)/', $parms[1], $m) === 1) {
            $columnas = (int) $m[1];
        }
        if (preg_match('/\/Colors\s+(\d+)/', $parms[1], $m) === 1) {
            $colores = (int) $m[1];
        }
        if (preg_match('/\/BitsPerComponent\s+(\d+)/', $parms[1], $m) === 1) {
            $bits = (int) $m[1];
        }
    }

    if ($predictor <= 1) {
        return $datos;
    }

    $ancho = max(1, (int) ceil($columnas * $colores * $bits / 8));
    $salida = '';
    $anterior = str_repeat("\0", $ancho);
    $offset = 0;
    $largo = strlen($datos);

    while ($offset + $ancho < $largo) {
        $tipo = $predictor >= 10 ? ord($datos[$offset]) : $predictor;
        $offset += $predictor >= 10 ? 1 : 0;
        if ($offset + $ancho > $largo) {
            break;
        }
        $fila = substr($datos, $offset, $ancho);
        $offset += $ancho;
        $reconstruida = '';

        for ($i = 0; $i < $ancho; $i++) {
            $actual = ord($fila[$i]);
            $izquierda = $i > 0 ? ord($reconstruida[$i - 1]) : 0;
            $arriba = ord($anterior[$i]);
            $esquina = $i > 0 ? ord($anterior[$i - 1]) : 0;
            $valor = match ($tipo) {
                2, 11 => ($actual + $izquierda) & 255,
                12 => ($actual + $arriba) & 255,
                13 => ($actual + (int) floor(($izquierda + $arriba) / 2)) & 255,
                14 => ($actual + estado_cuenta_pdf_paeth($izquierda, $arriba, $esquina)) & 255,
                default => $actual,
            };
            $reconstruida .= chr($valor);
        }

        $salida .= $reconstruida;
        $anterior = $reconstruida;
    }

    return $salida === '' ? $datos : $salida;
}

function estado_cuenta_pdf_paeth(int $izquierda, int $arriba, int $esquina): int
{
    $estimado = $izquierda + $arriba - $esquina;
    $distIzquierda = abs($estimado - $izquierda);
    $distArriba = abs($estimado - $arriba);
    $distEsquina = abs($estimado - $esquina);
    if ($distIzquierda <= $distArriba && $distIzquierda <= $distEsquina) {
        return $izquierda;
    }
    if ($distArriba <= $distEsquina) {
        return $arriba;
    }

    return $esquina;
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

function estado_cuenta_interpretar_linea(string $texto, ?int $anio = null): array
{
    $anio = $anio ?? (int) date('Y');
    $fecha = null;
    $fechaValor = null;
    $descripcion = null;
    $monto = null;
    $cargo = null;
    $abono = null;
    $saldo = null;
    $meses = 'ENE|FEB|MAR|ABR|MAY|JUN|JUL|AGO|SET|SEP|OCT|NOV|DIC';
    $resto = trim($texto);

    if (preg_match('/^(\d{1,2})\s*(' . $meses . ')\s+(\d{1,2})\s*(' . $meses . ')\s+(.+)$/iu', $resto, $m) === 1) {
        $fecha = estado_cuenta_fecha_mes((int) $m[1], $m[2], $anio);
        $fechaValor = estado_cuenta_fecha_mes((int) $m[3], $m[4], $anio);
        $resto = trim($m[5]);
    } elseif (preg_match('/^(\d{1,2}[\/\-]\d{1,2}(?:[\/\-]\d{2,4})?)\b(.*)$/u', $resto, $m) === 1) {
        $fecha = estado_cuenta_fecha_iso($m[1], $anio);
        $resto = trim($m[2]);
    }

    $importe = '-?\d{1,3}(?:,\d{3})*\.\d{2}|-?\d+\.\d{2}';
    if (preg_match('/^(.*\S)\s+(' . $importe . ')\s+(' . $importe . ')$/u', $resto, $m) === 1) {
        $descripcion = trim($m[1]);
        $cargo = estado_cuenta_monto_decimal($m[2]);
        $abono = estado_cuenta_monto_decimal($m[3]);
    } elseif (preg_match('/^(' . $importe . ')\s+(' . $importe . ')$/u', $resto, $m) === 1) {
        $cargo = estado_cuenta_monto_decimal($m[1]);
        $abono = estado_cuenta_monto_decimal($m[2]);
    } elseif (preg_match('/^(' . $importe . ')$/u', $resto, $m) === 1) {
        $saldo = estado_cuenta_monto_decimal($m[1]);
    } elseif (preg_match('/^(.*\S)\s+(' . $importe . ')$/u', $resto, $m) === 1) {
        $descripcion = trim($m[1]);
        $valor = estado_cuenta_monto_decimal($m[2]);
        if (preg_match('/^SALDO ANTERIOR$/iu', $descripcion) === 1) {
            $saldo = $valor;
        } elseif ($fecha !== null) {
            $monto = $valor;
        } else {
            $descripcion = null;
        }
    } elseif ($fecha !== null && $resto !== '') {
        $descripcion = $resto;
    }

    if ($descripcion === '') {
        $descripcion = null;
    }

    return [
        'fecha' => $fecha,
        'fecha_valor' => $fechaValor,
        'descripcion' => $descripcion,
        'monto' => $monto,
        'cargo' => $cargo,
        'abono' => $abono,
        'saldo' => $saldo,
    ];
}

function estado_cuenta_anio_desde_textos(array $textos): int
{
    foreach ($textos as $texto) {
        $texto = (string) $texto;
        if (preg_match('/\b\d{1,2}\/\d{1,2}\/(\d{2,4})\b/', $texto, $m) === 1) {
            $anio = (int) $m[1];
            return $anio < 100 ? 2000 + $anio : $anio;
        }
        if (preg_match('/\b(?:ENE|FEB|MAR|ABR|MAY|JUN|JUL|AGO|SET|SEP|OCT|NOV|DIC)(\d{2})\b/i', $texto, $m) === 1) {
            return 2000 + (int) $m[1];
        }
    }

    return (int) date('Y');
}

function estado_cuenta_fecha_mes(int $dia, string $mes, int $anio): ?string
{
    $meses = [
        'ENE' => 1, 'FEB' => 2, 'MAR' => 3, 'ABR' => 4, 'MAY' => 5, 'JUN' => 6,
        'JUL' => 7, 'AGO' => 8, 'SET' => 9, 'SEP' => 9, 'OCT' => 10, 'NOV' => 11, 'DIC' => 12,
    ];
    $numero = $meses[strtoupper($mes)] ?? 0;
    if ($numero < 1 || !checkdate($numero, $dia, $anio)) {
        return null;
    }

    return sprintf('%04d-%02d-%02d', $anio, $numero, $dia);
}

function estado_cuenta_fecha_iso(string $fecha, ?int $anioDefecto = null): ?string
{
    $fecha = str_replace('-', '/', $fecha);
    $partes = explode('/', $fecha);
    if (count($partes) < 2) {
        return null;
    }

    $dia = (int) $partes[0];
    $mes = (int) $partes[1];
    $anio = isset($partes[2]) ? (int) $partes[2] : ($anioDefecto ?? (int) date('Y'));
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
