<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/Modelos/CobroModelo.php';
require_once __DIR__ . '/CorreoServicio.php';

function cobro_meses_periodicidad(string $periodicidad): int
{
    return match ($periodicidad) {
        'trimestral' => 3,
        'semestral' => 6,
        'anual' => 12,
        default => 1,
    };
}

function cobro_fecha_con_dia(int $anio, int $mes, int $dia): DateTimeImmutable
{
    $ultimo = (int) (new DateTimeImmutable(sprintf('%04d-%02d-01', $anio, $mes)))->format('t');
    $dia = max(1, min($dia, $ultimo));

    return new DateTimeImmutable(sprintf('%04d-%02d-%02d', $anio, $mes, $dia));
}

function cobro_sumar_meses(DateTimeImmutable $fecha, int $meses, int $dia): DateTimeImmutable
{
    $base = $fecha->modify('first day of this month')->modify('+' . $meses . ' month');

    return cobro_fecha_con_dia((int) $base->format('Y'), (int) $base->format('m'), $dia);
}

function cobro_primer_vencimiento(array $plan): DateTimeImmutable
{
    $inicio = new DateTimeImmutable((string) $plan['fecha_inicio']);
    $dia = (int) $plan['dia_vencimiento'];
    $meses = cobro_meses_periodicidad((string) $plan['periodicidad']);
    $candidato = cobro_fecha_con_dia((int) $inicio->format('Y'), (int) $inicio->format('m'), $dia);

    if ($candidato < $inicio) {
        $candidato = cobro_sumar_meses($candidato, 1, $dia);
    }

    $finMinimo = cobro_sumar_meses($inicio, $meses, (int) $inicio->format('d'))->modify('-1 day');
    while ($candidato < $finMinimo) {
        $candidato = cobro_sumar_meses($candidato, $meses, $dia);
    }

    return $candidato;
}

function cobro_etiqueta_periodo(DateTimeImmutable $inicio, DateTimeImmutable $fin): string
{
    return $inicio->format('d/m/Y') . ' al ' . $fin->format('d/m/Y');
}

function cobro_planes_activos(): array
{
    return db()->query(
        "SELECT p.id, p.cliente_id, p.concepto, p.monto, p.moneda, p.periodicidad,
                p.dia_vencimiento, p.fecha_inicio, p.dias_aviso, p.estado,
                c.razon_social, c.correo
         FROM planes_cobro p
         INNER JOIN clientes c ON c.id = p.cliente_id
         WHERE p.estado = 'activo'"
    )->fetchAll();
}

function cobro_vencimientos_existentes(int $planId): array
{
    cobro_asegurar_omitidos();
    $stmt = db()->prepare('SELECT fecha_vencimiento FROM cobros WHERE plan_id = :plan_id');
    $stmt->execute(['plan_id' => $planId]);
    $existentes = [];
    foreach ($stmt->fetchAll() as $fila) {
        $existentes[(string) $fila['fecha_vencimiento']] = true;
    }

    $omitidos = db()->prepare('SELECT fecha_vencimiento FROM cobros_omitidos WHERE plan_id = :plan_id');
    $omitidos->execute(['plan_id' => $planId]);
    foreach ($omitidos->fetchAll() as $fila) {
        $existentes[(string) $fila['fecha_vencimiento']] = true;
    }

    return $existentes;
}

function cobro_vencimientos_a_generar(array $plan, DateTimeImmutable $hoy): array
{
    $inicioPlan = new DateTimeImmutable((string) $plan['fecha_inicio']);
    if ($hoy < $inicioPlan) {
        return [];
    }

    $dia = (int) $plan['dia_vencimiento'];
    $meses = cobro_meses_periodicidad((string) $plan['periodicidad']);
    $vencimiento = cobro_primer_vencimiento($plan);
    $periodoInicio = $inicioPlan;
    $fechas = [];
    $proximoGenerado = false;
    $existentes = cobro_vencimientos_existentes((int) $plan['id']);

    while ($vencimiento <= $hoy->modify('+400 day')) {
        $clave = $vencimiento->format('Y-m-d');
        if (isset($existentes[$clave])) {
            $periodoInicio = $vencimiento->modify('+1 day');
            $vencimiento = cobro_sumar_meses($vencimiento, $meses, $dia);
            continue;
        }

        $aviso = $vencimiento->modify('-' . (int) $plan['dias_aviso'] . ' day');
        if ($aviso < $inicioPlan) {
            $aviso = $inicioPlan;
        }

        $generar = false;
        if ($vencimiento < $hoy) {
            $generar = true;
        } elseif (!$proximoGenerado) {
            $generar = true;
            $proximoGenerado = true;
        } elseif ($hoy >= $aviso) {
            $generar = true;
        }

        if (!$generar) {
            break;
        }

        $fechas[] = [
            'periodo_inicio' => $periodoInicio,
            'periodo_fin' => $vencimiento,
            'fecha_vencimiento' => $vencimiento,
            'fecha_aviso' => $aviso,
        ];

        $periodoInicio = $vencimiento->modify('+1 day');
        $vencimiento = cobro_sumar_meses($vencimiento, $meses, $dia);
    }

    return $fechas;
}

function cobro_ajustar_primer_periodo_corto(array $plan): void
{
    $stmt = db()->prepare(
        'SELECT id, periodo_inicio, fecha_vencimiento, monto_pagado, estado
         FROM cobros
         WHERE plan_id = :plan_id
         ORDER BY fecha_vencimiento ASC, id ASC'
    );
    $stmt->execute(['plan_id' => (int) $plan['id']]);
    $cobros = $stmt->fetchAll();

    if (count($cobros) !== 1) {
        return;
    }

    $cobro = $cobros[0];
    if ((float) $cobro['monto_pagado'] > 0 || in_array((string) $cobro['estado'], ['pagado', 'parcial'], true)) {
        return;
    }

    if ((string) $cobro['periodo_inicio'] !== (string) $plan['fecha_inicio']) {
        return;
    }

    $nuevoVencimiento = cobro_primer_vencimiento($plan);
    $nuevoTexto = $nuevoVencimiento->format('Y-m-d');
    if ((string) $cobro['fecha_vencimiento'] >= $nuevoTexto) {
        return;
    }

    $duplicado = db()->prepare(
        'SELECT id FROM cobros WHERE plan_id = :plan_id AND fecha_vencimiento = :fecha_vencimiento AND id <> :id LIMIT 1'
    );
    $duplicado->execute([
        'plan_id' => (int) $plan['id'],
        'fecha_vencimiento' => $nuevoTexto,
        'id' => (int) $cobro['id'],
    ]);
    if ($duplicado->fetch()) {
        return;
    }

    $inicioPlan = new DateTimeImmutable((string) $plan['fecha_inicio']);
    $aviso = $nuevoVencimiento->modify('-' . (int) $plan['dias_aviso'] . ' day');
    if ($aviso < $inicioPlan) {
        $aviso = $inicioPlan;
    }

    $actualizar = db()->prepare(
        'UPDATE cobros
         SET periodo_fin = :periodo_fin,
             periodo_etiqueta = :periodo_etiqueta,
             fecha_aviso = :fecha_aviso,
             fecha_vencimiento = :fecha_vencimiento
         WHERE id = :id'
    );
    $actualizar->execute([
        'periodo_fin' => $nuevoTexto,
        'periodo_etiqueta' => cobro_etiqueta_periodo($inicioPlan, $nuevoVencimiento),
        'fecha_aviso' => $aviso->format('Y-m-d'),
        'fecha_vencimiento' => $nuevoTexto,
        'id' => (int) $cobro['id'],
    ]);
}

function cobro_generar_periodos(DateTimeImmutable $hoy): int
{
    cobro_asegurar_omitidos();
    $generados = 0;
    $existe = db()->prepare(
        'SELECT id FROM cobros WHERE plan_id = :plan_id AND fecha_vencimiento = :fecha_vencimiento LIMIT 1'
    );
    $omitido = db()->prepare(
        'SELECT plan_id FROM cobros_omitidos WHERE plan_id = :plan_id AND fecha_vencimiento = :fecha_vencimiento LIMIT 1'
    );
    $insertar = db()->prepare(
        'INSERT INTO cobros
            (plan_id, cliente_id, concepto, periodo_inicio, periodo_fin, periodo_etiqueta,
             monto, moneda, fecha_aviso, fecha_vencimiento, estado)
         VALUES
            (:plan_id, :cliente_id, :concepto, :periodo_inicio, :periodo_fin, :periodo_etiqueta,
             :monto, :moneda, :fecha_aviso, :fecha_vencimiento, :estado)'
    );

    $cobroAbierto = db()->prepare(
        'SELECT id FROM cobros WHERE plan_id = :plan_id AND estado <> \'pagado\' LIMIT 1'
    );

    foreach (cobro_planes_activos() as $plan) {
        cobro_ajustar_primer_periodo_corto($plan);
        $cobroAbierto->execute(['plan_id' => (int) $plan['id']]);
        $abierto = $cobroAbierto->fetch();
        $cobroAbierto->closeCursor();
        if ($abierto) {
            continue;
        }

        foreach (cobro_vencimientos_a_generar($plan, $hoy) as $periodo) {
            $existe->execute([
                'plan_id' => (int) $plan['id'],
                'fecha_vencimiento' => $periodo['fecha_vencimiento']->format('Y-m-d'),
            ]);

            if ($existe->fetch()) {
                $existe->closeCursor();
                continue;
            }
            $existe->closeCursor();

            $omitido->execute([
                'plan_id' => (int) $plan['id'],
                'fecha_vencimiento' => $periodo['fecha_vencimiento']->format('Y-m-d'),
            ]);
            if ($omitido->fetch()) {
                $omitido->closeCursor();
                continue;
            }
            $omitido->closeCursor();

            $insertar->execute([
                'plan_id' => (int) $plan['id'],
                'cliente_id' => (int) $plan['cliente_id'],
                'concepto' => $plan['concepto'],
                'periodo_inicio' => $periodo['periodo_inicio']->format('Y-m-d'),
                'periodo_fin' => $periodo['periodo_fin']->format('Y-m-d'),
                'periodo_etiqueta' => cobro_etiqueta_periodo($periodo['periodo_inicio'], $periodo['periodo_fin']),
                'monto' => $plan['monto'],
                'moneda' => $plan['moneda'],
                'fecha_aviso' => $periodo['fecha_aviso']->format('Y-m-d'),
                'fecha_vencimiento' => $periodo['fecha_vencimiento']->format('Y-m-d'),
                'estado' => 'pendiente',
            ]);
            $generados++;
        }
    }

    return $generados;
}

function cobro_texto_aviso(array $cobro, string $tipo): array
{
    $config = correo_config();
    $monto = plan_formato_monto((string) cobro_saldo($cobro), (string) $cobro['moneda']);
    $vence = (new DateTimeImmutable((string) $cobro['fecha_vencimiento']))->format('d/m/Y');
    $instrucciones = trim((string) ($config['instrucciones_pago'] ?? ''));

    $asuntos = [
        'solicitud' => 'Solicitud de pago: ' . $cobro['concepto'],
        'recordatorio' => 'Recordatorio de pago: ' . $cobro['concepto'],
        'mora' => 'Pago vencido: ' . $cobro['concepto'],
    ];
    $intros = [
        'solicitud' => 'Le solicitamos el pago del siguiente cobro.',
        'recordatorio' => 'Le recordamos que el siguiente cobro está próximo a vencer.',
        'mora' => 'El siguiente cobro ya venció y aún registra saldo pendiente.',
    ];

    $texto = 'Hola ' . $cobro['razon_social'] . ",\r\n"
        . $intros[$tipo] . "\r\n"
        . 'Concepto: ' . $cobro['concepto'] . "\r\n"
        . 'Periodo: ' . $cobro['periodo_etiqueta'] . "\r\n"
        . 'Monto: ' . $monto . "\r\n"
        . 'Fecha límite: ' . $vence . "\r\n"
        . "Registra tu pago con un archivo o una captura:\r\n"
        . cobro_url_constancia($cobro) . "\r\n"
        . "Cómo pagar:\r\n"
        . $instrucciones . "\r\n"
        . 'Sayge Perú';

    return [
        'asunto' => $asuntos[$tipo],
        'texto' => $texto,
    ];
}

function cobro_enviar_aviso(array $cobro, string $tipo): array
{
    $correo = trim((string) ($cobro['correo'] ?? ''));
    $contenido = cobro_texto_aviso($cobro, $tipo);
    $asunto = $contenido['asunto'];

    if ($correo === '' || filter_var($correo, FILTER_VALIDATE_EMAIL) === false) {
        cobro_registrar_aviso((int) $cobro['id'], $tipo, $correo !== '' ? $correo : null, $asunto, 'sin_correo', 'El cliente no tiene un correo válido.');
        $stmt = db()->prepare('UPDATE cobros SET ultimo_error_aviso = :error WHERE id = :id');
        $stmt->execute([
            'error' => 'El cliente no tiene correo. El cobro queda pendiente de aviso.',
            'id' => (int) $cobro['id'],
        ]);

        return ['ok' => false, 'motivo' => 'sin_correo'];
    }

    $envio = correo_enviar($correo, $asunto, $contenido['texto']);

    if (empty($envio['ok'])) {
        cobro_registrar_aviso((int) $cobro['id'], $tipo, $correo, $asunto, 'fallido', 'No se pudo enviar el correo.');
        $stmt = db()->prepare('UPDATE cobros SET ultimo_error_aviso = :error WHERE id = :id');
        $stmt->execute([
            'error' => 'El envío falló. El cobro sigue pendiente de aviso y se puede reintentar.',
            'id' => (int) $cobro['id'],
        ]);

        return ['ok' => false, 'motivo' => $envio['motivo'] ?? 'envio'];
    }

    cobro_registrar_aviso((int) $cobro['id'], $tipo, $correo, $asunto, 'enviado', null);

    if ($tipo === 'solicitud') {
        $stmt = db()->prepare(
            'UPDATE cobros
             SET estado = CASE WHEN estado = \'pendiente\' THEN \'avisado\' ELSE estado END,
                 fecha_solicitud = NOW(),
                 destinatario_aviso = :destinatario,
                 asunto_aviso = :asunto,
                 ultimo_error_aviso = NULL
             WHERE id = :id'
        );
    } elseif ($tipo === 'recordatorio') {
        $stmt = db()->prepare(
            'UPDATE cobros
             SET fecha_recordatorio = NOW(),
                 destinatario_aviso = :destinatario,
                 asunto_aviso = :asunto,
                 ultimo_error_aviso = NULL
             WHERE id = :id'
        );
    } else {
        $stmt = db()->prepare(
            'UPDATE cobros
             SET estado = CASE WHEN estado = \'pagado\' THEN estado ELSE \'vencido\' END,
                 fecha_mora = NOW(),
                 destinatario_aviso = :destinatario,
                 asunto_aviso = :asunto,
                 ultimo_error_aviso = NULL
             WHERE id = :id'
        );
    }

    $stmt->execute([
        'destinatario' => $correo,
        'asunto' => $asunto,
        'id' => (int) $cobro['id'],
    ]);

    return ['ok' => true];
}

function cobro_procesar_avisos(DateTimeImmutable $hoy): array
{
    $enviados = 0;
    $fallidos = 0;
    $vencidos = 0;
    $hoyTexto = $hoy->format('Y-m-d');

    $stmt = db()->query(
        "SELECT co.*, c.ruc, c.razon_social, c.correo, p.dias_aviso
         FROM cobros co
         INNER JOIN clientes c ON c.id = co.cliente_id
         INNER JOIN planes_cobro p ON p.id = co.plan_id
         WHERE co.estado <> 'pagado'
         ORDER BY co.fecha_vencimiento ASC, co.id ASC"
    );

    foreach ($stmt->fetchAll() as $cobro) {
        $cobro = cobro_por_id((int) $cobro['id']) ?? $cobro;
        if ($cobro['estado'] === 'pagado' || cobro_saldo($cobro) <= 0) {
            continue;
        }

        if ($cobro['fecha_solicitud'] === null && $hoyTexto >= $cobro['fecha_aviso']) {
            $resultado = cobro_enviar_aviso($cobro, 'solicitud');
            if (!empty($resultado['ok'])) {
                $enviados++;
            } else {
                $fallidos++;
            }
            continue;
        }

        $diasRecordatorio = min(2, max(0, (int) $cobro['dias_aviso']));
        $fechaRecordatorio = (new DateTimeImmutable((string) $cobro['fecha_vencimiento']))
            ->modify('-' . $diasRecordatorio . ' day')
            ->format('Y-m-d');

        if (
            $cobro['fecha_solicitud'] !== null
            && $cobro['fecha_recordatorio'] === null
            && $diasRecordatorio > 0
            && $hoyTexto >= $fechaRecordatorio
            && $hoyTexto < $cobro['fecha_vencimiento']
        ) {
            $resultado = cobro_enviar_aviso($cobro, 'recordatorio');
            if (!empty($resultado['ok'])) {
                $enviados++;
            } else {
                $fallidos++;
            }
            continue;
        }

        if ($hoyTexto > $cobro['fecha_vencimiento'] && $cobro['fecha_mora'] === null) {
            $resultado = cobro_enviar_aviso($cobro, 'mora');
            if (!empty($resultado['ok'])) {
                $enviados++;
                $vencidos++;
            } else {
                $fallidos++;
            }
        }
    }

    return [
        'enviados' => $enviados,
        'fallidos' => $fallidos,
        'vencidos' => $vencidos,
    ];
}

function cobros_proceso_ejecutar(string $origen = 'manual'): array
{
    $candado = fopen(sys_get_temp_dir() . '/panelcontrol_cobros.lock', 'c');
    if ($candado === false || !flock($candado, LOCK_EX | LOCK_NB)) {
        return [
            'ok' => false,
            'generados' => 0,
            'avisos_enviados' => 0,
            'avisos_fallidos' => 0,
            'vencidos' => 0,
            'detalle' => 'El proceso de cobros ya se está ejecutando.',
        ];
    }

    try {
        $hoy = new DateTimeImmutable('today');
        $generados = cobro_generar_periodos($hoy);
        $avisos = cobro_procesar_avisos($hoy);
        $detalle = 'Periodos generados: ' . $generados
            . '. Avisos enviados: ' . $avisos['enviados']
            . '. Avisos pendientes: ' . $avisos['fallidos']
            . '. Vencidos: ' . $avisos['vencidos'] . '.';

        $stmt = db()->prepare(
            'INSERT INTO proceso_cobros (origen, generados, avisos_enviados, avisos_fallidos, vencidos, detalle)
             VALUES (:origen, :generados, :avisos_enviados, :avisos_fallidos, :vencidos, :detalle)'
        );
        $stmt->execute([
            'origen' => $origen,
            'generados' => $generados,
            'avisos_enviados' => $avisos['enviados'],
            'avisos_fallidos' => $avisos['fallidos'],
            'vencidos' => $avisos['vencidos'],
            'detalle' => $detalle,
        ]);

        return [
            'ok' => true,
            'generados' => $generados,
            'avisos_enviados' => $avisos['enviados'],
            'avisos_fallidos' => $avisos['fallidos'],
            'vencidos' => $avisos['vencidos'],
            'detalle' => $detalle,
        ];
    } finally {
        flock($candado, LOCK_UN);
        fclose($candado);
    }
}

function cobros_proceso_si_toca(string $origen = 'panel', int $minutos = 15): ?array
{
    $ultimo = cobro_ultimo_proceso();
    if ($ultimo !== null) {
        $cuando = strtotime((string) $ultimo['created_at']);
        if ($cuando !== false && (time() - $cuando) < ($minutos * 60)) {
            return null;
        }
    }

    return cobros_proceso_ejecutar($origen);
}
