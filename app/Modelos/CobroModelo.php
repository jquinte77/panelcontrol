<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';
require_once __DIR__ . '/PlanModelo.php';
require_once __DIR__ . '/FacturaModelo.php';

function cobro_estados(): array
{
    return [
        'pendiente' => 'Pendiente',
        'avisado' => 'Avisado',
        'parcial' => 'Parcial',
        'pagado' => 'Pagado',
        'vencido' => 'Vencido',
    ];
}

function cobro_etiqueta_estado(string $valor): string
{
    return cobro_estados()[$valor] ?? $valor;
}

function cobro_clase_estado(string $valor): string
{
    return match ($valor) {
        'pendiente' => 'text-bg-secondary',
        'avisado' => 'text-bg-info',
        'parcial' => 'text-bg-warning',
        'pagado' => 'text-bg-success',
        'vencido' => 'text-bg-danger',
        default => 'text-bg-light',
    };
}

function cobro_medios_pago(): array
{
    return [
        'transferencia' => 'Transferencia',
        'deposito' => 'Depósito',
        'yape' => 'Yape',
        'plin' => 'Plin',
        'efectivo' => 'Efectivo',
        'otro' => 'Otro',
    ];
}

function cobro_etiqueta_medio(string $valor): string
{
    return cobro_medios_pago()[$valor] ?? $valor;
}

function cobro_tipos_aviso(): array
{
    return [
        'solicitud' => 'Solicitud de pago',
        'recordatorio' => 'Recordatorio',
        'mora' => 'Aviso de mora',
    ];
}

function cobro_saldo(array $cobro): float
{
    return max(0, round((float) $cobro['monto'] - (float) $cobro['monto_pagado'], 2));
}

function cobro_por_id(int $id): ?array
{
    $stmt = db()->prepare(
        'SELECT co.*, c.ruc, c.razon_social, c.correo, c.telefono,
                p.periodicidad, p.dias_aviso, p.estado AS plan_estado
         FROM cobros co
         INNER JOIN clientes c ON c.id = co.cliente_id
         INNER JOIN planes_cobro p ON p.id = co.plan_id
         WHERE co.id = :id
         LIMIT 1'
    );
    $stmt->execute(['id' => $id]);
    $fila = $stmt->fetch();

    return $fila ?: null;
}

function cobro_listar(string $busqueda = '', string $estado = ''): array
{
    $sql = 'SELECT co.id, co.plan_id, co.cliente_id, co.concepto, co.periodo_etiqueta,
                   co.monto, co.moneda, co.monto_pagado, co.fecha_aviso, co.fecha_vencimiento,
                   co.estado, co.fecha_solicitud, c.ruc, c.razon_social, c.correo
            FROM cobros co
            INNER JOIN clientes c ON c.id = co.cliente_id';
    $condiciones = [];
    $params = [];

    if ($busqueda !== '') {
        $condiciones[] = '(c.ruc LIKE :q_ruc
                        OR c.razon_social LIKE :q_razon
                        OR co.concepto LIKE :q_concepto
                        OR co.periodo_etiqueta LIKE :q_periodo)';
        $like = '%' . $busqueda . '%';
        $params['q_ruc'] = $like;
        $params['q_razon'] = $like;
        $params['q_concepto'] = $like;
        $params['q_periodo'] = $like;
    }

    if ($estado !== '' && isset(cobro_estados()[$estado])) {
        $condiciones[] = 'co.estado = :estado';
        $params['estado'] = $estado;
    }

    if ($condiciones !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $condiciones);
    }

    $sql .= ' ORDER BY co.fecha_vencimiento ASC, c.razon_social ASC, co.id ASC';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

function cobro_listar_por_cliente(int $clienteId): array
{
    $stmt = db()->prepare(
        'SELECT id, concepto, periodo_etiqueta, monto, moneda, monto_pagado, fecha_vencimiento, estado
         FROM cobros
         WHERE cliente_id = :cliente_id
         ORDER BY fecha_vencimiento DESC, id DESC'
    );
    $stmt->execute(['cliente_id' => $clienteId]);

    return $stmt->fetchAll();
}

function cobro_listar_por_plan(int $planId): array
{
    $stmt = db()->prepare(
        'SELECT id, concepto, periodo_etiqueta, monto, moneda, monto_pagado, fecha_vencimiento, estado
         FROM cobros
         WHERE plan_id = :plan_id
         ORDER BY fecha_vencimiento DESC, id DESC'
    );
    $stmt->execute(['plan_id' => $planId]);

    return $stmt->fetchAll();
}

function cobro_avisos(int $cobroId): array
{
    $stmt = db()->prepare(
        'SELECT id, tipo, destinatario, asunto, resultado, detalle, created_at
         FROM cobro_avisos
         WHERE cobro_id = :cobro_id
         ORDER BY id DESC'
    );
    $stmt->execute(['cobro_id' => $cobroId]);

    return $stmt->fetchAll();
}

function cobro_pagos(int $cobroId): array
{
    $stmt = db()->prepare(
        'SELECT p.id, p.fecha_pago, p.monto, p.medio_pago, p.nota, p.factura_id,
                f.serie_numero, f.tipo_documento
         FROM cobro_pagos p
         LEFT JOIN facturas f ON f.id = p.factura_id
         WHERE p.cobro_id = :cobro_id
         ORDER BY p.fecha_pago ASC, p.id ASC'
    );
    $stmt->execute(['cobro_id' => $cobroId]);

    return $stmt->fetchAll();
}

function cobro_facturas_cliente(array $cobro): array
{
    $stmt = db()->prepare(
        'SELECT id, tipo_documento, serie_numero, fecha_emision, moneda, total
         FROM facturas
         WHERE emisor_ruc = :emisor
           AND (cliente_id = :cliente_id OR cliente_documento = :ruc)
         ORDER BY fecha_emision DESC, id DESC'
    );
    $stmt->execute([
        'emisor' => factura_ruc_emisor(),
        'cliente_id' => (int) $cobro['cliente_id'],
        'ruc' => (string) $cobro['ruc'],
    ]);

    return $stmt->fetchAll();
}

function cobro_contar_abiertos(): int
{
    return (int) db()->query(
        "SELECT COUNT(*) FROM cobros WHERE estado IN ('pendiente', 'avisado', 'parcial', 'vencido')"
    )->fetchColumn();
}

function cobro_contar_estado(string $estado): int
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM cobros WHERE estado = :estado');
    $stmt->execute(['estado' => $estado]);

    return (int) $stmt->fetchColumn();
}

function cobro_cliente_tiene_cobros(int $clienteId): bool
{
    $stmt = db()->prepare('SELECT id FROM cobros WHERE cliente_id = :cliente_id LIMIT 1');
    $stmt->execute(['cliente_id' => $clienteId]);

    return (bool) $stmt->fetch();
}

function cobro_plan_tiene_cobros(int $planId): bool
{
    $stmt = db()->prepare('SELECT id FROM cobros WHERE plan_id = :plan_id LIMIT 1');
    $stmt->execute(['plan_id' => $planId]);

    return (bool) $stmt->fetch();
}

function cobro_ultimo_proceso(): ?array
{
    $fila = db()->query(
        'SELECT origen, generados, avisos_enviados, avisos_fallidos, vencidos, detalle, created_at
         FROM proceso_cobros
         ORDER BY id DESC
         LIMIT 1'
    )->fetch();

    return $fila ?: null;
}

function cobro_registrar_aviso(int $cobroId, string $tipo, ?string $destinatario, string $asunto, string $resultado, ?string $detalle = null): void
{
    $stmt = db()->prepare(
        'INSERT INTO cobro_avisos (cobro_id, tipo, destinatario, asunto, resultado, detalle)
         VALUES (:cobro_id, :tipo, :destinatario, :asunto, :resultado, :detalle)'
    );
    $stmt->execute([
        'cobro_id' => $cobroId,
        'tipo' => $tipo,
        'destinatario' => $destinatario,
        'asunto' => $asunto,
        'resultado' => $resultado,
        'detalle' => $detalle,
    ]);
}

function cobro_pago_desde_post(): array
{
    $monto = str_replace(' ', '', trim((string) ($_POST['monto'] ?? '')));
    if (str_contains($monto, ',') && !str_contains($monto, '.')) {
        $monto = str_replace(',', '.', $monto);
    }

    return [
        'fecha_pago' => fecha_a_iso(trim((string) ($_POST['fecha_pago'] ?? ''))),
        'monto' => $monto,
        'medio_pago' => trim((string) ($_POST['medio_pago'] ?? '')),
        'factura_id' => (string) ((int) ($_POST['factura_id'] ?? 0)),
        'nota' => trim((string) ($_POST['nota'] ?? '')),
    ];
}

function cobro_pago_validar(array $datos, array $cobro): array
{
    $errores = [];
    $saldo = cobro_saldo($cobro);

    if ($cobro['estado'] === 'pagado' || $saldo <= 0) {
        $errores['formulario'] = 'Este cobro ya está pagado.';
        return $errores;
    }

    $fecha = DateTimeImmutable::createFromFormat('Y-m-d', $datos['fecha_pago']);
    if ($fecha === false || $fecha->format('Y-m-d') !== $datos['fecha_pago']) {
        $errores['fecha_pago'] = 'Ingresa una fecha de pago válida.';
    }

    if ($datos['monto'] === '' || !is_numeric($datos['monto']) || (float) $datos['monto'] <= 0) {
        $errores['monto'] = 'El monto pagado debe ser mayor que cero.';
    } elseif ((float) $datos['monto'] - $saldo > 0.009) {
        $errores['monto'] = 'El monto no puede superar el saldo de ' . plan_formato_monto((string) $saldo, (string) $cobro['moneda']) . '.';
    }

    if (!isset(cobro_medios_pago()[$datos['medio_pago']])) {
        $errores['medio_pago'] = 'Selecciona el medio de pago.';
    }

    $facturaId = (int) $datos['factura_id'];
    if ($facturaId > 0) {
        $factura = factura_por_id($facturaId);
        $rucFactura = factura_normalizar_ruc((string) ($factura['cliente_documento'] ?? ''));
        if ($factura === null || ($rucFactura !== (string) $cobro['ruc'] && (int) ($factura['cliente_id'] ?? 0) !== (int) $cobro['cliente_id'])) {
            $errores['factura_id'] = 'Selecciona una factura de este cliente.';
        }
    }

    if (mb_strlen($datos['nota']) > 255) {
        $errores['nota'] = 'La nota no puede superar 255 caracteres.';
    }

    return $errores;
}

function cobro_pago_guardar(array $cobro, array $datos): void
{
    $pdo = db();
    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare(
            'INSERT INTO cobro_pagos (cobro_id, factura_id, fecha_pago, monto, medio_pago, nota)
             VALUES (:cobro_id, :factura_id, :fecha_pago, :monto, :medio_pago, :nota)'
        );
        $stmt->execute([
            'cobro_id' => (int) $cobro['id'],
            'factura_id' => (int) $datos['factura_id'] > 0 ? (int) $datos['factura_id'] : null,
            'fecha_pago' => $datos['fecha_pago'],
            'monto' => number_format((float) $datos['monto'], 2, '.', ''),
            'medio_pago' => $datos['medio_pago'],
            'nota' => $datos['nota'] !== '' ? $datos['nota'] : null,
        ]);

        cobro_recalcular_pago((int) $cobro['id']);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function cobro_recalcular_pago(int $cobroId): void
{
    $cobro = cobro_por_id($cobroId);
    if ($cobro === null) {
        return;
    }

    $stmt = db()->prepare('SELECT COALESCE(SUM(monto), 0) FROM cobro_pagos WHERE cobro_id = :cobro_id');
    $stmt->execute(['cobro_id' => $cobroId]);
    $pagado = round((float) $stmt->fetchColumn(), 2);
    $monto = round((float) $cobro['monto'], 2);
    $hoy = date('Y-m-d');

    if ($pagado + 0.009 >= $monto) {
        $estado = 'pagado';
    } elseif ($pagado > 0 && $cobro['fecha_vencimiento'] < $hoy && $cobro['fecha_mora'] !== null) {
        $estado = 'vencido';
    } elseif ($pagado > 0) {
        $estado = 'parcial';
    } elseif ($cobro['fecha_vencimiento'] < $hoy && $cobro['fecha_mora'] !== null) {
        $estado = 'vencido';
    } elseif ($cobro['fecha_solicitud'] !== null) {
        $estado = 'avisado';
    } else {
        $estado = 'pendiente';
    }

    $update = db()->prepare(
        'UPDATE cobros
         SET monto_pagado = :monto_pagado, estado = :estado
         WHERE id = :id'
    );
    $update->execute([
        'monto_pagado' => number_format($pagado, 2, '.', ''),
        'estado' => $estado,
        'id' => $cobroId,
    ]);
}
