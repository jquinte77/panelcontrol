<?php

declare(strict_types=1);

function enlace_cifrado_config(): array
{
    $ruta = raiz() . '/config/enlace.php';

    if (!is_file($ruta)) {
        $clave = bin2hex(random_bytes(32));
        $contenido = "<?php\n\nreturn [\n    'clave' => '" . $clave . "',\n];\n";
        if (@file_put_contents($ruta, $contenido, LOCK_EX) === false) {
            throw new RuntimeException('No se pudo crear la clave de cifrado de enlaces.');
        }
    }

    $config = require $ruta;
    if (!is_array($config)) {
        throw new RuntimeException('La configuración de enlaces cifrados no es válida.');
    }

    return $config;
}

function enlace_cifrado_clave(): string
{
    $clave = trim((string) (enlace_cifrado_config()['clave'] ?? ''));

    if (preg_match('/^[a-f0-9]{64}$/i', $clave) === 1) {
        return hex2bin(strtolower($clave)) ?: '';
    }

    if (strlen($clave) >= 32) {
        return hash('sha256', $clave, true);
    }

    throw new RuntimeException('La clave de cifrado de enlaces no es válida.');
}

function enlace_base64url(string $binario): string
{
    return rtrim(strtr(base64_encode($binario), '+/', '-_'), '=');
}

function enlace_base64url_decode(string $texto): ?string
{
    $texto = strtr($texto, '-_', '+/');
    $resto = strlen($texto) % 4;
    if ($resto > 0) {
        $texto .= str_repeat('=', 4 - $resto);
    }

    $binario = base64_decode($texto, true);

    return $binario === false ? null : $binario;
}

function enlace_cifrar(array $datos): string
{
    $json = json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (!is_string($json) || $json === '') {
        throw new RuntimeException('No se pudieron preparar los datos del enlace.');
    }

    $iv = random_bytes(12);
    $tag = '';
    $cifrado = openssl_encrypt($json, 'aes-256-gcm', enlace_cifrado_clave(), OPENSSL_RAW_DATA, $iv, $tag);
    if (!is_string($cifrado) || $cifrado === '' || strlen($tag) !== 16) {
        throw new RuntimeException('No se pudo cifrar el enlace.');
    }

    return enlace_base64url($iv . $tag . $cifrado);
}

function enlace_descifrar(string $token): ?array
{
    $token = trim($token);
    if ($token === '' || !preg_match('/^[A-Za-z0-9\-_]+$/', $token)) {
        return null;
    }

    $binario = enlace_base64url_decode($token);
    if ($binario === null || strlen($binario) < 29) {
        return null;
    }

    $iv = substr($binario, 0, 12);
    $tag = substr($binario, 12, 16);
    $cifrado = substr($binario, 28);

    try {
        $json = openssl_decrypt($cifrado, 'aes-256-gcm', enlace_cifrado_clave(), OPENSSL_RAW_DATA, $iv, $tag);
    } catch (Throwable $e) {
        return null;
    }

    if (!is_string($json) || $json === '') {
        return null;
    }

    $datos = json_decode($json, true);

    return is_array($datos) ? $datos : null;
}
