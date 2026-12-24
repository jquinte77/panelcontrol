<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';
require_once __DIR__ . '/ClienteModelo.php';

function plan_periodicidades(): array
{
    return [
        'mensual' => 'Mensual',
        'trimestral' => 'Trimestral',
        'semestral' => 'Semestral',
        'anual' => 'Anual',
    ];
}

function plan_estados(): array
{
    return [
        'activo' => 'Activo',
        'pausado' => 'Pausado',
        'cancelado' => 'Cancelado',
    ];
}

function plan_monedas(): array
{
    return [
        'PEN' => 'PEN — Soles',
        'USD' => 'USD — Dólares',
    ];
}

function plan_etiqueta_periodicidad(string $valor): string
{
    return plan_periodicidades()[$valor] ?? $valor;
}

function plan_etiqueta_estado(string $valor): string
{
    return plan_estados()[$valor] ?? $valor;
}

function plan_clase_estado(string $valor): string
{
    return match ($valor) {
        'activo' => 'text-bg-success',
        'pausado' => 'text-bg-warning',
        'cancelado' => 'text-bg-secondary',
        default => 'text-bg-light',
    };
}

function plan_formato_monto(string $monto, string $moneda): string
{
    $simbolo = $moneda === 'USD' ? 'US$ ' : 'S/ ';

    return $simbolo . number_format((float) $monto, 2, '.', ',');
}

function plan_vacio(?int $clienteId = null): array
{
    return [
        'id' => null,
        'cliente_id' => $clienteId && $clienteId > 0 ? (string) $clienteId : '',
        'concepto' => '',
        'monto' => '',
        'moneda' => 'PEN',
        'periodicidad' => 'mensual',
        'dia_vencimiento' => '1',
        'fecha_inicio' => date('Y-m-d'),
        'dias_aviso' => '5',
        'estado' => 'activo',
    ];
}

function plan_por_id(int $id): ?array
{
    $stmt = db()->prepare(
        'SELECT p.id, p.cliente_id, p.concepto, p.monto, p.moneda, p.periodicidad,
                p.dia_vencimiento, p.fecha_inicio, p.dias_aviso, p.estado,
                p.created_at, p.updated_at,
                c.ruc, c.razon_social, c.correo
         FROM planes_cobro p
         INNER JOIN clientes c ON c.id = p.cliente_id
         WHERE p.id = :id
         LIMIT 1'
    );
    $stmt->execute(['id' => $id]);
    $fila = $stmt->fetch();

    return $fila ?: null;
}

function plan_desde_post(): array
{
    $monto = str_replace(' ', '', trim((string) ($_POST['monto'] ?? '')));
    if (str_contains($monto, ',') && !str_contains($monto, '.')) {
        $monto = str_replace(',', '.', $monto);
    }

    return [
        'cliente_id' => (string) ((int) ($_POST['cliente_id'] ?? 0)),
        'concepto' => trim((string) ($_POST['concepto'] ?? '')),
        'monto' => $monto,
        'moneda' => strtoupper(trim((string) ($_POST['moneda'] ?? 'PEN'))),
        'periodicidad' => trim((string) ($_POST['periodicidad'] ?? '')),
        'dia_vencimiento' => trim((string) ($_POST['dia_vencimiento'] ?? '')),
        'fecha_inicio' => fecha_a_iso(trim((string) ($_POST['fecha_inicio'] ?? ''))),
        'dias_aviso' => trim((string) ($_POST['dias_aviso'] ?? '')),
        'estado' => trim((string) ($_POST['estado'] ?? '')),
    ];
}

function plan_concepto_en_uso(int $clienteId, string $concepto, ?int $exceptoId = null): bool
{
    $sql = 'SELECT id
            FROM planes_cobro
            WHERE cliente_id = :cliente_id
              AND concepto = :concepto
              AND estado <> :estado';
    $params = [
        'cliente_id' => $clienteId,
        'concepto' => $concepto,
        'estado' => 'cancelado',
    ];

    if ($exceptoId !== null) {
        $sql .= ' AND id <> :id';
        $params['id'] = $exceptoId;
    }

    $stmt = db()->prepare($sql . ' LIMIT 1');
    $stmt->execute($params);

    return (bool) $stmt->fetch();
}

function plan_validar(array $datos, ?int $exceptoId = null): array
{
    $errores = [];
    $clienteId = (int) $datos['cliente_id'];

    if ($clienteId < 1 || cliente_por_id($clienteId) === null) {
        $errores['cliente_id'] = 'Selecciona un cliente registrado.';
    }

    if ($datos['concepto'] === '') {
        $errores['concepto'] = 'El concepto es obligatorio.';
    } elseif (mb_strlen($datos['concepto']) > 255) {
        $errores['concepto'] = 'El concepto no puede superar 255 caracteres.';
    } elseif ($clienteId > 0 && $datos['estado'] !== 'cancelado' && plan_concepto_en_uso($clienteId, $datos['concepto'], $exceptoId)) {
        $errores['concepto'] = 'Ese cliente ya tiene un plan vigente con este concepto.';
    }

    if ($datos['monto'] === '' || !is_numeric($datos['monto']) || (float) $datos['monto'] <= 0) {
        $errores['monto'] = 'El monto debe ser mayor que cero.';
    } elseif ((float) $datos['monto'] > 9999999999.99) {
        $errores['monto'] = 'El monto es demasiado alto.';
    }

    if (!isset(plan_monedas()[$datos['moneda']])) {
        $errores['moneda'] = 'Selecciona una moneda válida.';
    }

    if (!isset(plan_periodicidades()[$datos['periodicidad']])) {
        $errores['periodicidad'] = 'Selecciona la periodicidad del cobro.';
    }

    if (!preg_match('/^\d{1,2}$/', $datos['dia_vencimiento']) || (int) $datos['dia_vencimiento'] < 1 || (int) $datos['dia_vencimiento'] > 31) {
        $errores['dia_vencimiento'] = 'El día de vencimiento debe estar entre 1 y 31.';
    }

    $fecha = DateTimeImmutable::createFromFormat('Y-m-d', $datos['fecha_inicio']);
    if ($fecha === false || $fecha->format('Y-m-d') !== $datos['fecha_inicio']) {
        $errores['fecha_inicio'] = 'Ingresa una fecha de inicio válida.';
    }

    if (!preg_match('/^\d{1,2}$/', $datos['dias_aviso']) || (int) $datos['dias_aviso'] > 60) {
        $errores['dias_aviso'] = 'Los días de anticipación deben estar entre 0 y 60.';
    }

    if (!isset(plan_estados()[$datos['estado']])) {
        $errores['estado'] = 'Selecciona el estado del plan.';
    }

    return $errores;
}

function plan_guardar(array $datos, ?int $id = null): void
{
    $params = [
        'cliente_id' => (int) $datos['cliente_id'],
        'concepto' => $datos['concepto'],
        'monto' => number_format((float) $datos['monto'], 2, '.', ''),
        'moneda' => $datos['moneda'],
        'periodicidad' => $datos['periodicidad'],
        'dia_vencimiento' => (int) $datos['dia_vencimiento'],
        'fecha_inicio' => $datos['fecha_inicio'],
        'dias_aviso' => (int) $datos['dias_aviso'],
        'estado' => $datos['estado'],
    ];

    if ($id === null) {
        $stmt = db()->prepare(
            'INSERT INTO planes_cobro
                (cliente_id, concepto, monto, moneda, periodicidad, dia_vencimiento, fecha_inicio, dias_aviso, estado)
             VALUES
                (:cliente_id, :concepto, :monto, :moneda, :periodicidad, :dia_vencimiento, :fecha_inicio, :dias_aviso, :estado)'
        );
    } else {
        $stmt = db()->prepare(
            'UPDATE planes_cobro
             SET cliente_id = :cliente_id,
                 concepto = :concepto,
                 monto = :monto,
                 moneda = :moneda,
                 periodicidad = :periodicidad,
                 dia_vencimiento = :dia_vencimiento,
                 fecha_inicio = :fecha_inicio,
                 dias_aviso = :dias_aviso,
                 estado = :estado
             WHERE id = :id'
        );
        $params['id'] = $id;
    }

    $stmt->execute($params);
}

function plan_listar(string $busqueda = '', string $estado = ''): array
{
    $sql = 'SELECT p.id, p.cliente_id, p.concepto, p.monto, p.moneda, p.periodicidad,
                   p.dia_vencimiento, p.fecha_inicio, p.dias_aviso, p.estado,
                   c.ruc, c.razon_social
            FROM planes_cobro p
            INNER JOIN clientes c ON c.id = p.cliente_id';
    $condiciones = [];
    $params = [];

    if ($busqueda !== '') {
        $condiciones[] = '(c.ruc LIKE :q_ruc
                        OR c.razon_social LIKE :q_razon
                        OR p.concepto LIKE :q_concepto)';
        $like = '%' . $busqueda . '%';
        $params['q_ruc'] = $like;
        $params['q_razon'] = $like;
        $params['q_concepto'] = $like;
    }

    if ($estado !== '' && isset(plan_estados()[$estado])) {
        $condiciones[] = 'p.estado = :estado';
        $params['estado'] = $estado;
    }

    if ($condiciones !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $condiciones);
    }

    $sql .= ' ORDER BY c.razon_social ASC, p.concepto ASC, p.id ASC';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

function plan_listar_por_cliente(int $clienteId): array
{
    $stmt = db()->prepare(
        'SELECT id, concepto, monto, moneda, periodicidad, dia_vencimiento, fecha_inicio, dias_aviso, estado
         FROM planes_cobro
         WHERE cliente_id = :cliente_id
         ORDER BY estado ASC, concepto ASC, id ASC'
    );
    $stmt->execute(['cliente_id' => $clienteId]);

    return $stmt->fetchAll();
}

function plan_contar_activos(): int
{
    return (int) db()->query("SELECT COUNT(*) FROM planes_cobro WHERE estado = 'activo'")->fetchColumn();
}

function plan_cliente_tiene_planes(int $clienteId): bool
{
    $stmt = db()->prepare('SELECT id FROM planes_cobro WHERE cliente_id = :cliente_id LIMIT 1');
    $stmt->execute(['cliente_id' => $clienteId]);

    return (bool) $stmt->fetch();
}
