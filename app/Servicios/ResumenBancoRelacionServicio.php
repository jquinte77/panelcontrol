<?php

declare(strict_types=1);

function resumen_banco_normalizar_nombre(string $texto): string
{
    $texto = mb_strtoupper(trim($texto), 'UTF-8');
    $texto = strtr($texto, [
        'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U', 'Ñ' => 'N',
    ]);
    $texto = preg_replace('/[^A-Z0-9]+/', ' ', $texto) ?? '';
    $texto = preg_replace('/\b(S A C|SAC|S R L|SRL|E I R L|EIRL|S A|SA|S P A|SPA)\b/', ' ', $texto) ?? '';

    return trim(preg_replace('/\s+/', ' ', $texto) ?? '');
}

function resumen_banco_nombre_coincide(string $cliente, string $textoBanco): bool
{
    $clienteNormalizado = resumen_banco_normalizar_nombre($cliente);
    $bancoNormalizado = resumen_banco_normalizar_nombre($textoBanco);
    if ($clienteNormalizado === '' || $bancoNormalizado === '') {
        return false;
    }

    if (str_contains($bancoNormalizado, $clienteNormalizado) || str_contains($clienteNormalizado, $bancoNormalizado)) {
        return true;
    }

    $tokens = [];
    foreach (explode(' ', $clienteNormalizado) as $token) {
        if (strlen($token) >= 4 && !ctype_digit($token)) {
            $tokens[] = $token;
        }
    }

    if ($tokens === []) {
        return strlen($clienteNormalizado) >= 4 && str_contains($bancoNormalizado, $clienteNormalizado);
    }

    usort($tokens, static fn(string $a, string $b): int => strlen($b) <=> strlen($a));
    if (strlen($tokens[0]) >= 5 && str_contains($bancoNormalizado, $tokens[0])) {
        return true;
    }

    $aciertos = 0;
    foreach ($tokens as $token) {
        if (str_contains($bancoNormalizado, $token)) {
            $aciertos++;
        }
    }

    return $aciertos >= 2 || ($aciertos === 1 && count($tokens) === 1);
}

function resumen_banco_moneda_compatible(?string $monedaBanco, ?string $monedaDocumento): bool
{
    $banco = strtoupper(trim((string) $monedaBanco));
    $documento = strtoupper(trim((string) $monedaDocumento));
    if ($banco === '' || $banco === 'S/' || $banco === 'PEN') {
        $banco = 'PEN';
    }
    if ($documento === '' || $documento === 'S/' || $documento === 'PEN') {
        $documento = 'PEN';
    }

    return $banco === $documento;
}

function resumen_banco_dias_entre(string $fechaA, string $fechaB): ?int
{
    $a = date_create_immutable($fechaA);
    $b = date_create_immutable($fechaB);
    if ($a === false || $b === false) {
        return null;
    }

    return (int) $a->diff($b)->format('%a');
}

function resumen_banco_importe_igual(?float $a, ?float $b): bool
{
    if ($a === null || $b === null) {
        return false;
    }

    return abs($a - $b) < 0.009;
}

function resumen_banco_texto_operacion(array $operacion): string
{
    return trim((string) ($operacion['nombre'] ?? '') . ' ' . (string) ($operacion['descripcion'] ?? ''));
}

function resumen_banco_candidatos_operacion(array $operacion, array $facturas, array $cobros): array
{
    $monto = isset($operacion['abono']) && $operacion['abono'] !== null
        ? (float) $operacion['abono']
        : (isset($operacion['monto']) ? (float) $operacion['monto'] : null);
    $fecha = (string) ($operacion['fecha'] ?? '');
    $causal = strtoupper((string) ($operacion['causal'] ?? ''));

    if ($causal !== 'ABONO' || $monto === null || $monto <= 0 || $fecha === '') {
        return [];
    }

    $textoBanco = resumen_banco_texto_operacion($operacion);
    $candidatos = [];

    foreach ($facturas as $factura) {
        if (!resumen_banco_moneda_compatible($operacion['moneda'] ?? null, $factura['moneda'] ?? null)) {
            continue;
        }
        if (!resumen_banco_nombre_coincide((string) $factura['cliente'], $textoBanco)) {
            continue;
        }

        $distancia = null;
        $importeOk = resumen_banco_importe_igual($monto, (float) $factura['total']);
        foreach ($factura['pagos'] as $pago) {
            if (!resumen_banco_importe_igual($monto, (float) $pago['monto'])) {
                continue;
            }
            $diasPago = resumen_banco_dias_entre($fecha, (string) $pago['fecha']);
            if ($diasPago !== null && $diasPago <= 7) {
                $distancia = $distancia === null ? $diasPago : min($distancia, $diasPago);
                $importeOk = true;
            }
        }

        if (!$importeOk) {
            continue;
        }

        if ($distancia === null) {
            $diasEmision = resumen_banco_dias_entre($fecha, (string) $factura['fecha']);
            $fechaOperacion = date_create_immutable($fecha);
            $fechaFactura = date_create_immutable((string) $factura['fecha']);
            if ($diasEmision === null || $fechaOperacion === false || $fechaFactura === false) {
                continue;
            }
            $despues = $fechaOperacion >= $fechaFactura;
            if (($despues && $diasEmision > 90) || (!$despues && $diasEmision > 15)) {
                continue;
            }
            $distancia = $diasEmision;
        }

        $candidatos[] = [
            'tipo' => 'factura',
            'id' => (int) $factura['id'],
            'distancia' => $distancia,
            'etiqueta' => (string) $factura['etiqueta'],
        ];
    }

    foreach ($cobros as $cobro) {
        if (!resumen_banco_moneda_compatible($operacion['moneda'] ?? null, $cobro['moneda'] ?? null)) {
            continue;
        }
        if (!resumen_banco_nombre_coincide((string) $cobro['cliente'], $textoBanco)) {
            continue;
        }

        $distancia = null;
        $importeOk = resumen_banco_importe_igual($monto, (float) $cobro['monto']);
        foreach ($cobro['pagos'] as $pago) {
            if (!resumen_banco_importe_igual($monto, (float) $pago['monto'])) {
                continue;
            }
            $diasPago = resumen_banco_dias_entre($fecha, (string) $pago['fecha']);
            if ($diasPago !== null && $diasPago <= 7) {
                $distancia = $distancia === null ? $diasPago : min($distancia, $diasPago);
                $importeOk = true;
            }
        }

        if (!$importeOk) {
            continue;
        }

        if ($distancia === null) {
            $diasVence = resumen_banco_dias_entre($fecha, (string) $cobro['fecha']);
            if ($diasVence === null || $diasVence > 25) {
                continue;
            }
            $distancia = $diasVence;
        }

        $candidatos[] = [
            'tipo' => 'cobro',
            'id' => (int) $cobro['id'],
            'distancia' => $distancia,
            'etiqueta' => (string) $cobro['etiqueta'],
        ];
    }

    usort($candidatos, static function (array $a, array $b): int {
        return [$a['distancia'], $a['tipo'], $a['id']] <=> [$b['distancia'], $b['tipo'], $b['id']];
    });

    return $candidatos;
}

function resumen_banco_asignar_relaciones(array $operaciones, array $facturas, array $cobros, array $ocupados = []): array
{
    $propuestas = [];
    foreach ($operaciones as $operacion) {
        $origen = (string) ($operacion['relacion_origen'] ?? '');
        if ($origen === 'manual' || $origen === 'omitida' || !empty($operacion['factura_id']) || !empty($operacion['cobro_id'])) {
            continue;
        }

        $candidatos = resumen_banco_candidatos_operacion($operacion, $facturas, $cobros);
        if ($candidatos === []) {
            continue;
        }

        $mejor = $candidatos[0];
        $empatados = 0;
        foreach ($candidatos as $candidato) {
            if ((int) $candidato['distancia'] === (int) $mejor['distancia']) {
                $empatados++;
            }
        }
        if ($empatados !== 1) {
            continue;
        }

        $propuestas[] = [
            'operacion_id' => (int) $operacion['id'],
            'tipo' => $mejor['tipo'],
            'documento_id' => (int) $mejor['id'],
            'distancia' => (int) $mejor['distancia'],
        ];
    }

    usort($propuestas, static fn(array $a, array $b): int => $a['distancia'] <=> $b['distancia']);

    $asignadas = [];
    $usados = $ocupados;
    foreach ($propuestas as $propuesta) {
        $clave = $propuesta['tipo'] . ':' . $propuesta['documento_id'];
        if (isset($usados[$clave])) {
            continue;
        }
        $usados[$clave] = true;
        $asignadas[] = $propuesta;
    }

    return $asignadas;
}
