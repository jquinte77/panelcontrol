<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';
require_once dirname(__DIR__) . '/Servicios/EstadoCuentaPdfServicio.php';

const ESTADO_CUENTA_MAX_BYTES = 15728640;

function estado_cuenta_asegurar_tablas(): void
{
    db()->exec(
        'CREATE TABLE IF NOT EXISTS estados_cuenta (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            archivo VARCHAR(255) NOT NULL,
            archivo_original VARCHAR(255) NOT NULL,
            hash_sha256 CHAR(64) NOT NULL,
            paginas SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            total_lineas INT UNSIGNED NOT NULL DEFAULT 0,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uk_estados_cuenta_hash (hash_sha256)
        ) ENGINE=InnoDB
          DEFAULT CHARSET=utf8mb4
          COLLATE=utf8mb4_unicode_ci'
    );

    db()->exec(
        'CREATE TABLE IF NOT EXISTS estado_cuenta_lineas (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            estado_id INT UNSIGNED NOT NULL,
            pagina SMALLINT UNSIGNED NOT NULL,
            numero_linea INT UNSIGNED NOT NULL,
            texto VARCHAR(1000) NOT NULL,
            fecha DATE NULL,
            fecha_valor DATE NULL,
            descripcion VARCHAR(500) NULL,
            monto DECIMAL(14,2) NULL,
            cargo DECIMAL(14,2) NULL,
            abono DECIMAL(14,2) NULL,
            saldo DECIMAL(14,2) NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_estado_cuenta_lineas_estado (estado_id, pagina, numero_linea),
            CONSTRAINT fk_estado_cuenta_lineas_estado
                FOREIGN KEY (estado_id) REFERENCES estados_cuenta (id)
                ON UPDATE CASCADE
                ON DELETE CASCADE
        ) ENGINE=InnoDB
          DEFAULT CHARSET=utf8mb4
          COLLATE=utf8mb4_unicode_ci'
    );

    estado_cuenta_asegurar_columna('fecha_valor', 'DATE NULL AFTER fecha');
    estado_cuenta_asegurar_columna('cargo', 'DECIMAL(14,2) NULL AFTER monto');
    estado_cuenta_asegurar_columna('abono', 'DECIMAL(14,2) NULL AFTER cargo');
}

function estado_cuenta_asegurar_columna(string $columna, string $definicion): void
{
    $stmt = db()->query('SHOW COLUMNS FROM estado_cuenta_lineas LIKE ' . db()->quote($columna));
    if ($stmt !== false && $stmt->fetch()) {
        return;
    }

    db()->exec('ALTER TABLE estado_cuenta_lineas ADD COLUMN ' . $columna . ' ' . $definicion);
}

function estado_cuenta_carpeta(): string
{
    $carpeta = dirname(__DIR__, 2) . '/uploads/estados_cuenta';

    if (!is_dir($carpeta) && !mkdir($carpeta, 0775, true) && !is_dir($carpeta)) {
        throw new RuntimeException('No se pudo crear la carpeta de estados de cuenta.');
    }

    if (!is_writable($carpeta)) {
        throw new RuntimeException('La carpeta uploads/estados_cuenta no tiene permiso de escritura.');
    }

    $htaccess = $carpeta . '/.htaccess';
    if (!is_file($htaccess)) {
        file_put_contents($htaccess, "Require all denied\n");
    }

    return $carpeta;
}

function estado_cuenta_error_subida(int $error): string
{
    return match ($error) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'El PDF supera el tamaño máximo permitido por el hosting.',
        UPLOAD_ERR_PARTIAL => 'El PDF se subió incompleto. Inténtalo de nuevo.',
        UPLOAD_ERR_NO_FILE => 'Selecciona el PDF del estado de cuenta.',
        UPLOAD_ERR_NO_TMP_DIR => 'El hosting no tiene carpeta temporal para subir archivos.',
        UPLOAD_ERR_CANT_WRITE => 'El hosting no pudo guardar el PDF temporal.',
        UPLOAD_ERR_EXTENSION => 'Una extensión de PHP bloqueó la subida del PDF.',
        default => 'No se pudo subir el PDF del estado de cuenta.',
    };
}

function estado_cuenta_listar(): array
{
    estado_cuenta_asegurar_tablas();

    return db()->query(
        'SELECT id, archivo, archivo_original, paginas, total_lineas, created_at
         FROM estados_cuenta
         ORDER BY id DESC'
    )->fetchAll();
}

function estado_cuenta_por_id(int $id): ?array
{
    estado_cuenta_asegurar_tablas();

    $stmt = db()->prepare(
        'SELECT id, archivo, archivo_original, paginas, total_lineas, created_at
         FROM estados_cuenta
         WHERE id = :id
         LIMIT 1'
    );
    $stmt->execute(['id' => $id]);
    $fila = $stmt->fetch();

    return $fila ?: null;
}

function estado_cuenta_lineas(int $estadoId): array
{
    estado_cuenta_asegurar_tablas();

    estado_cuenta_reinterpretar_lineas($estadoId);

    $stmt = db()->prepare(
        'SELECT id, pagina, numero_linea, texto, fecha, fecha_valor, descripcion, monto, cargo, abono, saldo
         FROM estado_cuenta_lineas
         WHERE estado_id = :estado_id
         ORDER BY pagina ASC, numero_linea ASC, id ASC'
    );
    $stmt->execute(['estado_id' => $estadoId]);

    return $stmt->fetchAll();
}

function estado_cuenta_reinterpretar_lineas(int $estadoId): void
{
    $stmt = db()->prepare(
        'SELECT id, texto, fecha, fecha_valor, descripcion, monto, cargo, abono, saldo
         FROM estado_cuenta_lineas
         WHERE estado_id = :estado_id'
    );
    $stmt->execute(['estado_id' => $estadoId]);
    $lineas = $stmt->fetchAll();
    if ($lineas === []) {
        return;
    }

    $anio = estado_cuenta_anio_desde_textos(array_column($lineas, 'texto'));
    $actualizar = db()->prepare(
        'UPDATE estado_cuenta_lineas
         SET fecha = :fecha,
             fecha_valor = :fecha_valor,
             descripcion = :descripcion,
             monto = :monto,
             cargo = :cargo,
             abono = :abono,
             saldo = :saldo
         WHERE id = :id'
    );

    foreach ($lineas as $linea) {
        $datos = estado_cuenta_interpretar_linea((string) $linea['texto'], $anio);
        $actualizar->execute([
            'id' => (int) $linea['id'],
            'fecha' => $datos['fecha'],
            'fecha_valor' => $datos['fecha_valor'],
            'descripcion' => $datos['descripcion'],
            'monto' => $datos['monto'],
            'cargo' => $datos['cargo'],
            'abono' => $datos['abono'],
            'saldo' => $datos['saldo'],
        ]);
    }
}

function estado_cuenta_ruta(array $estado): ?string
{
    $nombre = basename((string) ($estado['archivo'] ?? ''));
    if ($nombre === '' || str_contains($nombre, '..')) {
        return null;
    }

    $ruta = estado_cuenta_carpeta() . '/' . $nombre;

    return is_file($ruta) ? $ruta : null;
}

function estado_cuenta_guardar_pdf(?array $archivo, string $clave = ''): array
{
    estado_cuenta_asegurar_tablas();

    if ($archivo === null || ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'mensaje' => 'Selecciona el PDF del estado de cuenta.'];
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

    if ($tamano <= 0 || $tamano > ESTADO_CUENTA_MAX_BYTES) {
        return ['ok' => false, 'mensaje' => 'El PDF debe pesar menos de 15 MB.'];
    }

    if ($temporal === '' || !is_file($temporal)) {
        return ['ok' => false, 'mensaje' => 'No se recibió el PDF del estado de cuenta.'];
    }

    $inicio = (string) file_get_contents($temporal, false, null, 0, 1024);
    if (estado_cuenta_pdf_normalizar($inicio) === null) {
        return ['ok' => false, 'mensaje' => 'El archivo no es un PDF válido. Ábrelo, guárdalo otra vez como PDF y vuelve a subirlo.'];
    }

    $hash = hash_file('sha256', $temporal);
    if (!is_string($hash) || $hash === '') {
        return ['ok' => false, 'mensaje' => 'No se pudo leer el PDF del estado de cuenta.'];
    }

    $existente = db()->prepare('SELECT id FROM estados_cuenta WHERE hash_sha256 = :hash LIMIT 1');
    $existente->execute(['hash' => $hash]);
    $idExistente = (int) $existente->fetchColumn();
    if ($idExistente > 0) {
        return [
            'ok' => false,
            'mensaje' => 'Ese PDF ya fue cargado.',
            'id' => $idExistente,
        ];
    }

    $extraido = estado_cuenta_pdf_extraer($temporal, $clave);
    if (empty($extraido['ok'])) {
        return ['ok' => false, 'mensaje' => (string) ($extraido['mensaje'] ?? 'No se pudo leer el PDF.')];
    }

    $lineas = $extraido['lineas'] ?? [];
    if ($lineas === []) {
        return ['ok' => false, 'mensaje' => 'El PDF no tiene líneas para guardar.'];
    }

    $nombreGuardado = 'estado_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.pdf';
    $destino = estado_cuenta_carpeta() . '/' . $nombreGuardado;
    $movido = is_uploaded_file($temporal) ? move_uploaded_file($temporal, $destino) : copy($temporal, $destino);
    if (!$movido) {
        return ['ok' => false, 'mensaje' => 'No se pudo guardar el PDF en uploads/estados_cuenta.'];
    }

    $pdo = db();
    $pdo->beginTransaction();

    try {
        $insertar = $pdo->prepare(
            'INSERT INTO estados_cuenta
                (archivo, archivo_original, hash_sha256, paginas, total_lineas)
             VALUES
                (:archivo, :archivo_original, :hash_sha256, :paginas, :total_lineas)'
        );
        $insertar->execute([
            'archivo' => $nombreGuardado,
            'archivo_original' => mb_substr($nombreOriginal, 0, 255),
            'hash_sha256' => $hash,
            'paginas' => (int) ($extraido['paginas'] ?? 1),
            'total_lineas' => count($lineas),
        ]);
        $estadoId = (int) $pdo->lastInsertId();

        $insertarLinea = $pdo->prepare(
            'INSERT INTO estado_cuenta_lineas
                (estado_id, pagina, numero_linea, texto, fecha, fecha_valor, descripcion, monto, cargo, abono, saldo)
             VALUES
                (:estado_id, :pagina, :numero_linea, :texto, :fecha, :fecha_valor, :descripcion, :monto, :cargo, :abono, :saldo)'
        );

        $anio = estado_cuenta_anio_desde_textos(array_column($lineas, 'texto'));
        foreach ($lineas as $linea) {
            $texto = (string) ($linea['texto'] ?? '');
            $datos = estado_cuenta_interpretar_linea($texto, $anio);
            $insertarLinea->execute([
                'estado_id' => $estadoId,
                'pagina' => (int) ($linea['pagina'] ?? 1),
                'numero_linea' => (int) ($linea['numero_linea'] ?? 0),
                'texto' => $texto,
                'fecha' => $datos['fecha'],
                'fecha_valor' => $datos['fecha_valor'],
                'descripcion' => $datos['descripcion'],
                'monto' => $datos['monto'],
                'cargo' => $datos['cargo'],
                'abono' => $datos['abono'],
                'saldo' => $datos['saldo'],
            ]);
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
        'id' => $estadoId,
        'mensaje' => 'Se guardaron ' . count($lineas) . ' líneas del estado de cuenta.',
    ];
}

function estado_cuenta_eliminar(int $id): void
{
    $estado = estado_cuenta_por_id($id);
    if ($estado === null) {
        throw new RuntimeException('El estado de cuenta no existe.');
    }

    $ruta = estado_cuenta_ruta($estado);
    $stmt = db()->prepare('DELETE FROM estados_cuenta WHERE id = :id');
    $stmt->execute(['id' => $id]);

    if ($ruta !== null && is_file($ruta)) {
        unlink($ruta);
    }
}

function estado_cuenta_importe(?float $monto): string
{
    if ($monto === null) {
        return '';
    }

    return number_format($monto, 2, '.', ',');
}
