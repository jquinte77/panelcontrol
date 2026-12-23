<?php

declare(strict_types=1);

function consultar_ruc_publico(string $numero): array
{
    $numero = preg_replace('/\s+/', '', $numero) ?? '';

    if (!preg_match('/^\d{11}$/', $numero)) {
        return ['ok' => false, 'mensaje' => 'El RUC debe tener 11 dígitos.'];
    }

    $datos = pedir_documento_publico(
        'https://api.apis.net.pe/v1/ruc?numero=' . $numero,
        'https://apis.net.pe/api-ruc'
    );

    if (!($datos['ok'] ?? false)) {
        return $datos;
    }

    $fila = $datos['datos'];
    $razon = trim((string) ($fila['nombre'] ?? $fila['razonSocial'] ?? ''));

    if ($razon === '') {
        return ['ok' => false, 'mensaje' => 'La consulta no devolvió la razón social.'];
    }

    return [
        'ok' => true,
        'ruc' => $numero,
        'razon_social' => $razon,
        'nombre_comercial' => trim((string) ($fila['nombreComercial'] ?? $razon)),
        'direccion' => trim((string) ($fila['direccion'] ?? '')),
        'departamento' => trim((string) ($fila['departamento'] ?? '')),
        'provincia' => trim((string) ($fila['provincia'] ?? '')),
        'distrito' => trim((string) ($fila['distrito'] ?? '')),
        'ubigeo' => trim((string) ($fila['ubigeo'] ?? '')),
        'estado' => trim((string) ($fila['estado'] ?? '')),
        'condicion' => trim((string) ($fila['condicion'] ?? '')),
    ];
}

function pedir_documento_publico(string $url, string $referer): array
{
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'mensaje' => 'No se pudo consultar el RUC.'];
    }

    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 12,
        CURLOPT_HTTPHEADER => ['Accept: application/json', 'Referer: ' . $referer],
    ]);
    $cuerpo = curl_exec($curl);
    $codigo = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);

    $datos = json_decode((string) $cuerpo, true);

    if (!is_array($datos)) {
        return ['ok' => false, 'mensaje' => 'No se pudo consultar el RUC.'];
    }

    if ($codigo === 404) {
        return ['ok' => false, 'mensaje' => 'No se encontró ese RUC.'];
    }

    if ($codigo !== 200) {
        $error = trim((string) ($datos['error'] ?? ''));

        return ['ok' => false, 'mensaje' => $error !== '' ? $error : 'No se pudo consultar el RUC.'];
    }

    return ['ok' => true, 'datos' => $datos];
}
