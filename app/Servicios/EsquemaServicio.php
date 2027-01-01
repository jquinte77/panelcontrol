<?php

declare(strict_types=1);

function esquema_tabla_existe(string $tabla): bool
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

function esquema_columna_existe(string $tabla, string $columna): bool
{
    $stmt = db()->prepare(
        'SELECT COUNT(*)
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = :tabla
           AND COLUMN_NAME = :columna'
    );
    $stmt->execute([
        'tabla' => $tabla,
        'columna' => $columna,
    ]);

    return (int) $stmt->fetchColumn() > 0;
}

function esquema_fk_existe(string $tabla, string $fk): bool
{
    $stmt = db()->prepare(
        'SELECT COUNT(*)
         FROM information_schema.TABLE_CONSTRAINTS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = :tabla
           AND CONSTRAINT_NAME = :fk
           AND CONSTRAINT_TYPE = \'FOREIGN KEY\''
    );
    $stmt->execute([
        'tabla' => $tabla,
        'fk' => $fk,
    ]);

    return (int) $stmt->fetchColumn() > 0;
}

function esquema_indice_existe(string $tabla, string $indice): bool
{
    $stmt = db()->prepare(
        'SELECT COUNT(*)
         FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = :tabla
           AND INDEX_NAME = :indice'
    );
    $stmt->execute([
        'tabla' => $tabla,
        'indice' => $indice,
    ]);

    return (int) $stmt->fetchColumn() > 0;
}

function esquema_normalizar(): void
{
    static $listo = false;
    if ($listo) {
        return;
    }
    $listo = true;

    try {
        esquema_normalizar_constancias();
        esquema_normalizar_cobros();
        esquema_vincular_facturas_clientes();
    } catch (Throwable $e) {
        $listo = false;
        error_log('No se pudo normalizar el esquema: ' . $e->getMessage());
        throw $e;
    }
}

function esquema_normalizar_constancias(): void
{
    if (!esquema_tabla_existe('cobro_constancias') || !esquema_columna_existe('cobro_constancias', 'cliente_id')) {
        return;
    }

    if (esquema_fk_existe('cobro_constancias', 'fk_cobro_constancias_cliente')) {
        db()->exec('ALTER TABLE cobro_constancias DROP FOREIGN KEY fk_cobro_constancias_cliente');
    }

    if (esquema_indice_existe('cobro_constancias', 'idx_cobro_constancias_cliente')) {
        db()->exec('ALTER TABLE cobro_constancias DROP INDEX idx_cobro_constancias_cliente');
    }

    db()->exec('ALTER TABLE cobro_constancias DROP COLUMN cliente_id');
}

function esquema_normalizar_cobros(): void
{
    if (!esquema_tabla_existe('cobros')) {
        return;
    }

    $columnas = [
        'monto_pagado',
        'periodo_etiqueta',
        'destinatario_aviso',
        'asunto_aviso',
    ];

    foreach ($columnas as $columna) {
        if (esquema_columna_existe('cobros', $columna)) {
            db()->exec('ALTER TABLE cobros DROP COLUMN `' . $columna . '`');
        }
    }
}

function esquema_vincular_facturas_clientes(): void
{
    if (!esquema_tabla_existe('facturas') || !esquema_tabla_existe('clientes')) {
        return;
    }

    db()->exec(
        'UPDATE facturas f
         INNER JOIN clientes c ON c.ruc = f.cliente_documento
         SET f.cliente_id = c.id
         WHERE f.cliente_id IS NULL'
    );
}
