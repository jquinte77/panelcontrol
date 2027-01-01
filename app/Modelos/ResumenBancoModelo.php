<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';
require_once dirname(__DIR__) . '/Servicios/EstadoCuentaPdfServicio.php';
require_once dirname(__DIR__) . '/Servicios/ResumenBancoRelacionServicio.php';
require_once __DIR__ . '/EstadoCuentaModelo.php';

const RESUMEN_BANCO_MAX_BYTES = 15728640;

function resumen_banco_asegurar_tablas(): void
{
    db()->exec(
        'CREATE TABLE IF NOT EXISTS resumenes_banco (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            archivo VARCHAR(255) NOT NULL,
            archivo_original VARCHAR(255) NOT NULL,
            hash_sha256 CHAR(64) NOT NULL,
            paginas SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            total_operaciones INT UNSIGNED NOT NULL DEFAULT 0,
            fecha_desde DATE NULL,
            fecha_hasta DATE NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uk_resumenes_banco_hash (hash_sha256)
        ) ENGINE=InnoDB
          DEFAULT CHARSET=utf8mb4
          COLLATE=utf8mb4_unicode_ci'
    );

    db()->exec(
        'CREATE TABLE IF NOT EXISTS resumen_banco_operaciones (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            resumen_id INT UNSIGNED NOT NULL,
            pagina SMALLINT UNSIGNED NOT NULL,
            numero INT UNSIGNED NOT NULL,
            fecha DATE NULL,
            descripcion VARCHAR(500) NULL,
            causal VARCHAR(20) NULL,
            moneda VARCHAR(10) NULL,
            monto DECIMAL(14,2) NULL,
            cargo DECIMAL(14,2) NULL,
            abono DECIMAL(14,2) NULL,
            hora VARCHAR(8) NULL,
            nro_operacion VARCHAR(20) NULL,
            cuenta VARCHAR(40) NULL,
            nombre VARCHAR(180) NULL,
            texto VARCHAR(1000) NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_resumen_banco_operaciones_resumen (resumen_id, fecha, numero),
            CONSTRAINT fk_resumen_banco_operaciones_resumen
                FOREIGN KEY (resumen_id) REFERENCES resumenes_banco (id)
                ON UPDATE CASCADE
                ON DELETE CASCADE
        ) ENGINE=InnoDB
          DEFAULT CHARSET=utf8mb4
          COLLATE=utf8mb4_unicode_ci'
    );

    resumen_banco_asegurar_columna('factura_id', 'INT UNSIGNED NULL AFTER texto');
    resumen_banco_asegurar_columna('cobro_id', 'INT UNSIGNED NULL AFTER factura_id');
    resumen_banco_asegurar_columna('relacion_origen', 'VARCHAR(20) NULL AFTER cobro_id');
}

function resumen_banco_asegurar_columna(string $columna, string $definicion): void
{
    $stmt = db()->query('SHOW COLUMNS FROM resumen_banco_operaciones LIKE ' . db()->quote($columna));
    if ($stmt !== false && $stmt->fetch()) {
        return;
    }

    db()->exec('ALTER TABLE resumen_banco_operaciones ADD COLUMN ' . $columna . ' ' . $definicion);
}

function resumen_banco_carpeta(): string
{
    $carpeta = dirname(__DIR__, 2) . '/uploads/resumen_banco';

    if (!is_dir($carpeta) && !mkdir($carpeta, 0775, true) && !is_dir($carpeta)) {
        throw new RuntimeException('No se pudo crear la carpeta de resúmenes del banco.');
    }

    if (!is_writable($carpeta)) {
        throw new RuntimeException('La carpeta uploads/resumen_banco no tiene permiso de escritura.');
    }

    $htaccess = $carpeta . '/.htaccess';
    if (!is_file($htaccess)) {
        file_put_contents($htaccess, "Require all denied\n");
    }

    return $carpeta;
}

function resumen_banco_listar(): array
{
    resumen_banco_asegurar_tablas();

    return db()->query(
        'SELECT id, archivo, archivo_original, paginas, total_operaciones, fecha_desde, fecha_hasta, created_at
         FROM resumenes_banco
         ORDER BY id DESC'
    )->fetchAll();
}

function resumen_banco_por_id(int $id): ?array
{
    resumen_banco_asegurar_tablas();

    $stmt = db()->prepare(
        'SELECT id, archivo, archivo_original, paginas, total_operaciones, fecha_desde, fecha_hasta, created_at
         FROM resumenes_banco
         WHERE id = :id
         LIMIT 1'
    );
    $stmt->execute(['id' => $id]);
    $fila = $stmt->fetch();

    return $fila ?: null;
}

function resumen_banco_operaciones(int $resumenId, array $filtros = []): array
{
    resumen_banco_asegurar_tablas();

    $sql = 'SELECT o.id, o.pagina, o.numero, o.fecha, o.descripcion, o.causal, o.moneda, o.monto, o.cargo, o.abono,
                   o.hora, o.nro_operacion, o.cuenta, o.nombre, o.texto, o.factura_id, o.cobro_id, o.relacion_origen,
                   f.serie_numero AS factura_serie, f.cliente_razon_social AS factura_cliente, f.total AS factura_total,
                   co.concepto AS cobro_concepto, co.fecha_vencimiento AS cobro_vencimiento, co.monto AS cobro_monto,
                   c.razon_social AS cobro_cliente
            FROM resumen_banco_operaciones o
            LEFT JOIN facturas f ON f.id = o.factura_id
            LEFT JOIN cobros co ON co.id = o.cobro_id
            LEFT JOIN clientes c ON c.id = co.cliente_id
            WHERE o.resumen_id = :resumen_id';
    $params = ['resumen_id' => $resumenId];

    $anio = (int) ($filtros['anio'] ?? 0);
    $mes = (int) ($filtros['mes'] ?? 0);
    $causal = strtoupper(trim((string) ($filtros['causal'] ?? '')));
    $relacion = trim((string) ($filtros['relacion'] ?? ''));
    $busqueda = trim((string) ($filtros['q'] ?? ''));

    if ($anio > 0) {
        $sql .= ' AND YEAR(o.fecha) = :anio';
        $params['anio'] = $anio;
    }
    if ($mes >= 1 && $mes <= 12) {
        $sql .= ' AND MONTH(o.fecha) = :mes';
        $params['mes'] = $mes;
    }
    if ($causal === 'ABONO' || $causal === 'CARGO') {
        $sql .= ' AND o.causal = :causal';
        $params['causal'] = $causal;
    }
    if ($relacion === 'factura') {
        $sql .= ' AND o.factura_id IS NOT NULL';
    } elseif ($relacion === 'cobro') {
        $sql .= ' AND o.cobro_id IS NOT NULL';
    } elseif ($relacion === 'si') {
        $sql .= ' AND (o.factura_id IS NOT NULL OR o.cobro_id IS NOT NULL)';
    } elseif ($relacion === 'no') {
        $sql .= ' AND o.factura_id IS NULL AND o.cobro_id IS NULL';
    }
    if ($busqueda !== '') {
        $sql .= ' AND (o.descripcion LIKE :q_desc
                    OR o.nombre LIKE :q_nombre
                    OR o.nro_operacion LIKE :q_nro
                    OR o.cuenta LIKE :q_cuenta
                    OR o.texto LIKE :q_texto
                    OR f.serie_numero LIKE :q_serie
                    OR f.cliente_razon_social LIKE :q_factura
                    OR c.razon_social LIKE :q_cobro
                    OR co.concepto LIKE :q_concepto)';
        $like = '%' . $busqueda . '%';
        $params['q_desc'] = $like;
        $params['q_nombre'] = $like;
        $params['q_nro'] = $like;
        $params['q_cuenta'] = $like;
        $params['q_texto'] = $like;
        $params['q_serie'] = $like;
        $params['q_factura'] = $like;
        $params['q_cobro'] = $like;
        $params['q_concepto'] = $like;
    }

    $sql .= ' ORDER BY o.fecha ASC, o.numero ASC, o.id ASC';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

function resumen_banco_operacion_por_id(int $id): ?array
{
    resumen_banco_asegurar_tablas();

    $stmt = db()->prepare(
        'SELECT id, resumen_id, fecha, descripcion, causal, moneda, monto, abono, nombre, factura_id, cobro_id, relacion_origen
         FROM resumen_banco_operaciones
         WHERE id = :id
         LIMIT 1'
    );
    $stmt->execute(['id' => $id]);
    $fila = $stmt->fetch();

    return $fila ?: null;
}

function resumen_banco_anios_operaciones(int $resumenId): array
{
    resumen_banco_asegurar_tablas();

    $stmt = db()->prepare(
        'SELECT DISTINCT YEAR(fecha) AS anio
         FROM resumen_banco_operaciones
         WHERE resumen_id = :resumen_id AND fecha IS NOT NULL
         ORDER BY anio DESC'
    );
    $stmt->execute(['resumen_id' => $resumenId]);

    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

function resumen_banco_meses(): array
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

function resumen_banco_guardar_relacion(int $operacionId, ?int $facturaId, ?int $cobroId, string $origen): void
{
    resumen_banco_asegurar_tablas();

    $stmt = db()->prepare(
        'UPDATE resumen_banco_operaciones
         SET factura_id = :factura_id,
             cobro_id = :cobro_id,
             relacion_origen = :relacion_origen
         WHERE id = :id'
    );
    $stmt->execute([
        'factura_id' => $facturaId,
        'cobro_id' => $cobroId,
        'relacion_origen' => $origen,
        'id' => $operacionId,
    ]);
}

function resumen_banco_ruta(array $resumen): ?string
{
    $nombre = basename((string) ($resumen['archivo'] ?? ''));
    if ($nombre === '' || str_contains($nombre, '..')) {
        return null;
    }

    $ruta = resumen_banco_carpeta() . '/' . $nombre;

    return is_file($ruta) ? $ruta : null;
}

function resumen_banco_guardar_pdf(?array $archivo, string $clave = ''): array
{
    resumen_banco_asegurar_tablas();

    if ($archivo === null || ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'mensaje' => 'Selecciona el PDF del resumen.'];
    }

    if (($archivo['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'mensaje' => estado_cuenta_error_subida((int) $archivo['error'])];
    }

    $nombreOriginal = basename((string) ($archivo['name'] ?? ''));
    $temporal = (string) ($archivo['tmp_name'] ?? '');
    $tamano = (int) ($archivo['size'] ?? 0);

    if (!preg_match('/\.pdf$/i', $nombreOriginal)) {
        return ['ok' => false, 'mensaje' => 'Solo se permiten archivos PDF.'];
    }

    if ($tamano <= 0 || $tamano > RESUMEN_BANCO_MAX_BYTES) {
        return ['ok' => false, 'mensaje' => 'El PDF debe pesar menos de 15 MB.'];
    }

    if ($temporal === '' || !is_file($temporal)) {
        return ['ok' => false, 'mensaje' => 'No se recibió el PDF del resumen.'];
    }

    $inicio = (string) file_get_contents($temporal, false, null, 0, 1024);
    if (estado_cuenta_pdf_normalizar($inicio) === null) {
        return ['ok' => false, 'mensaje' => 'El archivo no es un PDF válido.'];
    }

    $hash = hash_file('sha256', $temporal);
    if (!is_string($hash) || $hash === '') {
        return ['ok' => false, 'mensaje' => 'No se pudo leer el PDF del resumen.'];
    }

    $existente = db()->prepare('SELECT id FROM resumenes_banco WHERE hash_sha256 = :hash LIMIT 1');
    $existente->execute(['hash' => $hash]);
    $idExistente = (int) $existente->fetchColumn();
    if ($idExistente > 0) {
        return [
            'ok' => false,
            'mensaje' => 'Ese PDF ya fue cargado.',
            'id' => $idExistente,
        ];
    }

    $extraido = estado_cuenta_pdf_extraer_resumen($temporal, $clave);
    if (empty($extraido['ok'])) {
        return ['ok' => false, 'mensaje' => (string) ($extraido['mensaje'] ?? 'No se pudo leer el PDF.')];
    }

    $operaciones = $extraido['lineas'] ?? [];
    if ($operaciones === []) {
        return ['ok' => false, 'mensaje' => 'El PDF no tiene operaciones para guardar.'];
    }

    $fechas = [];
    foreach ($operaciones as $operacion) {
        if (!empty($operacion['fecha'])) {
            $fechas[] = (string) $operacion['fecha'];
        }
    }
    sort($fechas);

    $nombreGuardado = 'resumen_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.pdf';
    $destino = resumen_banco_carpeta() . '/' . $nombreGuardado;
    $movido = is_uploaded_file($temporal) ? move_uploaded_file($temporal, $destino) : copy($temporal, $destino);
    if (!$movido) {
        return ['ok' => false, 'mensaje' => 'No se pudo guardar el PDF en uploads/resumen_banco.'];
    }

    $pdo = db();
    $pdo->beginTransaction();

    try {
        $insertar = $pdo->prepare(
            'INSERT INTO resumenes_banco
                (archivo, archivo_original, hash_sha256, paginas, total_operaciones, fecha_desde, fecha_hasta)
             VALUES
                (:archivo, :archivo_original, :hash_sha256, :paginas, :total_operaciones, :fecha_desde, :fecha_hasta)'
        );
        $insertar->execute([
            'archivo' => $nombreGuardado,
            'archivo_original' => mb_substr($nombreOriginal, 0, 255),
            'hash_sha256' => $hash,
            'paginas' => (int) ($extraido['paginas'] ?? 1),
            'total_operaciones' => count($operaciones),
            'fecha_desde' => $fechas[0] ?? null,
            'fecha_hasta' => $fechas === [] ? null : $fechas[count($fechas) - 1],
        ]);
        $resumenId = (int) $pdo->lastInsertId();

        $lote = [];
        foreach ($operaciones as $operacion) {
            $lote[] = [
                $resumenId,
                (int) ($operacion['pagina'] ?? 1),
                (int) ($operacion['numero_linea'] ?? 0),
                $operacion['fecha'] ?? null,
                $operacion['descripcion'] ?? null,
                $operacion['causal'] ?? null,
                $operacion['moneda'] ?? null,
                $operacion['monto'] ?? null,
                $operacion['cargo'] ?? null,
                $operacion['abono'] ?? null,
                $operacion['hora'] ?? null,
                $operacion['nro_operacion'] ?? null,
                $operacion['cuenta_mov'] ?? null,
                $operacion['nombre'] ?? null,
                (string) ($operacion['texto'] ?? ''),
            ];

            if (count($lote) === 80) {
                resumen_banco_insertar_operaciones($pdo, $lote);
                $lote = [];
            }
        }

        if ($lote !== []) {
            resumen_banco_insertar_operaciones($pdo, $lote);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        if (is_file($destino)) {
            unlink($destino);
        }
        throw $e;
    }

    return [
        'ok' => true,
        'id' => $resumenId,
        'mensaje' => 'Se guardaron ' . count($operaciones) . ' operaciones del resumen.',
    ];
}

function resumen_banco_insertar_operaciones(PDO $pdo, array $lote): void
{
    $marcas = implode(', ', array_fill(0, count($lote), '(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'));
    $valores = [];
    foreach ($lote as $fila) {
        foreach ($fila as $valor) {
            $valores[] = $valor;
        }
    }

    $stmt = $pdo->prepare(
        'INSERT INTO resumen_banco_operaciones
            (resumen_id, pagina, numero, fecha, descripcion, causal, moneda, monto, cargo, abono, hora, nro_operacion, cuenta, nombre, texto)
         VALUES ' . $marcas
    );
    $stmt->execute($valores);
}

function resumen_banco_documentos_relacion(): array
{
    $facturas = [];
    $pagosFactura = [];
    if (esquema_tabla_existe_resumen('facturas')) {
        if (esquema_tabla_existe_resumen('factura_pagos')) {
            foreach (db()->query('SELECT factura_id, fecha_pago, monto FROM factura_pagos WHERE factura_id IS NOT NULL') as $pago) {
                $pagosFactura[(int) $pago['factura_id']][] = [
                    'fecha' => (string) $pago['fecha_pago'],
                    'monto' => (float) $pago['monto'],
                ];
            }
        }
        foreach (db()->query('SELECT id, serie_numero, fecha_emision, total, moneda, cliente_razon_social FROM facturas ORDER BY fecha_emision DESC, id DESC') as $factura) {
            $id = (int) $factura['id'];
            $facturas[] = [
                'id' => $id,
                'fecha' => (string) $factura['fecha_emision'],
                'total' => (float) $factura['total'],
                'moneda' => (string) $factura['moneda'],
                'cliente' => (string) $factura['cliente_razon_social'],
                'pagos' => $pagosFactura[$id] ?? [],
                'etiqueta' => 'Factura ' . $factura['serie_numero'] . ' · ' . $factura['cliente_razon_social'] . ' · ' . number_format((float) $factura['total'], 2, '.', ','),
            ];
        }
    }

    $cobros = [];
    $pagosCobro = [];
    if (esquema_tabla_existe_resumen('cobros')) {
        if (esquema_tabla_existe_resumen('cobro_pagos')) {
            foreach (db()->query('SELECT cobro_id, fecha_pago, monto FROM cobro_pagos') as $pago) {
                $pagosCobro[(int) $pago['cobro_id']][] = [
                    'fecha' => (string) $pago['fecha_pago'],
                    'monto' => (float) $pago['monto'],
                ];
            }
        }
        $sql = 'SELECT co.id, co.concepto, co.fecha_vencimiento, co.monto, co.moneda, c.razon_social
                FROM cobros co
                INNER JOIN clientes c ON c.id = co.cliente_id
                ORDER BY co.fecha_vencimiento DESC, co.id DESC';
        foreach (db()->query($sql) as $cobro) {
            $id = (int) $cobro['id'];
            $cobros[] = [
                'id' => $id,
                'fecha' => (string) $cobro['fecha_vencimiento'],
                'monto' => (float) $cobro['monto'],
                'moneda' => (string) $cobro['moneda'],
                'cliente' => (string) $cobro['razon_social'],
                'pagos' => $pagosCobro[$id] ?? [],
                'etiqueta' => 'Cobro ' . formato_fecha((string) $cobro['fecha_vencimiento']) . ' · ' . $cobro['razon_social'] . ' · ' . number_format((float) $cobro['monto'], 2, '.', ','),
            ];
        }
    }

    return ['facturas' => $facturas, 'cobros' => $cobros];
}

function esquema_tabla_existe_resumen(string $tabla): bool
{
    $stmt = db()->prepare(
        'SELECT COUNT(*)
         FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = :tabla'
    );
    $stmt->execute(['tabla' => $tabla]);

    return (int) $stmt->fetchColumn() > 0;
}

function resumen_banco_relacionar_automatico(int $resumenId): int
{
    resumen_banco_asegurar_tablas();
    $documentos = resumen_banco_documentos_relacion();
    $operaciones = resumen_banco_operaciones($resumenId);

    $ocupados = [];
    foreach ($operaciones as $operacion) {
        if (!empty($operacion['factura_id'])) {
            $ocupados['factura:' . (int) $operacion['factura_id']] = true;
        }
        if (!empty($operacion['cobro_id'])) {
            $ocupados['cobro:' . (int) $operacion['cobro_id']] = true;
        }
    }

    $asignadas = resumen_banco_asignar_relaciones(
        $operaciones,
        $documentos['facturas'],
        $documentos['cobros'],
        $ocupados
    );

    foreach ($asignadas as $asignada) {
        resumen_banco_guardar_relacion(
            (int) $asignada['operacion_id'],
            $asignada['tipo'] === 'factura' ? (int) $asignada['documento_id'] : null,
            $asignada['tipo'] === 'cobro' ? (int) $asignada['documento_id'] : null,
            'automatica'
        );
    }

    return count($asignadas);
}

function resumen_banco_reparar_importes(int $id): void
{
    resumen_banco_asegurar_tablas();

    $conteo = db()->prepare(
        'SELECT COUNT(*) AS total,
                SUM(monto IS NULL OR monto = 0) AS sin_importe,
                SUM(causal IS NULL OR causal NOT IN (\'ABONO\', \'CARGO\')) AS causal_rara
         FROM resumen_banco_operaciones
         WHERE resumen_id = :resumen_id'
    );
    $conteo->execute(['resumen_id' => $id]);
    $fila = $conteo->fetch();
    $total = (int) ($fila['total'] ?? 0);
    $sinImporte = (int) ($fila['sin_importe'] ?? 0);
    $causalRara = (int) ($fila['causal_rara'] ?? 0);
    if ($total === 0 || ($sinImporte !== $total && $causalRara === 0)) {
        return;
    }

    $resumen = resumen_banco_por_id($id);
    $ruta = $resumen !== null ? resumen_banco_ruta($resumen) : null;
    if ($ruta === null) {
        return;
    }

    $extraido = estado_cuenta_pdf_extraer_resumen($ruta);
    $lineas = $extraido['lineas'] ?? [];
    if (empty($extraido['ok']) || count($lineas) !== $total) {
        return;
    }

    $ids = db()->prepare(
        'SELECT id
         FROM resumen_banco_operaciones
         WHERE resumen_id = :resumen_id
         ORDER BY pagina, numero, id'
    );
    $ids->execute(['resumen_id' => $id]);
    $operaciones = $ids->fetchAll();
    if (count($operaciones) !== count($lineas)) {
        return;
    }

    $actualizar = db()->prepare(
        'UPDATE resumen_banco_operaciones
         SET fecha = :fecha,
             descripcion = :descripcion,
             causal = :causal,
             moneda = :moneda,
             monto = :monto,
             cargo = :cargo,
             abono = :abono,
             hora = :hora,
             nro_operacion = :nro_operacion,
             cuenta = :cuenta,
             nombre = :nombre,
             texto = :texto
         WHERE id = :id'
    );

    foreach ($lineas as $indice => $linea) {
        $actualizar->execute([
            'id' => (int) $operaciones[$indice]['id'],
            'fecha' => $linea['fecha'] ?? null,
            'descripcion' => $linea['descripcion'] ?? null,
            'causal' => $linea['causal'] ?? null,
            'moneda' => $linea['moneda'] ?? null,
            'monto' => $linea['monto'] ?? null,
            'cargo' => $linea['cargo'] ?? null,
            'abono' => $linea['abono'] ?? null,
            'hora' => $linea['hora'] ?? null,
            'nro_operacion' => $linea['nro_operacion'] ?? null,
            'cuenta' => $linea['cuenta_mov'] ?? null,
            'nombre' => $linea['nombre'] ?? null,
            'texto' => mb_substr((string) ($linea['texto'] ?? ''), 0, 1000),
        ]);
    }
}

function resumen_banco_eliminar(int $id): void
{
    $resumen = resumen_banco_por_id($id);
    if ($resumen === null) {
        throw new RuntimeException('El resumen no existe.');
    }

    $ruta = resumen_banco_ruta($resumen);
    $stmt = db()->prepare('DELETE FROM resumenes_banco WHERE id = :id');
    $stmt->execute(['id' => $id]);

    if ($ruta !== null && is_file($ruta)) {
        unlink($ruta);
    }
}
