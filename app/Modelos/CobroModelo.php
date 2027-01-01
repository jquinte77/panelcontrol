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

function cobro_estados_normalizar(array|string $estado): array
{
    $partes = is_array($estado) ? $estado : (preg_split('/\s*,\s*/', trim($estado)) ?: []);
    $validos = [];

    foreach ($partes as $parte) {
        $codigo = trim((string) $parte);
        if ($codigo !== '' && isset(cobro_estados()[$codigo])) {
            $validos[$codigo] = $codigo;
        }
    }

    return array_values($validos);
}

function cobro_estados_filtro_texto(array $estados): string
{
    return implode(',', cobro_estados_normalizar($estados));
}

function cobro_etiqueta_filtro_estados(array $estados): string
{
    $estados = cobro_estados_normalizar($estados);
    if ($estados === []) {
        return 'Todos los estados';
    }

    $etiquetas = [];
    foreach ($estados as $codigo) {
        $etiquetas[] = cobro_etiqueta_estado($codigo);
    }

    return implode(', ', $etiquetas);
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

function cobro_sql_monto_pagado(string $alias = 'co'): string
{
    return 'COALESCE((SELECT SUM(cp.monto) FROM cobro_pagos cp WHERE cp.cobro_id = ' . $alias . '.id), 0)';
}

function cobro_sql_periodo_etiqueta(string $alias = 'co'): string
{
    return 'CONCAT(DATE_FORMAT(' . $alias . '.periodo_inicio, \'%d/%m/%Y\'), \' al \', DATE_FORMAT(' . $alias . '.periodo_fin, \'%d/%m/%Y\'))';
}

function cobro_sql_calculados(string $alias = 'co'): string
{
    return cobro_sql_monto_pagado($alias) . ' AS monto_pagado, '
        . cobro_sql_periodo_etiqueta($alias) . ' AS periodo_etiqueta, '
        . '(SELECT ca.destinatario FROM cobro_avisos ca WHERE ca.cobro_id = ' . $alias . '.id AND ca.resultado = \'enviado\' ORDER BY ca.id DESC LIMIT 1) AS destinatario_aviso, '
        . '(SELECT ca.asunto FROM cobro_avisos ca WHERE ca.cobro_id = ' . $alias . '.id ORDER BY ca.id DESC LIMIT 1) AS asunto_aviso';
}

function cobro_asegurar_enlace(): void
{
    $columna = db()->query("SHOW COLUMNS FROM cobros LIKE 'enlace_token'")->fetch();
    if ($columna) {
        return;
    }

    db()->exec('ALTER TABLE cobros ADD enlace_token VARCHAR(32) NULL AFTER ultimo_error_aviso');
    db()->exec('CREATE UNIQUE INDEX uk_cobros_enlace ON cobros (enlace_token)');
}

function cobro_token(int $cobroId): string
{
    cobro_asegurar_enlace();
    $stmt = db()->prepare('SELECT enlace_token FROM cobros WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $cobroId]);
    $token = trim((string) $stmt->fetchColumn());

    if ($token !== '') {
        return $token;
    }

    $token = bin2hex(random_bytes(16));
    $update = db()->prepare(
        'UPDATE cobros
         SET enlace_token = :token
         WHERE id = :id
           AND (enlace_token IS NULL OR enlace_token = \'\')'
    );
    $update->execute([
        'token' => $token,
        'id' => $cobroId,
    ]);

    $stmt->execute(['id' => $cobroId]);

    return trim((string) $stmt->fetchColumn());
}

function cobro_url_constancia(array $cobro): string
{
    $ruta = 'constancia_pago.php?t=' . rawurlencode(cobro_token((int) $cobro['id']));
    if (trim((string) ($_SERVER['HTTP_HOST'] ?? '')) !== '') {
        return url_absoluta($ruta);
    }

    $config = function_exists('correo_config') ? correo_config() : [];
    $base = rtrim((string) ($config['url_panel'] ?? ''), '/');
    if ($base === '') {
        $base = 'https://panel.saygeperu1.com/index.php';
    }

    return $base . '/' . $ruta;
}

function cobro_por_token(string $token): ?array
{
    cobro_asegurar_enlace();
    $token = strtolower(trim($token));
    if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
        return null;
    }

    $stmt = db()->prepare(
        'SELECT co.*, c.ruc, c.razon_social, c.correo, c.telefono,
                p.periodicidad, p.dias_aviso, p.estado AS plan_estado,
                ' . cobro_sql_calculados('co') . '
         FROM cobros co
         INNER JOIN clientes c ON c.id = co.cliente_id
         INNER JOIN planes_cobro p ON p.id = co.plan_id
         WHERE co.enlace_token = :token
         LIMIT 1'
    );
    $stmt->execute(['token' => $token]);
    $fila = $stmt->fetch();

    return $fila ?: null;
}

function cobro_por_id(int $id): ?array
{
    $stmt = db()->prepare(
        'SELECT co.*, c.ruc, c.razon_social, c.correo, c.telefono,
                p.periodicidad, p.dias_aviso, p.estado AS plan_estado,
                ' . cobro_sql_calculados('co') . '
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

function cobro_columnas_orden(): array
{
    return [
        'cliente' => 'c.razon_social',
        'concepto' => 'co.concepto',
        'periodo' => 'co.periodo_inicio',
        'monto' => 'co.monto',
        'saldo' => '(co.monto - ' . cobro_sql_monto_pagado('co') . ')',
        'aviso' => 'co.fecha_aviso',
        'vence' => 'co.fecha_vencimiento',
        'estado' => 'co.estado',
    ];
}

function cobro_orden_normalizar(string $orden, string $dir): array
{
    if (!isset(cobro_columnas_orden()[$orden])) {
        $orden = 'vence';
    }

    $dir = strtolower($dir) === 'desc' ? 'desc' : 'asc';

    return [$orden, $dir];
}

function cobro_anios_filtro(): array
{
    $anioActual = (int) date('Y');
    $anios = [];

    for ($desplazamiento = 0; $desplazamiento < 5; $desplazamiento++) {
        $anios[] = $anioActual - $desplazamiento;
    }

    return $anios;
}

function cobro_meses_filtro(): array
{
    return [
        1 => 'Enero',
        2 => 'Febrero',
        3 => 'Marzo',
        4 => 'Abril',
        5 => 'Mayo',
        6 => 'Junio',
        7 => 'Julio',
        8 => 'Agosto',
        9 => 'Septiembre',
        10 => 'Octubre',
        11 => 'Noviembre',
        12 => 'Diciembre',
    ];
}

function cobro_listar(string $busqueda = '', array|string $estado = '', string $orden = 'vence', string $dir = 'asc', int $anio = 0, int $mes = 0): array
{
    [$orden, $dir] = cobro_orden_normalizar($orden, $dir);
    $columnas = cobro_columnas_orden();
    $sql = 'SELECT co.id, co.plan_id, co.cliente_id, co.concepto, co.periodo_inicio, co.periodo_fin,
                   co.monto, co.moneda, co.fecha_aviso, co.fecha_vencimiento,
                   co.estado, co.fecha_solicitud, c.ruc, c.razon_social, c.correo,
                   ' . cobro_sql_calculados('co') . '
            FROM cobros co
            INNER JOIN clientes c ON c.id = co.cliente_id';
    $condiciones = [];
    $params = [];
    $estados = cobro_estados_normalizar($estado);

    if ($anio > 0) {
        $condiciones[] = 'YEAR(co.fecha_vencimiento) = :anio';
        $params['anio'] = $anio;
    }

    if ($mes >= 1 && $mes <= 12) {
        $condiciones[] = 'MONTH(co.fecha_vencimiento) = :mes';
        $params['mes'] = $mes;
    }

    if ($busqueda !== '') {
        $condiciones[] = '(c.ruc LIKE :q_ruc
                        OR c.razon_social LIKE :q_razon
                        OR co.concepto LIKE :q_concepto
                        OR ' . cobro_sql_periodo_etiqueta('co') . ' LIKE :q_periodo)';
        $like = '%' . $busqueda . '%';
        $params['q_ruc'] = $like;
        $params['q_razon'] = $like;
        $params['q_concepto'] = $like;
        $params['q_periodo'] = $like;
    }

    if ($estados !== []) {
        $marcadores = [];
        foreach ($estados as $indice => $codigo) {
            $clave = 'estado_' . $indice;
            $marcadores[] = ':' . $clave;
            $params[$clave] = $codigo;
        }
        $condiciones[] = 'co.estado IN (' . implode(', ', $marcadores) . ')';
    }

    if ($condiciones !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $condiciones);
    }

    $sql .= ' ORDER BY ' . $columnas[$orden] . ' ' . strtoupper($dir)
        . ', co.fecha_vencimiento ASC, c.razon_social ASC, co.id ASC';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

function cobro_asegurar_omitidos(): void
{
    db()->exec(
        'CREATE TABLE IF NOT EXISTS cobros_omitidos (
            plan_id INT UNSIGNED NOT NULL,
            fecha_vencimiento DATE NOT NULL,
            cobro_id INT UNSIGNED NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (plan_id, fecha_vencimiento),
            KEY idx_cobros_omitidos_cobro (cobro_id),
            CONSTRAINT fk_cobros_omitidos_plan
                FOREIGN KEY (plan_id) REFERENCES planes_cobro (id)
                ON UPDATE CASCADE
                ON DELETE CASCADE
        ) ENGINE=InnoDB
          DEFAULT CHARSET=utf8mb4
          COLLATE=utf8mb4_unicode_ci'
    );
}

function cobro_omitir_periodo(int $planId, string $fechaVencimiento, ?int $cobroId = null): void
{
    $stmt = db()->prepare(
        'INSERT INTO cobros_omitidos (plan_id, fecha_vencimiento, cobro_id)
         VALUES (:plan_id, :fecha_vencimiento, :cobro_id)
         ON DUPLICATE KEY UPDATE cobro_id = VALUES(cobro_id)'
    );
    $stmt->execute([
        'plan_id' => $planId,
        'fecha_vencimiento' => $fechaVencimiento,
        'cobro_id' => $cobroId,
    ]);
}

function cobro_eliminar(int $id): void
{
    require_once __DIR__ . '/FacturaPagoModelo.php';
    require_once __DIR__ . '/ConstanciaModelo.php';
    cobro_pago_asegurar_comprobante();
    constancia_asegurar_tabla();
    cobro_asegurar_omitidos();

    $cobro = cobro_por_id($id);
    if ($cobro === null) {
        throw new RuntimeException('El cobro no existe.');
    }

    $pagos = cobro_pagos($id);
    $constancias = constancia_listar_por_cobro($id);
    $archivos = [];

    foreach ($pagos as $pago) {
        $ruta = factura_pago_ruta_archivo($pago);
        if ($ruta !== null) {
            $archivos[] = $ruta;
        }
    }
    foreach ($constancias as $constancia) {
        $ruta = factura_pago_ruta_archivo($constancia);
        if ($ruta !== null) {
            $archivos[] = $ruta;
        }
    }

    $pdo = db();
    $pdo->beginTransaction();

    try {
        cobro_omitir_periodo((int) $cobro['plan_id'], (string) $cobro['fecha_vencimiento'], $id);

        $borrarPagos = $pdo->prepare('DELETE FROM cobro_pagos WHERE cobro_id = :cobro_id');
        $borrarPagos->execute(['cobro_id' => $id]);

        $borrar = $pdo->prepare('DELETE FROM cobros WHERE id = :id');
        $borrar->execute(['id' => $id]);

        if ($borrar->rowCount() !== 1) {
            throw new RuntimeException('No se pudo eliminar el cobro.');
        }

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    foreach ($archivos as $ruta) {
        if (is_file($ruta)) {
            unlink($ruta);
        }
    }
}

function cobro_listar_por_cliente(int $clienteId): array
{
    $stmt = db()->prepare(
        'SELECT id, concepto, monto, moneda, fecha_vencimiento, estado,
                ' . cobro_sql_calculados('cobros') . '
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
        'SELECT id, concepto, monto, moneda, fecha_vencimiento, estado,
                ' . cobro_sql_calculados('cobros') . '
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

function cobro_pago_asegurar_comprobante(): void
{
    $columnas = db()->query('SHOW COLUMNS FROM cobro_pagos')->fetchAll();
    $nombres = array_column($columnas, 'Field');

    if (!in_array('archivo', $nombres, true)) {
        db()->exec('ALTER TABLE cobro_pagos ADD archivo VARCHAR(255) NULL AFTER nota');
    }
    if (!in_array('archivo_original', $nombres, true)) {
        db()->exec('ALTER TABLE cobro_pagos ADD archivo_original VARCHAR(255) NULL AFTER archivo');
    }
}

function cobro_pago_por_id(int $id): ?array
{
    cobro_pago_asegurar_comprobante();
    $stmt = db()->prepare(
        'SELECT id, cobro_id, archivo, archivo_original
         FROM cobro_pagos
         WHERE id = :id
         LIMIT 1'
    );
    $stmt->execute(['id' => $id]);
    $fila = $stmt->fetch();

    return $fila ?: null;
}

function cobro_pagos(int $cobroId): array
{
    cobro_pago_asegurar_comprobante();
    $stmt = db()->prepare(
        'SELECT p.id, p.fecha_pago, p.monto, p.medio_pago, p.nota, p.factura_id,
                p.archivo, p.archivo_original, f.serie_numero, f.tipo_documento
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

function cobro_pago_validar(array $datos, array $cobro, ?array $archivo = null): array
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

    require_once __DIR__ . '/FacturaPagoModelo.php';
    $errorArchivo = (int) ($archivo['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($errorArchivo === UPLOAD_ERR_NO_FILE) {
        $errores['comprobante'] = 'Adjunta la imagen JPG o PNG del comprobante.';
    } elseif ($errorArchivo !== UPLOAD_ERR_OK) {
        $errores['comprobante'] = factura_error_subida($errorArchivo);
    } else {
        $validacion = factura_pago_validar_archivo($archivo);
        if ($validacion !== null) {
            $errores['comprobante'] = $validacion;
        } else {
            $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file((string) $archivo['tmp_name']);
            if ($mime !== 'image/jpeg' && $mime !== 'image/png') {
                $errores['comprobante'] = 'El comprobante debe ser una imagen JPG o PNG.';
            }
        }
    }

    return $errores;
}

function cobro_pago_guardar(array $cobro, array $datos, array $archivo): void
{
    require_once __DIR__ . '/FacturaPagoModelo.php';
    cobro_pago_asegurar_comprobante();

    $guardado = factura_pago_guardar_comprobante($archivo, 'cobro_' . (int) $cobro['id'], FACTURA_PAGO_IMAGEN_MAX_LADO, FACTURA_PAGO_JPEG_CALIDAD, true);
    $pdo = db();
    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare(
            'INSERT INTO cobro_pagos
                (cobro_id, factura_id, fecha_pago, monto, medio_pago, nota, archivo, archivo_original)
             VALUES
                (:cobro_id, :factura_id, :fecha_pago, :monto, :medio_pago, :nota, :archivo, :archivo_original)'
        );
        $stmt->execute([
            'cobro_id' => (int) $cobro['id'],
            'factura_id' => (int) $datos['factura_id'] > 0 ? (int) $datos['factura_id'] : null,
            'fecha_pago' => $datos['fecha_pago'],
            'monto' => number_format((float) $datos['monto'], 2, '.', ''),
            'medio_pago' => $datos['medio_pago'],
            'nota' => $datos['nota'] !== '' ? $datos['nota'] : null,
            'archivo' => $guardado['archivo'],
            'archivo_original' => $guardado['archivo_original'],
        ]);

        cobro_recalcular_pago((int) $cobro['id']);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        $ruta = factura_pago_carpeta() . '/' . $guardado['archivo'];
        if (is_file($ruta)) {
            unlink($ruta);
        }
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
         SET estado = :estado
         WHERE id = :id'
    );
    $update->execute([
        'estado' => $estado,
        'id' => $cobroId,
    ]);
}
