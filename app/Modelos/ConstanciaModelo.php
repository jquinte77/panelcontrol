<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';
require_once __DIR__ . '/ClienteModelo.php';
require_once __DIR__ . '/CobroModelo.php';
require_once __DIR__ . '/FacturaPagoModelo.php';

function constancia_asegurar_tabla(): void
{
    db()->exec(
        'CREATE TABLE IF NOT EXISTS cobro_constancias (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            cobro_id INT UNSIGNED NOT NULL,
            cliente_id INT UNSIGNED NOT NULL,
            fecha_pago DATE NOT NULL,
            monto DECIMAL(12,2) NOT NULL,
            medio_pago VARCHAR(40) NOT NULL,
            nota VARCHAR(255) NULL,
            archivo VARCHAR(255) NOT NULL,
            archivo_original VARCHAR(255) NOT NULL,
            estado VARCHAR(20) NOT NULL DEFAULT \'pendiente\',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_cobro_constancias_cobro (cobro_id),
            KEY idx_cobro_constancias_cliente (cliente_id),
            KEY idx_cobro_constancias_estado (estado),
            CONSTRAINT fk_cobro_constancias_cobro
                FOREIGN KEY (cobro_id) REFERENCES cobros (id)
                ON UPDATE CASCADE
                ON DELETE CASCADE,
            CONSTRAINT fk_cobro_constancias_cliente
                FOREIGN KEY (cliente_id) REFERENCES clientes (id)
                ON UPDATE CASCADE
                ON DELETE CASCADE,
            CONSTRAINT chk_cobro_constancias_monto CHECK (monto > 0)
        ) ENGINE=InnoDB
          DEFAULT CHARSET=utf8mb4
          COLLATE=utf8mb4_unicode_ci'
    );
}

function constancia_estados(): array
{
    return [
        'pendiente' => 'Pendiente',
        'validada' => 'Validada',
        'rechazada' => 'Rechazada',
        'revisada' => 'Validada',
    ];
}

function constancia_etiqueta_estado(string $valor): string
{
    return constancia_estados()[$valor] ?? $valor;
}

function constancia_cobros_abiertos(int $clienteId): array
{
    $stmt = db()->prepare(
        'SELECT id, concepto, periodo_etiqueta, monto, moneda, monto_pagado, fecha_vencimiento, estado
         FROM cobros
         WHERE cliente_id = :cliente_id
           AND estado <> \'pagado\'
           AND monto > monto_pagado
         ORDER BY fecha_vencimiento ASC, id ASC'
    );
    $stmt->execute(['cliente_id' => $clienteId]);

    return $stmt->fetchAll();
}

function constancia_desde_post(): array
{
    $monto = str_replace(' ', '', trim((string) ($_POST['monto'] ?? '')));
    if (str_contains($monto, ',') && !str_contains($monto, '.')) {
        $monto = str_replace(',', '.', $monto);
    }

    return [
        'cobro_id' => (string) ((int) ($_POST['cobro_id'] ?? 0)),
        'fecha_pago' => fecha_a_iso(trim((string) ($_POST['fecha_pago'] ?? ''))),
        'monto' => $monto,
        'medio_pago' => trim((string) ($_POST['medio_pago'] ?? '')),
        'nota' => trim((string) ($_POST['nota'] ?? '')),
    ];
}

function constancia_validar(array $datos, array $cliente, ?array $archivo): array
{
    $errores = [];
    $cobroId = (int) $datos['cobro_id'];
    $cobro = $cobroId > 0 ? cobro_por_id($cobroId) : null;

    if ($cobro === null || (int) $cobro['cliente_id'] !== (int) $cliente['id']) {
        $errores['cobro_id'] = 'Selecciona el cobro de esta constancia.';
        $cobro = null;
    } elseif ($cobro['estado'] === 'pagado' || cobro_saldo($cobro) <= 0) {
        $errores['cobro_id'] = 'Ese cobro ya está pagado.';
    }

    $fecha = DateTimeImmutable::createFromFormat('Y-m-d', $datos['fecha_pago']);
    if ($fecha === false || $fecha->format('Y-m-d') !== $datos['fecha_pago']) {
        $errores['fecha_pago'] = 'Ingresa una fecha de pago válida.';
    } elseif ($datos['fecha_pago'] > date('Y-m-d')) {
        $errores['fecha_pago'] = 'La fecha de pago no puede ser posterior a hoy.';
    }

    $saldo = $cobro !== null ? cobro_saldo($cobro) : 0.0;
    if ($datos['monto'] === '' || !is_numeric($datos['monto']) || (float) $datos['monto'] <= 0) {
        $errores['monto'] = 'El monto pagado debe ser mayor que cero.';
    } elseif ($cobro !== null && (float) $datos['monto'] - $saldo > 0.009) {
        $errores['monto'] = 'El monto no puede superar el saldo de ' . plan_formato_monto((string) $saldo, (string) $cobro['moneda']) . '.';
    }

    if (!isset(cobro_medios_pago()[$datos['medio_pago']])) {
        $errores['medio_pago'] = 'Selecciona el medio de pago.';
    }

    if (mb_strlen($datos['nota']) > 255) {
        $errores['nota'] = 'La nota no puede superar 255 caracteres.';
    }

    $errorArchivo = (int) ($archivo['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($errorArchivo === UPLOAD_ERR_NO_FILE) {
        $errores['comprobante'] = 'Adjunta la constancia en JPG, PNG o PDF.';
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

function constancia_guardar(array $cliente, array $datos, array $archivo): void
{
    constancia_asegurar_tabla();
    $cobroId = (int) $datos['cobro_id'];
    $guardado = factura_pago_guardar_comprobante($archivo, 'constancia_' . $cobroId, FACTURA_PAGO_IMAGEN_MAX_LADO, FACTURA_PAGO_JPEG_CALIDAD, true);

    try {
        $stmt = db()->prepare(
            'INSERT INTO cobro_constancias
                (cobro_id, cliente_id, fecha_pago, monto, medio_pago, nota, archivo, archivo_original, estado)
             VALUES
                (:cobro_id, :cliente_id, :fecha_pago, :monto, :medio_pago, :nota, :archivo, :archivo_original, \'pendiente\')'
        );
        $stmt->execute([
            'cobro_id' => $cobroId,
            'cliente_id' => (int) $cliente['id'],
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
}

function constancia_por_id(int $id): ?array
{
    constancia_asegurar_tabla();
    $stmt = db()->prepare(
        'SELECT id, cobro_id, cliente_id, fecha_pago, monto, medio_pago, nota,
                archivo, archivo_original, estado
         FROM cobro_constancias
         WHERE id = :id
         LIMIT 1'
    );
    $stmt->execute(['id' => $id]);
    $fila = $stmt->fetch();

    return $fila ?: null;
}

function constancia_listar(string $estado = ''): array
{
    constancia_asegurar_tabla();
    $sql = 'SELECT cc.id, cc.cobro_id, cc.cliente_id, cc.fecha_pago, cc.monto, cc.medio_pago, cc.nota,
                   cc.archivo, cc.archivo_original, cc.estado, cc.created_at,
                   c.ruc, c.razon_social, co.concepto, co.periodo_etiqueta, co.moneda
            FROM cobro_constancias cc
            INNER JOIN clientes c ON c.id = cc.cliente_id
            INNER JOIN cobros co ON co.id = cc.cobro_id';
    $params = [];

    if ($estado !== '' && isset(constancia_estados()[$estado])) {
        $sql .= ' WHERE cc.estado = :estado';
        $params['estado'] = $estado;
    }

    $sql .= ' ORDER BY cc.estado = \'pendiente\' DESC, cc.id DESC';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

function constancia_listar_por_cobro(int $cobroId): array
{
    constancia_asegurar_tabla();
    $stmt = db()->prepare(
        'SELECT id, fecha_pago, monto, medio_pago, nota, archivo, archivo_original, estado, created_at
         FROM cobro_constancias
         WHERE cobro_id = :cobro_id
         ORDER BY id DESC'
    );
    $stmt->execute(['cobro_id' => $cobroId]);

    return $stmt->fetchAll();
}

function constancia_marcar_estado(int $id, string $estado): void
{
    constancia_asegurar_tabla();
    $stmt = db()->prepare(
        'UPDATE cobro_constancias
         SET estado = :estado
         WHERE id = :id
           AND estado = \'pendiente\''
    );
    $stmt->execute([
        'estado' => $estado,
        'id' => $id,
    ]);
}

function constancia_rechazar(int $id): void
{
    constancia_marcar_estado($id, 'rechazada');
}

function constancia_validar_pago(int $id): void
{
    $constancia = constancia_por_id($id);
    if ($constancia === null || $constancia['estado'] !== 'pendiente') {
        throw new RuntimeException('La constancia no está pendiente de validación.');
    }

    $cobro = cobro_por_id((int) $constancia['cobro_id']);
    if ($cobro === null) {
        throw new RuntimeException('El cobro de la constancia no existe.');
    }

    $saldo = cobro_saldo($cobro);
    if ($cobro['estado'] === 'pagado' || $saldo <= 0) {
        throw new RuntimeException('Este cobro ya está pagado.');
    }

    $monto = round((float) $constancia['monto'], 2);
    if ($monto - $saldo > 0.009) {
        throw new RuntimeException('El monto de la constancia supera el saldo del cobro.');
    }

    $origen = factura_pago_ruta_archivo($constancia);
    if ($origen === null) {
        throw new RuntimeException('No se encontró el archivo de la constancia.');
    }

    cobro_pago_asegurar_comprobante();
    $extension = strtolower((string) pathinfo($origen, PATHINFO_EXTENSION));
    $nombre = 'cobro_' . (int) $cobro['id'] . '_' . date('YmdHis') . '.' . $extension;
    $destino = factura_pago_carpeta() . '/' . $nombre;
    if (!copy($origen, $destino)) {
        throw new RuntimeException('No se pudo copiar la constancia al pago.');
    }

    $pdo = db();
    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare(
            'INSERT INTO cobro_pagos
                (cobro_id, factura_id, fecha_pago, monto, medio_pago, nota, archivo, archivo_original)
             VALUES
                (:cobro_id, NULL, :fecha_pago, :monto, :medio_pago, :nota, :archivo, :archivo_original)'
        );
        $stmt->execute([
            'cobro_id' => (int) $cobro['id'],
            'fecha_pago' => $constancia['fecha_pago'],
            'monto' => number_format($monto, 2, '.', ''),
            'medio_pago' => $constancia['medio_pago'],
            'nota' => $constancia['nota'] !== null && $constancia['nota'] !== '' ? $constancia['nota'] : 'Constancia validada',
            'archivo' => $nombre,
            'archivo_original' => $constancia['archivo_original'],
        ]);

        $marcar = $pdo->prepare(
            'UPDATE cobro_constancias
             SET estado = \'validada\'
             WHERE id = :id
               AND estado = \'pendiente\''
        );
        $marcar->execute(['id' => $id]);
        if ($marcar->rowCount() !== 1) {
            throw new RuntimeException('La constancia ya no está pendiente.');
        }

        cobro_recalcular_pago((int) $cobro['id']);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        if (is_file($destino)) {
            unlink($destino);
        }
        throw $e;
    }
}
