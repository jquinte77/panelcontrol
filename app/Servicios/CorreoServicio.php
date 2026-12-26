<?php

declare(strict_types=1);

function correo_config(): array
{
    static $config = null;

    if ($config === null) {
        $config = require dirname(__DIR__, 2) . '/config/correo.php';
    }

    return $config;
}

function correo_texto_plano(string $texto): string
{
    $texto = str_replace(["\r\n", "\r"], "\n", $texto);
    $texto = preg_replace("/\n{2,}/", "\n", $texto) ?? $texto;

    return str_replace("\n", "\r\n", trim($texto));
}

function correo_enviar(string $destino, string $asunto, string $texto): array
{
    $config = correo_config();
    $smtp = $config['smtp'] ?? [];
    $clave = str_replace(' ', '', (string) ($smtp['clave'] ?? ''));
    $usuario = trim((string) ($smtp['usuario'] ?? ''));
    $servidor = trim((string) ($smtp['servidor'] ?? ''));
    $puerto = (int) ($smtp['puerto'] ?? 587);
    $desde = trim((string) ($config['desde'] ?? ''));
    $nombre = trim((string) ($config['nombre'] ?? 'Sayge Perú'));

    if ($servidor === '' || $desde === '' || filter_var($destino, FILTER_VALIDATE_EMAIL) === false) {
        return ['ok' => false, 'motivo' => 'config'];
    }

    $errno = 0;
    $error = '';
    $socket = @stream_socket_client(
        'tcp://' . $servidor . ':' . $puerto,
        $errno,
        $error,
        8,
        STREAM_CLIENT_CONNECT
    );

    if ($socket === false) {
        return ['ok' => false, 'motivo' => 'sin_salida'];
    }

    stream_set_timeout($socket, 8);
    $ok = false;

    try {
        $banner = correo_smtp_leer($socket);
        if ($banner === '' || correo_smtp_codigo($banner) !== 220) {
            return ['ok' => false, 'motivo' => 'sin_salida'];
        }

        if (!correo_smtp_esperar($socket, 'EHLO saygeperu', 250) && !correo_smtp_esperar($socket, 'HELO saygeperu', 250)) {
            return ['ok' => false, 'motivo' => 'sin_salida'];
        }

        if ($usuario !== '' && $clave !== '') {
            if (!correo_smtp_esperar($socket, 'STARTTLS', 220)) {
                return ['ok' => false, 'motivo' => 'smtp'];
            }

            if (stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT) !== true) {
                return ['ok' => false, 'motivo' => 'smtp'];
            }

            if (!correo_smtp_esperar($socket, 'EHLO saygeperu', 250)) {
                return ['ok' => false, 'motivo' => 'smtp'];
            }

            if (!correo_smtp_esperar($socket, 'AUTH LOGIN', 334)) {
                return ['ok' => false, 'motivo' => 'smtp'];
            }

            if (!correo_smtp_esperar($socket, base64_encode($usuario), 334)) {
                return ['ok' => false, 'motivo' => 'smtp'];
            }

            if (!correo_smtp_esperar($socket, base64_encode($clave), 235)) {
                return ['ok' => false, 'motivo' => 'auth'];
            }
        }

        if (!correo_smtp_esperar($socket, 'MAIL FROM:<' . $desde . '>', 250)) {
            return ['ok' => false, 'motivo' => 'smtp'];
        }

        if (!correo_smtp_esperar($socket, 'RCPT TO:<' . $destino . '>', 250)) {
            return ['ok' => false, 'motivo' => 'smtp'];
        }

        if (!correo_smtp_esperar($socket, 'DATA', 354)) {
            return ['ok' => false, 'motivo' => 'smtp'];
        }

        $mensaje = 'From: ' . correo_smtp_nombre($nombre, $desde) . "\r\n"
            . 'To: <' . $destino . ">\r\n"
            . 'Subject: =?UTF-8?B?' . base64_encode($asunto) . "?=\r\n"
            . "MIME-Version: 1.0\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: 8bit\r\n"
            . "\r\n"
            . correo_texto_plano($texto)
            . "\r\n.\r\n";
        fwrite($socket, $mensaje);

        if (correo_smtp_codigo(correo_smtp_leer($socket)) !== 250) {
            return ['ok' => false, 'motivo' => 'smtp'];
        }

        correo_smtp_esperar($socket, 'QUIT', 221);
        $ok = true;
    } finally {
        fclose($socket);
    }

    return ['ok' => $ok];
}

function correo_smtp_nombre(string $nombre, string $desde): string
{
    $limpio = trim(str_replace(['"', "\r", "\n"], '', $nombre));

    return $limpio === '' ? '<' . $desde . '>' : '"' . $limpio . '" <' . $desde . '>';
}

function correo_smtp_esperar($socket, string $comando, int $esperado): bool
{
    fwrite($socket, $comando . "\r\n");

    return correo_smtp_codigo(correo_smtp_leer($socket)) === $esperado;
}

function correo_smtp_leer($socket): string
{
    $texto = '';

    while (($linea = fgets($socket, 515)) !== false) {
        $texto .= $linea;
        if (isset($linea[3]) && $linea[3] === ' ') {
            break;
        }
    }

    $meta = stream_get_meta_data($socket);
    if (!empty($meta['timed_out'])) {
        return '';
    }

    return $texto;
}

function correo_smtp_codigo(string $respuesta): int
{
    return (int) substr($respuesta, 0, 3);
}
