<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';
require_once dirname(__DIR__) . '/Servicios/EstadoCuentaPdfServicio.php';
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

function resumen_banco_operaciones(int $resumenId): array
{
    resumen_banco_asegurar_tablas();

    $stmt = db()->prepare(
        'SELECT id, pagina, numero, fecha, descripcion, causal, moneda, monto, cargo, abono, hora, nro_operacion, cuenta, nombre, texto
         FROM resumen_banco_operaciones
         WHERE resumen_id = :resumen_id
         ORDER BY fecha ASC, numero ASC, id ASC'
    );
    $stmt->execute(['resumen_id' => $resumenId]);

    return $stmt->fetchAll();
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
