<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';
require_once __DIR__ . '/FacturaModelo.php';
require_once __DIR__ . '/CobroModelo.php';

const FACTURA_PAGO_MAX_BYTES = 8388608;
const FACTURA_PAGO_IMAGEN_MAX_LADO = 640;
const FACTURA_PAGO_JPEG_CALIDAD = 50;

function factura_pago_asegurar_tabla(): void
{
    db()->exec(
        'CREATE TABLE IF NOT EXISTS factura_pagos (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            factura_id INT UNSIGNED NULL,
            fecha_pago DATE NOT NULL,
            monto DECIMAL(12,2) NOT NULL,
            medio_pago VARCHAR(40) NOT NULL,
            nota VARCHAR(255) NULL,
            archivo VARCHAR(255) NOT NULL,
            archivo_original VARCHAR(255) NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_factura_pagos_factura (factura_id),
            CONSTRAINT fk_factura_pagos_factura
                FOREIGN KEY (factura_id) REFERENCES facturas (id)
                ON UPDATE CASCADE
                ON DELETE CASCADE,
            CONSTRAINT chk_factura_pagos_monto CHECK (monto > 0)
        ) ENGINE=InnoDB
          DEFAULT CHARSET=utf8mb4
          COLLATE=utf8mb4_unicode_ci'
    );

    $columna = db()->query("SHOW COLUMNS FROM factura_pagos LIKE 'factura_id'")->fetch();
    if ($columna && strtoupper((string) ($columna['Null'] ?? '')) !== 'YES') {
        db()->exec('ALTER TABLE factura_pagos MODIFY factura_id INT UNSIGNED NULL');
    }

    $indice = db()->query("SHOW INDEX FROM factura_pagos WHERE Key_name = 'idx_factura_pagos_factura'")->fetch();
    if (!$indice) {
        db()->exec('ALTER TABLE factura_pagos ADD INDEX idx_factura_pagos_factura (factura_id)');
    }

    $unico = db()->query("SHOW INDEX FROM factura_pagos WHERE Key_name = 'uk_factura_pagos_factura'")->fetch();
    if ($unico) {
        db()->exec('ALTER TABLE factura_pagos DROP INDEX uk_factura_pagos_factura');
    }
}

function factura_pago_carpeta(): string
{
    $carpeta = dirname(__DIR__, 2) . '/uploads/pagos';

    if (!is_dir($carpeta) && !mkdir($carpeta, 0775, true) && !is_dir($carpeta)) {
        throw new RuntimeException('No se pudo crear la carpeta de comprobantes de pago.');
    }

    if (!is_writable($carpeta)) {
        throw new RuntimeException('La carpeta uploads/pagos no tiene permiso de escritura.');
    }

    return $carpeta;
}

function factura_pago_por_factura(int $facturaId): ?array
{
    $pagos = factura_pagos_por_factura($facturaId);

    return $pagos[0] ?? null;
}

function factura_pagos_por_factura(int $facturaId): array
{
    factura_pago_asegurar_tabla();
    $stmt = db()->prepare(
        'SELECT * FROM factura_pagos
         WHERE factura_id = :factura_id
         ORDER BY fecha_pago ASC, id ASC'
    );
    $stmt->execute(['factura_id' => $facturaId]);

    return $stmt->fetchAll();
}

function factura_pago_monto_pagado(int $facturaId, ?int $excluirPagoId = null): float
{
    factura_pago_asegurar_tabla();
    $sql = 'SELECT COALESCE(SUM(monto), 0) FROM factura_pagos WHERE factura_id = :factura_id';
    $params = ['factura_id' => $facturaId];
    if ($excluirPagoId !== null && $excluirPagoId > 0) {
        $sql .= ' AND id <> :excluir_id';
        $params['excluir_id'] = $excluirPagoId;
    }
    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    return round((float) $stmt->fetchColumn(), 2);
}

function factura_pago_saldo(array $factura, ?int $excluirPagoId = null): float
{
    return max(0, round((float) $factura['total'] - factura_pago_monto_pagado((int) $factura['id'], $excluirPagoId), 2));
}

function factura_pago_estado(float $total, float $pagado): string
{
    if ($pagado <= 0.009) {
        return 'pendiente';
    }
    if ($pagado + 0.009 >= $total) {
        return 'pagado';
    }

    return 'parcial';
}

function factura_pagos_sin_factura_hasta(float $saldo): array
{
    $pagos = [];
    foreach (factura_pagos_sin_factura() as $pago) {
        if ((float) $pago['monto'] - $saldo <= 0.009) {
            $pagos[] = $pago;
        }
    }

    return $pagos;
}

function factura_pago_por_id(int $id): ?array
{
    factura_pago_asegurar_tabla();
    $stmt = db()->prepare('SELECT * FROM factura_pagos WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $id]);
    $fila = $stmt->fetch();

    return $fila ?: null;
}

function factura_pagos_sin_factura(): array
{
    factura_pago_asegurar_tabla();
    $stmt = db()->query(
        'SELECT id, fecha_pago, monto, medio_pago, nota, archivo, archivo_original, created_at
         FROM factura_pagos
         WHERE factura_id IS NULL
         ORDER BY fecha_pago DESC, id DESC'
    );

    return $stmt->fetchAll();
}

function factura_sin_pago_listar(): array
{
    factura_pago_asegurar_tabla();
    $stmt = db()->prepare(
        'SELECT f.id, f.serie_numero, f.fecha_emision, f.cliente_razon_social, f.moneda, f.total,
                COALESCE(SUM(p.monto), 0) AS monto_pagado
         FROM facturas f
         LEFT JOIN factura_pagos p ON p.factura_id = f.id
         WHERE f.emisor_ruc = :emisor
         GROUP BY f.id, f.serie_numero, f.fecha_emision, f.cliente_razon_social, f.moneda, f.total
         HAVING f.total > COALESCE(SUM(p.monto), 0) + 0.009
         ORDER BY f.fecha_emision DESC, f.id DESC'
    );
    $stmt->execute(['emisor' => factura_ruc_emisor()]);

    return $stmt->fetchAll();
}

function factura_pagos_de_listado(array $facturas): array
{
    factura_pago_asegurar_tabla();

    if ($facturas === []) {
        return [];
    }

    $ids = array_map(static fn(array $factura): int => (int) $factura['id'], $facturas);
    $marcadores = implode(',', array_fill(0, count($ids), '?'));
    $stmt = db()->prepare(
        "SELECT factura_id, fecha_pago, monto, medio_pago, archivo, archivo_original
         FROM factura_pagos
         WHERE factura_id IN ($marcadores)"
    );
    $stmt->execute($ids);

    $pagos = [];
    foreach ($stmt->fetchAll() as $pago) {
        $facturaId = (int) $pago['factura_id'];
        if (!isset($pagos[$facturaId])) {
            $pagos[$facturaId] = [
                'cantidad' => 0,
                'monto' => 0.0,
                'archivo' => (string) $pago['archivo'],
            ];
        }
        $pagos[$facturaId]['cantidad']++;
        $pagos[$facturaId]['monto'] = round($pagos[$facturaId]['monto'] + (float) $pago['monto'], 2);
    }

    return $pagos;
}

function factura_pago_desde_post(): array
{
    $monto = str_replace(' ', '', trim((string) ($_POST['monto'] ?? '')));
    if (str_contains($monto, ',') && !str_contains($monto, '.')) {
        $monto = str_replace(',', '.', $monto);
    }

    return [
        'fecha_pago' => fecha_a_iso(trim((string) ($_POST['fecha_pago'] ?? ''))),
        'monto' => $monto,
        'medio_pago' => trim((string) ($_POST['medio_pago'] ?? '')),
        'nota' => trim((string) ($_POST['nota'] ?? '')),
    ];
}

function factura_pago_validar(array $datos, ?array $factura, ?array $archivo, bool $archivoObligatorio, ?int $pagoIdExcluir = null): array
{
    $errores = [];
    $fecha = DateTimeImmutable::createFromFormat('Y-m-d', $datos['fecha_pago']);
    if ($fecha === false || $fecha->format('Y-m-d') !== $datos['fecha_pago']) {
        $errores['fecha_pago'] = 'Ingresa una fecha de pago válida.';
    }

    if ($datos['monto'] === '' || !is_numeric($datos['monto']) || (float) $datos['monto'] <= 0) {
        $errores['monto'] = 'El monto debe ser mayor que cero.';
    } elseif ($factura !== null) {
        $saldo = factura_pago_saldo($factura, $pagoIdExcluir);
        if ((float) $datos['monto'] - $saldo > 0.009) {
            $errores['monto'] = 'El monto no puede superar el saldo de ' . factura_monto($saldo, (string) $factura['moneda']) . '.';
        }
    }

    if (!isset(cobro_medios_pago()[$datos['medio_pago']])) {
        $errores['medio_pago'] = 'Selecciona el medio de pago.';
    }

    if (mb_strlen($datos['nota']) > 255) {
        $errores['nota'] = 'La nota no puede superar 255 caracteres.';
    }

    $errorArchivo = (int) ($archivo['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($errorArchivo === UPLOAD_ERR_NO_FILE) {
        if ($archivoObligatorio) {
            $errores['comprobante'] = 'Adjunta el comprobante JPG, PNG o PDF que envió el cliente.';
        }
    } elseif ($errorArchivo !== UPLOAD_ERR_OK) {
        $errores['comprobante'] = factura_error_subida($errorArchivo);
    } else {
        $validacion = factura_pago_validar_archivo($archivo);
        if ($validacion !== null) {
            $errores['comprobante'] = $validacion;
        }
    }

    return $errores;
}

function factura_pago_validar_archivo(array $archivo): ?string
{
    $tamano = (int) ($archivo['size'] ?? 0);
    if ($tamano <= 0) {
        return 'El comprobante está vacío.';
    }
    if ($tamano > FACTURA_PAGO_MAX_BYTES) {
        return 'El comprobante no puede superar 8 MB.';
    }

    $tmp = (string) ($archivo['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        return 'No se pudo leer el comprobante subido.';
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) $finfo->file($tmp);
    $permitidos = [
        'image/jpeg' => true,
        'image/png' => true,
        'application/pdf' => true,
    ];

    if (!isset($permitidos[$mime])) {
        return 'El comprobante debe ser JPG, PNG o PDF.';
    }

    return null;
}

function factura_pago_extension(string $mime): string
{
    return match ($mime) {
        'image/png' => 'png',
        'application/pdf' => 'pdf',
        default => 'jpg',
    };
}

function factura_pago_guardar(array $factura, array $datos, array $archivo): int
{
    factura_pago_asegurar_tabla();
    $guardado = factura_pago_guardar_comprobante($archivo, 'factura_' . (int) $factura['id'], FACTURA_PAGO_IMAGEN_MAX_LADO, FACTURA_PAGO_JPEG_CALIDAD, true);

    $stmt = db()->prepare(
        'INSERT INTO factura_pagos
            (factura_id, fecha_pago, monto, medio_pago, nota, archivo, archivo_original)
         VALUES
            (:factura_id, :fecha_pago, :monto, :medio_pago, :nota, :archivo, :archivo_original)'
    );
    try {
        $stmt->execute([
            'factura_id' => (int) $factura['id'],
            'fecha_pago' => $datos['fecha_pago'],
            'monto' => number_format((float) $datos['monto'], 2, '.', ''),
            'medio_pago' => $datos['medio_pago'],
            'nota' => $datos['nota'] !== '' ? $datos['nota'] : null,
            'archivo' => $guardado['archivo'],
            'archivo_original' => $guardado['archivo_original'],
        ]);
    } catch (Throwable $e) {
        $ruta = factura_pago_carpeta() . '/' . $guardado['archivo'];
        if (is_file($ruta)) {
            unlink($ruta);
        }
        throw $e;
    }

    return (int) db()->lastInsertId();
}

function factura_pago_actualizar(array $pago, array $datos, ?array $archivo): void
{
    factura_pago_asegurar_tabla();
    $nombreArchivo = (string) ($pago['archivo'] ?? '');
    $nombreOriginal = (string) ($pago['archivo_original'] ?? '');
    $archivoAnterior = $nombreArchivo;

    if (is_array($archivo) && (int) ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
        $prefijo = !empty($pago['factura_id']) ? 'factura_' . (int) $pago['factura_id'] : 'pago_0';
        $guardado = factura_pago_guardar_comprobante($archivo, $prefijo, FACTURA_PAGO_IMAGEN_MAX_LADO, FACTURA_PAGO_JPEG_CALIDAD, true);
        $nombreArchivo = $guardado['archivo'];
        $nombreOriginal = $guardado['archivo_original'];
    }

    if ($nombreArchivo === '') {
        throw new RuntimeException('Falta el comprobante de pago.');
    }

    $stmt = db()->prepare(
        'UPDATE factura_pagos
         SET fecha_pago = :fecha_pago,
             monto = :monto,
             medio_pago = :medio_pago,
             nota = :nota,
             archivo = :archivo,
             archivo_original = :archivo_original
         WHERE id = :id'
    );
    $stmt->execute([
        'id' => (int) $pago['id'],
        'fecha_pago' => $datos['fecha_pago'],
        'monto' => number_format((float) $datos['monto'], 2, '.', ''),
        'medio_pago' => $datos['medio_pago'],
        'nota' => $datos['nota'] !== '' ? $datos['nota'] : null,
        'archivo' => $nombreArchivo,
        'archivo_original' => $nombreOriginal,
    ]);

    if ($archivoAnterior !== '' && $archivoAnterior !== $nombreArchivo) {
        $rutaAnterior = factura_pago_carpeta() . '/' . $archivoAnterior;
        if (is_file($rutaAnterior)) {
            unlink($rutaAnterior);
        }
    }
}

function factura_pago_guardar_archivo(array $archivo, string $prefijo): array
{
    return factura_pago_guardar_comprobante($archivo, $prefijo, FACTURA_PAGO_IMAGEN_MAX_LADO, FACTURA_PAGO_JPEG_CALIDAD, true);
}

function factura_pago_guardar_comprobante(array $archivo, string $prefijo, int $maxLado = FACTURA_PAGO_IMAGEN_MAX_LADO, int $calidad = FACTURA_PAGO_JPEG_CALIDAD, bool $minimo = true): array
{
    $tmp = (string) $archivo['tmp_name'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) $finfo->file($tmp);
    $sello = date('YmdHis') . str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
    $nombreOriginal = basename((string) ($archivo['name'] ?? ($prefijo . '_' . $sello)));
    $carpeta = factura_pago_carpeta();

    if ($mime === 'image/jpeg' || $mime === 'image/png') {
        $nombreJpg = $prefijo . '_' . $sello . '.jpg';
        $destinoJpg = $carpeta . '/' . $nombreJpg;
        $reducida = $minimo
            ? factura_pago_reducir_imagen_minima($tmp, $destinoJpg, $mime)
            : factura_pago_reducir_imagen($tmp, $destinoJpg, $mime, $maxLado, $calidad);
        if ($reducida) {
            return [
                'archivo' => $nombreJpg,
                'archivo_original' => $nombreOriginal,
            ];
        }
        if (is_file($destinoJpg)) {
            unlink($destinoJpg);
        }
    }

    $extension = factura_pago_extension($mime);
    $nombreArchivo = $prefijo . '_' . $sello . '.' . $extension;
    $destino = $carpeta . '/' . $nombreArchivo;

    if (!move_uploaded_file($tmp, $destino)) {
        throw new RuntimeException('No se pudo guardar el comprobante de pago.');
    }

    return [
        'archivo' => $nombreArchivo,
        'archivo_original' => $nombreOriginal,
    ];
}

function factura_pago_reducir_imagen_minima(string $origen, string $destino, string $mime): bool
{
    $pasos = [
        [480, 36],
        [360, 28],
        [280, 22],
    ];
    $mejorDestino = $destino . '.min.jpg';
    $mejorTamano = null;

    foreach ($pasos as [$lado, $calidad]) {
        $intento = $destino . '.paso.jpg';
        if (!factura_pago_reducir_imagen($origen, $intento, $mime, $lado, $calidad, true)) {
            continue;
        }

        $tamano = (int) filesize($intento);
        if ($mejorTamano === null || $tamano < $mejorTamano) {
            if (is_file($mejorDestino)) {
                unlink($mejorDestino);
            }
            rename($intento, $mejorDestino);
            $mejorTamano = $tamano;
        } elseif (is_file($intento)) {
            unlink($intento);
        }

        if ($tamano <= 40 * 1024) {
            break;
        }
    }

    if ($mejorTamano === null || !is_file($mejorDestino)) {
        return false;
    }

    if (is_file($destino)) {
        unlink($destino);
    }
    rename($mejorDestino, $destino);

    $tamanoOriginal = (int) filesize($origen);
    if ($tamanoOriginal > 0 && $tamanoOriginal < (int) filesize($destino) && $mime === 'image/jpeg') {
        unlink($destino);
        return false;
    }

    return true;
}

function factura_pago_reducir_imagen(string $origen, string $destino, string $mime, int $maxLado = FACTURA_PAGO_IMAGEN_MAX_LADO, int $calidad = FACTURA_PAGO_JPEG_CALIDAD, bool $conservar = false): bool
{
    if (!extension_loaded('gd')) {
        return false;
    }

    $imagen = $mime === 'image/png' ? @imagecreatefrompng($origen) : @imagecreatefromjpeg($origen);
    if ($imagen === false) {
        return false;
    }

    if ($mime === 'image/jpeg') {
        $imagen = factura_pago_orientar_jpeg($imagen, $origen);
    }

    $ancho = imagesx($imagen);
    $alto = imagesy($imagen);
    $ladoMayor = max($ancho, $alto);
    $nuevoAncho = $ancho;
    $nuevoAlto = $alto;

    if ($ladoMayor > $maxLado) {
        $escala = $maxLado / $ladoMayor;
        $nuevoAncho = max(1, (int) round($ancho * $escala));
        $nuevoAlto = max(1, (int) round($alto * $escala));
    }

    $lienzo = imagecreatetruecolor($nuevoAncho, $nuevoAlto);
    if ($lienzo === false) {
        imagedestroy($imagen);
        return false;
    }

    $blanco = imagecolorallocate($lienzo, 255, 255, 255);
    if ($blanco !== false) {
        imagefilledrectangle($lienzo, 0, 0, $nuevoAncho, $nuevoAlto, $blanco);
    }

    imagecopyresampled($lienzo, $imagen, 0, 0, 0, 0, $nuevoAncho, $nuevoAlto, $ancho, $alto);
    imagedestroy($imagen);

    $guardada = imagejpeg($lienzo, $destino, max(1, min(100, $calidad)));
    imagedestroy($lienzo);

    if (!$guardada || !is_file($destino)) {
        if (is_file($destino)) {
            unlink($destino);
        }
        return false;
    }

    if (!$conservar) {
        $tamanoOriginal = (int) filesize($origen);
        $tamanoNuevo = (int) filesize($destino);
        if ($ladoMayor <= $maxLado && $tamanoNuevo >= $tamanoOriginal) {
            unlink($destino);
            return false;
        }
    }

    return true;
}

function factura_pago_orientar_jpeg(GdImage $imagen, string $origen): GdImage
{
    if (!function_exists('exif_read_data')) {
        return $imagen;
    }

    $exif = @exif_read_data($origen);
    $orientacion = (int) ($exif['Orientation'] ?? 1);
    $rotada = match ($orientacion) {
        3 => imagerotate($imagen, 180, 0),
        6 => imagerotate($imagen, -90, 0),
        8 => imagerotate($imagen, 90, 0),
        default => $imagen,
    };

    if ($rotada instanceof GdImage && $rotada !== $imagen) {
        imagedestroy($imagen);
        return $rotada;
    }

    return $imagen;
}

function factura_pago_guardar_suelto(array $datos, array $archivo): int
{
    factura_pago_asegurar_tabla();
    $guardado = factura_pago_guardar_archivo($archivo, 'pago_0');

    $stmt = db()->prepare(
        'INSERT INTO factura_pagos
            (factura_id, fecha_pago, monto, medio_pago, nota, archivo, archivo_original)
         VALUES
            (NULL, :fecha_pago, :monto, :medio_pago, :nota, :archivo, :archivo_original)'
    );
    try {
        $stmt->execute([
            'fecha_pago' => $datos['fecha_pago'],
            'monto' => number_format((float) $datos['monto'], 2, '.', ''),
            'medio_pago' => $datos['medio_pago'],
            'nota' => $datos['nota'] !== '' ? $datos['nota'] : null,
            'archivo' => $guardado['archivo'],
            'archivo_original' => $guardado['archivo_original'],
        ]);
    } catch (Throwable $e) {
        $ruta = factura_pago_carpeta() . '/' . $guardado['archivo'];
        if (is_file($ruta)) {
            unlink($ruta);
        }
        throw $e;
    }

    return (int) db()->lastInsertId();
}

function factura_pago_relacionar(int $pagoId, int $facturaId): void
{
    factura_pago_asegurar_tabla();
    $stmt = db()->prepare(
        'UPDATE factura_pagos
         SET factura_id = :factura_id
         WHERE id = :id
           AND factura_id IS NULL'
    );
    $stmt->execute([
        'factura_id' => $facturaId,
        'id' => $pagoId,
    ]);

    if ($stmt->rowCount() !== 1) {
        throw new RuntimeException('No se pudo relacionar el pago con la factura.');
    }
}

function factura_pago_eliminar(int $id): void
{
    factura_pago_asegurar_tabla();
    $pago = factura_pago_por_id($id);
    if ($pago === null) {
        throw new RuntimeException('El pago no existe.');
    }

    $stmt = db()->prepare('DELETE FROM factura_pagos WHERE id = :id');
    $stmt->execute(['id' => $id]);

    if ($stmt->rowCount() !== 1) {
        throw new RuntimeException('No se pudo eliminar el pago.');
    }

    $ruta = factura_pago_ruta_archivo($pago);
    if ($ruta !== null && is_file($ruta)) {
        unlink($ruta);
    }
}

function factura_pago_ruta_archivo(array $pago): ?string
{
    $nombre = basename((string) ($pago['archivo'] ?? ''));
    if ($nombre === '' || !preg_match('/^(factura_\d+|pago_\d+|cobro_\d+|constancia_\d+)_\d+\.(jpg|png|pdf)$/', $nombre)) {
        return null;
    }

    $base = realpath(factura_pago_carpeta());
    $archivo = realpath(factura_pago_carpeta() . '/' . $nombre);
    if ($base === false || $archivo === false || !is_file($archivo)) {
        return null;
    }

    $baseNormal = str_replace('\\', '/', $base);
    $archivoNormal = str_replace('\\', '/', $archivo);
    if ($archivoNormal !== $baseNormal && !str_starts_with($archivoNormal, $baseNormal . '/')) {
        return null;
    }

    return $archivo;
}

function factura_pago_mime(string $archivo): string
{
    return match (strtolower((string) pathinfo($archivo, PATHINFO_EXTENSION))) {
        'png' => 'image/png',
        'pdf' => 'application/pdf',
        default => 'image/jpeg',
    };
}
