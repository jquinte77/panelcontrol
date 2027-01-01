<?php

declare(strict_types=1);

function estado_cuenta_pdf_preparar_clave(string $raw, string $clave): array
{
    $encryptId = estado_cuenta_pdf_encrypt_id($raw);
    if ($encryptId === null) {
        if (preg_match('/\/Encrypt\b/', $raw) === 1) {
            return ['ok' => false, 'mensaje' => 'No se pudo leer la protección del PDF. Guárdalo otra vez sin contraseña y vuelve a subirlo.'];
        }
        return ['ok' => true, 'cifrado' => null];
    }

    $encrypt = estado_cuenta_pdf_objeto_crudo($raw, $encryptId);
    if ($encrypt === null) {
        return ['ok' => false, 'mensaje' => 'No se pudo leer la protección del PDF.'];
    }

    $info = estado_cuenta_pdf_info_cifrado($encrypt['dict'], $raw);
    if (empty($info['ok'])) {
        return $info;
    }

    $ids = estado_cuenta_pdf_ids_archivo($raw);
    if ($ids === []) {
        $ids = [''];
    }

    $candidatas = estado_cuenta_pdf_claves_candidatas($clave);
    foreach ($candidatas as $candidata) {
        foreach ($ids as $idArchivo) {
            $info['id'] = $idArchivo;
            $archivo = estado_cuenta_pdf_clave_archivo($info, $candidata);
            if ($archivo !== null) {
                $info['clave_archivo'] = $archivo;
                return ['ok' => true, 'cifrado' => $info];
            }
        }
    }

    if (trim($clave) === '') {
        return [
            'ok' => false,
            'pide_clave' => true,
            'mensaje' => 'Este PDF pide contraseña. Escríbela y vuelve a subirlo.',
        ];
    }

    return ['ok' => false, 'mensaje' => 'La contraseña del PDF no es correcta. Usa la clave con la que el banco abre el estado de cuenta.'];
}

function estado_cuenta_pdf_encrypt_id(string $raw): ?int
{
    if (preg_match_all('/\/Encrypt\s+(\d+)\s+\d+\s+R/', $raw, $m) < 1) {
        return null;
    }

    return (int) $m[1][count($m[1]) - 1];
}

function estado_cuenta_pdf_objeto_crudo(string $raw, int $id): ?array
{
    if (preg_match_all('/(?:^|[\r\n])' . $id . '\s+(\d+)\s+obj\b/', $raw, $m, PREG_OFFSET_CAPTURE) < 1) {
        return null;
    }

    $ultimo = count($m[0]) - 1;
    $inicio = $m[0][$ultimo][1] + strlen($m[0][$ultimo][0]);
    $fin = stripos($raw, 'endobj', $inicio);
    if ($fin === false) {
        return null;
    }

    return [
        'id' => $id,
        'gen' => (int) $m[1][$ultimo][0],
        'dict' => substr($raw, $inicio, $fin - $inicio),
    ];
}

function estado_cuenta_pdf_info_cifrado(string $dict, string $raw): array
{
    $filtro = '';
    if (preg_match('/\/Filter\s*\/([A-Za-z0-9]+)/', $dict, $m) === 1) {
        $filtro = $m[1];
    }
    if ($filtro !== '' && $filtro !== 'Standard') {
        return ['ok' => false, 'mensaje' => 'Este PDF usa una protección que el panel no puede abrir.'];
    }

    $v = estado_cuenta_pdf_dict_entero_raiz($dict, 'V') ?? 0;
    $r = estado_cuenta_pdf_dict_entero_raiz($dict, 'R') ?? 0;
    $largo = estado_cuenta_pdf_largo_clave($dict, $v);
    $p = 0;
    if (preg_match('/\/P\s+(-?\d+)/', $dict, $pm) === 1) {
        $p = (int) $pm[1];
    }

    $o = estado_cuenta_pdf_dict_bytes($dict, 'O');
    $u = estado_cuenta_pdf_dict_bytes($dict, 'U');
    $oe = estado_cuenta_pdf_dict_bytes($dict, 'OE');
    $ue = estado_cuenta_pdf_dict_bytes($dict, 'UE');
    if ($o === '' || $u === '') {
        return ['ok' => false, 'mensaje' => 'No se pudo leer la protección del PDF.'];
    }

    $stm = 'RC4';
    $str = 'RC4';
    if ($v >= 4) {
        $stm = estado_cuenta_pdf_metodo_cifrado($dict, 'StmF');
        $str = estado_cuenta_pdf_metodo_cifrado($dict, 'StrF');
    }
    if ($v === 5) {
        $stm = 'AES256';
        $str = 'AES256';
        $largo = 256;
    }

    return [
        'ok' => true,
        'v' => $v,
        'r' => $r,
        'length' => $largo,
        'p' => $p,
        'o' => $o,
        'u' => $u,
        'oe' => $oe,
        'ue' => $ue,
        'id' => estado_cuenta_pdf_id_archivo($raw),
        'stm' => $stm,
        'str' => $str,
        'encrypt_metadata' => !preg_match('/\/EncryptMetadata\s+false\b/', $dict),
    ];
}

function estado_cuenta_pdf_metodo_cifrado(string $dict, string $campo): string
{
    $nombre = 'StdCF';
    if (preg_match('/\/' . preg_quote($campo, '/') . '\s*\/([A-Za-z0-9]+)/', $dict, $m) === 1) {
        $nombre = $m[1];
    }
    if ($nombre === 'Identity') {
        return 'Identity';
    }

    $cfm = 'V2';
    if (preg_match('/\/' . preg_quote($nombre, '/') . '\s*<<.*?\/CFM\s*\/([A-Za-z0-9]+)/s', $dict, $m) === 1) {
        $cfm = $m[1];
    }

    return match ($cfm) {
        'AESV2' => 'AES128',
        'AESV3' => 'AES256',
        'Identity' => 'Identity',
        default => 'RC4',
    };
}

function estado_cuenta_pdf_largo_clave(string $dict, int $v): int
{
    if ($v >= 5) {
        return 256;
    }
    if ($v === 4) {
        return 128;
    }

    $largo = estado_cuenta_pdf_dict_entero_raiz($dict, 'Length');
    if ($largo === null) {
        return $v === 1 ? 40 : 128;
    }
    if ($largo > 0 && $largo < 40) {
        return $largo * 8;
    }

    return $largo;
}

function estado_cuenta_pdf_dict_entero_raiz(string $dict, string $clave): ?int
{
    $largo = strlen($dict);
    $nivel = 0;
    $i = 0;

    while ($i < $largo) {
        $c = $dict[$i];
        if ($c === '(') {
            [, $i] = estado_cuenta_pdf_leer_literal_crudo($dict, $i);
            continue;
        }
        if ($c === '<' && ($dict[$i + 1] ?? '') === '<') {
            $nivel++;
            $i += 2;
            continue;
        }
        if ($c === '>' && ($dict[$i + 1] ?? '') === '>') {
            $nivel = max(0, $nivel - 1);
            $i += 2;
            continue;
        }
        if ($c === '<' ) {
            $fin = strpos($dict, '>', $i + 1);
            $i = $fin === false ? $largo : $fin + 1;
            continue;
        }
        if ($nivel === 1 && $c === '/' && substr($dict, $i + 1, strlen($clave)) === $clave) {
            $siguiente = $dict[$i + 1 + strlen($clave)] ?? '';
            if ($siguiente === '' || preg_match('/[A-Za-z0-9]/', $siguiente) !== 1) {
                if (preg_match('/\G\/' . preg_quote($clave, '/') . '\s+(\d+)/', $dict, $m, 0, $i) === 1) {
                    return (int) $m[1];
                }
            }
        }
        $i++;
    }

    return null;
}

function estado_cuenta_pdf_dict_bytes(string $dict, string $clave): string
{
    if (preg_match('/\/' . preg_quote($clave, '/') . '(?![A-Za-z0-9])/', $dict, $m, PREG_OFFSET_CAPTURE) !== 1) {
        return '';
    }

    $i = $m[0][1] + strlen($m[0][0]);
    $largo = strlen($dict);
    while ($i < $largo && ctype_space($dict[$i])) {
        $i++;
    }

    if (($dict[$i] ?? '') === '(') {
        [$valor] = estado_cuenta_pdf_leer_literal_crudo($dict, $i);
        return $valor;
    }

    if (($dict[$i] ?? '') === '<' && ($dict[$i + 1] ?? '') !== '<') {
        $fin = strpos($dict, '>', $i + 1);
        if ($fin === false) {
            return '';
        }
        $hex = preg_replace('/\s+/', '', substr($dict, $i + 1, $fin - $i - 1)) ?? '';
        if ($hex === '' || preg_match('/^[0-9A-Fa-f]+$/', $hex) !== 1) {
            return '';
        }
        if (strlen($hex) % 2 === 1) {
            $hex .= '0';
        }
        $bytes = hex2bin($hex);
        return $bytes === false ? '' : $bytes;
    }

    return '';
}

function estado_cuenta_pdf_desescape_literal(string $valor): string
{
    $salida = '';
    $largo = strlen($valor);
    for ($i = 0; $i < $largo; $i++) {
        if ($valor[$i] !== '\\') {
            $salida .= $valor[$i];
            continue;
        }
        $siguiente = $valor[$i + 1] ?? '';
        $mapa = ['n' => "\n", 'r' => "\r", 't' => "\t", 'b' => "\x08", 'f' => "\x0c", '(' => '(', ')' => ')', '\\' => '\\'];
        if (isset($mapa[$siguiente])) {
            $salida .= $mapa[$siguiente];
            $i++;
            continue;
        }
        if (preg_match('/[0-7]{1,3}/', substr($valor, $i + 1, 3), $oct) === 1) {
            $salida .= chr(octdec($oct[0]));
            $i += strlen($oct[0]);
            continue;
        }
        $i++;
    }

    return $salida;
}

function estado_cuenta_pdf_id_archivo(string $raw): string
{
    $ids = estado_cuenta_pdf_ids_archivo($raw);
    return $ids === [] ? '' : $ids[0];
}

function estado_cuenta_pdf_ids_archivo(string $raw): array
{
    $ids = [];

    if (preg_match_all('/\/ID\s*\[\s*<([0-9A-Fa-f\s]+)>/', $raw, $hexes) > 0) {
        foreach ($hexes[1] as $hex) {
            $hex = preg_replace('/\s+/', '', $hex) ?? '';
            if (strlen($hex) % 2 === 1) {
                $hex .= '0';
            }
            $bytes = hex2bin($hex);
            if (is_string($bytes) && $bytes !== '') {
                $ids[] = $bytes;
            }
        }
    }

    $offset = 0;
    while (preg_match('/\/ID\s*\[\s*\(/', $raw, $m, PREG_OFFSET_CAPTURE, $offset) === 1) {
        $inicio = $m[0][1] + strlen($m[0][0]) - 1;
        [$valor] = estado_cuenta_pdf_leer_literal_crudo($raw, $inicio);
        if ($valor !== '') {
            $ids[] = $valor;
        }
        $offset = $m[0][1] + strlen($m[0][0]);
    }

    $unicos = [];
    foreach (array_reverse($ids) as $id) {
        $unicos[bin2hex($id)] = $id;
    }

    return array_values($unicos);
}

function estado_cuenta_pdf_claves_candidatas(string $clave): array
{
    $clave = trim($clave);
    if (str_starts_with($clave, "\xEF\xBB\xBF")) {
        $clave = trim(substr($clave, 3));
    }
    $lista = [$clave];
    if ($clave !== '' && !mb_check_encoding($clave, 'ASCII')) {
        $latin = mb_convert_encoding($clave, 'Windows-1252', 'UTF-8');
        if (is_string($latin) && $latin !== $clave) {
            $lista[] = $latin;
        }
    }

    return array_values(array_unique($lista, SORT_STRING));
}

function estado_cuenta_pdf_clave_archivo(array $info, string $clave): ?string
{
    if ((int) $info['r'] >= 5) {
        return estado_cuenta_pdf_clave_archivo_r5($info, $clave);
    }

    $claveUsuario = estado_cuenta_pdf_clave_desde_password($info, $clave);
    if (estado_cuenta_pdf_clave_usuario_valida($info, $claveUsuario)) {
        return $claveUsuario;
    }

    $recuperada = estado_cuenta_pdf_password_usuario_desde_owner($info, $clave);
    if ($recuperada === null) {
        return null;
    }

    $claveUsuario = estado_cuenta_pdf_clave_desde_password($info, $recuperada);
    return estado_cuenta_pdf_clave_usuario_valida($info, $claveUsuario) ? $claveUsuario : null;
}

function estado_cuenta_pdf_padding(): string
{
    return pack(
        'H*',
        '28BF4E5E4E758A4164004E56FFFA01082E2E00B6D0683E802F0CA9FE6453697A'
    );
}

function estado_cuenta_pdf_password_padded(string $clave): string
{
    $clave = substr($clave, 0, 32);
    return substr($clave . estado_cuenta_pdf_padding(), 0, 32);
}

function estado_cuenta_pdf_clave_desde_password(array $info, string $clave): string
{
    $n = max(5, (int) ceil(((int) $info['length']) / 8));
    $datos = estado_cuenta_pdf_password_padded($clave) . $info['o'] . pack('V', (int) $info['p']) . $info['id'];
    if (empty($info['encrypt_metadata'])) {
        $datos .= "\xFF\xFF\xFF\xFF";
    }

    $hash = md5($datos, true);
    if ((int) $info['r'] >= 3) {
        for ($i = 0; $i < 50; $i++) {
            $hash = md5(substr($hash, 0, $n), true);
        }
    }

    return substr($hash, 0, $n);
}

function estado_cuenta_pdf_clave_usuario_valida(array $info, string $claveArchivo): bool
{
    if ((int) $info['r'] === 2) {
        return hash_equals(substr((string) $info['u'], 0, 32), estado_cuenta_pdf_rc4($claveArchivo, estado_cuenta_pdf_padding()));
    }

    $hash = md5(estado_cuenta_pdf_padding() . $info['id'], true);
    $valor = estado_cuenta_pdf_rc4($claveArchivo, $hash);
    for ($i = 1; $i <= 19; $i++) {
        $valor = estado_cuenta_pdf_rc4(estado_cuenta_pdf_xor_clave($claveArchivo, $i), $valor);
    }

    return hash_equals(substr((string) $info['u'], 0, 16), substr($valor, 0, 16));
}

function estado_cuenta_pdf_password_usuario_desde_owner(array $info, string $claveOwner): ?string
{
    $n = max(5, (int) ceil(((int) $info['length']) / 8));
    $hash = md5(estado_cuenta_pdf_password_padded($claveOwner), true);
    if ((int) $info['r'] >= 3) {
        for ($i = 0; $i < 50; $i++) {
            $hash = md5($hash, true);
        }
    }
    $clave = substr($hash, 0, $n);
    $valor = (string) $info['o'];

    if ((int) $info['r'] === 2) {
        return estado_cuenta_pdf_rc4($clave, $valor);
    }

    for ($i = 19; $i >= 0; $i--) {
        $valor = estado_cuenta_pdf_rc4(estado_cuenta_pdf_xor_clave($clave, $i), $valor);
    }

    return $valor;
}

function estado_cuenta_pdf_clave_archivo_r5(array $info, string $clave): ?string
{
    $u = (string) $info['u'];
    $ue = (string) $info['ue'];
    if (strlen($u) < 48 || strlen($ue) < 32) {
        return null;
    }

    $hash = estado_cuenta_pdf_hash_r6($clave, substr($u, 32, 8), '');
    if ((int) $info['r'] === 5) {
        $hash = hash('sha256', $clave . substr($u, 32, 8), true);
    }
    if (!hash_equals(substr($u, 0, 32), $hash)) {
        $owner = estado_cuenta_pdf_clave_owner_r5($info, $clave);
        return $owner;
    }

    $intermedia = estado_cuenta_pdf_hash_r6($clave, substr($u, 40, 8), '');
    if ((int) $info['r'] === 5) {
        $intermedia = hash('sha256', $clave . substr($u, 40, 8), true);
    }

    $archivo = openssl_decrypt($ue, 'aes-256-cbc', $intermedia, OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING, str_repeat("\0", 16));
    return is_string($archivo) ? substr($archivo, 0, 32) : null;
}

function estado_cuenta_pdf_clave_owner_r5(array $info, string $clave): ?string
{
    $o = (string) $info['o'];
    $oe = (string) $info['oe'];
    $u = (string) $info['u'];
    if (strlen($o) < 48 || strlen($oe) < 32) {
        return null;
    }

    $hash = estado_cuenta_pdf_hash_r6($clave, substr($o, 32, 8), substr($u, 0, 48));
    if ((int) $info['r'] === 5) {
        $hash = hash('sha256', $clave . substr($o, 32, 8) . substr($u, 0, 48), true);
    }
    if (!hash_equals(substr($o, 0, 32), $hash)) {
        return null;
    }

    $intermedia = estado_cuenta_pdf_hash_r6($clave, substr($o, 40, 8), substr($u, 0, 48));
    if ((int) $info['r'] === 5) {
        $intermedia = hash('sha256', $clave . substr($o, 40, 8) . substr($u, 0, 48), true);
    }

    $archivo = openssl_decrypt($oe, 'aes-256-cbc', $intermedia, OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING, str_repeat("\0", 16));
    return is_string($archivo) ? substr($archivo, 0, 32) : null;
}

function estado_cuenta_pdf_hash_r6(string $clave, string $salt, string $extra): string
{
    $k = hash('sha256', $clave . $salt . $extra, true);
    $ronda = 0;

    while (true) {
        $bloque = str_repeat($clave . $k . $extra, 64);
        $cifrado = openssl_encrypt($bloque, 'aes-128-cbc', substr($k, 0, 16), OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING, substr($k, 16, 16));
        if (!is_string($cifrado) || $cifrado === '') {
            return $k;
        }

        $modulo = 0;
        for ($i = 0; $i < 16; $i++) {
            $modulo = ($modulo + ord($cifrado[$i])) % 3;
        }
        $k = match ($modulo) {
            0 => hash('sha256', $cifrado, true),
            1 => hash('sha384', $cifrado, true),
            default => hash('sha512', $cifrado, true),
        };

        $ronda++;
        if ($ronda >= 64 && ord($cifrado[strlen($cifrado) - 1]) <= ($ronda - 32)) {
            break;
        }
    }

    return substr($k, 0, 32);
}

function estado_cuenta_pdf_descifrar_datos(array $cifrado, int $id, int $gen, string $datos, string $metodo): string
{
    if ($datos === '' || $metodo === 'Identity') {
        return $datos;
    }

    if ($metodo === 'AES256') {
        return estado_cuenta_pdf_aes_descifrar($datos, (string) $cifrado['clave_archivo'], 32);
    }

    $clave = estado_cuenta_pdf_clave_objeto($cifrado, $id, $gen, $metodo === 'AES128');
    if ($metodo === 'AES128') {
        return estado_cuenta_pdf_aes_descifrar($datos, $clave, 16);
    }

    return estado_cuenta_pdf_rc4($clave, $datos);
}

function estado_cuenta_pdf_clave_objeto(array $cifrado, int $id, int $gen, bool $aes): string
{
    $clave = (string) $cifrado['clave_archivo'];
    $datos = $clave . substr(pack('V', $id), 0, 3) . pack('v', $gen);
    if ($aes) {
        $datos .= 'sAlT';
    }
    $hash = md5($datos, true);

    return substr($hash, 0, min(strlen($clave) + 5, 16));
}

function estado_cuenta_pdf_aes_descifrar(string $datos, string $clave, int $largoClave): string
{
    if (strlen($datos) < 32) {
        return '';
    }

    $iv = substr($datos, 0, 16);
    $cuerpo = substr($datos, 16);
    $algoritmo = $largoClave === 32 ? 'aes-256-cbc' : 'aes-128-cbc';
    $plano = openssl_decrypt($cuerpo, $algoritmo, $clave, OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING, $iv);
    if (!is_string($plano) || $plano === '') {
        return '';
    }

    $relleno = ord($plano[strlen($plano) - 1]);
    if ($relleno < 1 || $relleno > 16 || $relleno > strlen($plano)) {
        return $plano;
    }

    return substr($plano, 0, -$relleno);
}

function estado_cuenta_pdf_descifrar_dict(string $dict, array $cifrado, int $id, int $gen): string
{
    $metodo = (string) $cifrado['str'];
    $salida = '';
    $largo = strlen($dict);
    $i = 0;

    while ($i < $largo) {
        if ($dict[$i] === '(') {
            [$literal, $siguiente] = estado_cuenta_pdf_leer_literal_crudo($dict, $i);
            $plano = estado_cuenta_pdf_descifrar_datos($cifrado, $id, $gen, $literal, $metodo);
            $salida .= '(' . estado_cuenta_pdf_escapar_literal($plano) . ')';
            $i = $siguiente;
            continue;
        }

        if ($dict[$i] === '<' && ($dict[$i + 1] ?? '') !== '<') {
            $fin = strpos($dict, '>', $i + 1);
            if ($fin === false) {
                $salida .= substr($dict, $i);
                break;
            }
            $original = substr($dict, $i, $fin - $i + 1);
            $hex = preg_replace('/\s+/', '', substr($dict, $i + 1, $fin - $i - 1)) ?? '';
            if ($hex === '' || preg_match('/^[0-9A-Fa-f]+$/', $hex) !== 1) {
                $salida .= $original;
                $i = $fin + 1;
                continue;
            }
            if (strlen($hex) % 2 === 1) {
                $hex .= '0';
            }
            $bytes = hex2bin($hex);
            $plano = estado_cuenta_pdf_descifrar_datos($cifrado, $id, $gen, $bytes === false ? '' : $bytes, $metodo);
            $salida .= '<' . strtoupper(bin2hex($plano)) . '>';
            $i = $fin + 1;
            continue;
        }

        $salida .= $dict[$i];
        $i++;
    }

    return $salida;
}

function estado_cuenta_pdf_leer_literal_crudo(string $contenido, int $inicio): array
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

function estado_cuenta_pdf_escapar_literal(string $valor): string
{
    return str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', '\\r', '\\n'], $valor);
}

function estado_cuenta_pdf_rc4(string $clave, string $datos): string
{
    $s = range(0, 255);
    $j = 0;
    $largoClave = strlen($clave);
    if ($largoClave === 0) {
        return $datos;
    }

    for ($i = 0; $i < 256; $i++) {
        $j = ($j + $s[$i] + ord($clave[$i % $largoClave])) & 255;
        $tmp = $s[$i];
        $s[$i] = $s[$j];
        $s[$j] = $tmp;
    }

    $i = 0;
    $j = 0;
    $salida = '';
    $largo = strlen($datos);
    for ($k = 0; $k < $largo; $k++) {
        $i = ($i + 1) & 255;
        $j = ($j + $s[$i]) & 255;
        $tmp = $s[$i];
        $s[$i] = $s[$j];
        $s[$j] = $tmp;
        $salida .= $datos[$k] ^ chr($s[($s[$i] + $s[$j]) & 255]);
    }

    return $salida;
}

function estado_cuenta_pdf_xor_clave(string $clave, int $valor): string
{
    $salida = '';
    $largo = strlen($clave);
    for ($i = 0; $i < $largo; $i++) {
        $salida .= chr(ord($clave[$i]) ^ $valor);
    }

    return $salida;
}
