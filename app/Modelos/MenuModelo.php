<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

function menu_asegurar_alta_cliente(): void
{
    $stmt = db()->prepare(
        'INSERT INTO opcionesmenu
            (padre_id, tipo, codigo, titulo, descripcion, url, icono, orden, nivel, activo, visible)
         SELECT id, \'opcion\', \'clientes_alta\', \'Alta de clientes\', \'Enlace para que el cliente se registre\', \'cliente_alta.php\', \'bi-link-45deg\', 3, 1, 1, 1
         FROM opcionesmenu
         WHERE codigo = \'cat_clientes\'
           AND NOT EXISTS (SELECT 1 FROM opcionesmenu WHERE codigo = \'clientes_alta\')'
    );
    $stmt->execute();
}

function menu_asegurar_contacto_cliente(): void
{
    $stmt = db()->prepare(
        'INSERT INTO opcionesmenu
            (padre_id, tipo, codigo, titulo, descripcion, url, icono, orden, nivel, activo, visible)
         SELECT id, \'opcion\', \'clientes_contacto\', \'Actualizar contacto\', \'Enlace para que el cliente actualice teléfono y correo\', \'cliente_contacto.php\', \'bi-telephone\', 4, 1, 1, 1
         FROM opcionesmenu
         WHERE codigo = \'cat_clientes\'
           AND NOT EXISTS (SELECT 1 FROM opcionesmenu WHERE codigo = \'clientes_contacto\')'
    );
    $stmt->execute();
}

function menu_asegurar_constancia_pago(): void
{
    $stmt = db()->prepare(
        'INSERT INTO opcionesmenu
            (padre_id, tipo, codigo, titulo, descripcion, url, icono, orden, nivel, activo, visible)
         SELECT id, \'opcion\', \'pagos_constancia\', \'Constancia de pago\', \'Enlace para que el cliente envíe su constancia de pago\', \'cliente_constancia.php\', \'bi-receipt\', 4, 1, 1, 1
         FROM opcionesmenu
         WHERE codigo = \'cat_pagos\'
           AND NOT EXISTS (SELECT 1 FROM opcionesmenu WHERE codigo = \'pagos_constancia\')'
    );
    $stmt->execute();
}

function menu_asegurar_pagos_factura(): void
{
    $stmt = db()->prepare(
        'INSERT INTO opcionesmenu
            (padre_id, tipo, codigo, titulo, descripcion, url, icono, orden, nivel, activo, visible)
         SELECT padre_id, \'opcion\', \'facturas_pagos\', \'Pagos de facturas\', \'Registrar el pago y relacionar la factura después\', \'factura_pagos.php\', \'bi-cash-coin\', 4, 1, 1, 1
         FROM opcionesmenu
         WHERE codigo = \'facturas_zip\'
           AND NOT EXISTS (SELECT 1 FROM opcionesmenu WHERE codigo = \'facturas_pagos\')'
    );
    $stmt->execute();
}

function menu_asegurar_estado_cuenta(): void
{
    $categoria = db()->prepare(
        'INSERT INTO opcionesmenu
            (padre_id, tipo, codigo, titulo, descripcion, url, icono, orden, nivel, activo, visible)
         SELECT NULL, \'categoria\', \'cat_banco\', \'Banco\', \'Estados de cuenta del banco\', NULL, \'bi-bank\', 4, 0, 1, 1
         WHERE NOT EXISTS (SELECT 1 FROM opcionesmenu WHERE codigo = \'cat_banco\')'
    );
    $categoria->execute();

    db()->exec("UPDATE opcionesmenu SET orden = 5 WHERE codigo = 'cat_mantenimiento' AND orden < 5");

    $opcion = db()->prepare(
        'INSERT INTO opcionesmenu
            (padre_id, tipo, codigo, titulo, descripcion, url, icono, orden, nivel, activo, visible)
         SELECT id, \'opcion\', \'banco_estado_cuenta\', \'Estado de cuenta\', \'Subir el PDF del banco y convertirlo en registros\', \'estado_cuenta.php\', \'bi-file-earmark-pdf\', 1, 1, 1, 1
         FROM opcionesmenu
         WHERE codigo = \'cat_banco\'
           AND NOT EXISTS (SELECT 1 FROM opcionesmenu WHERE codigo = \'banco_estado_cuenta\')'
    );
    $opcion->execute();

    $resumen = db()->prepare(
        'INSERT INTO opcionesmenu
            (padre_id, tipo, codigo, titulo, descripcion, url, icono, orden, nivel, activo, visible)
         SELECT id, \'opcion\', \'banco_resumen\', \'Resumen\', \'Subir el resumen de operaciones del banco y guardarlo en tablas propias\', \'resumen_banco.php\', \'bi-journal-text\', 2, 1, 1, 1
         FROM opcionesmenu
         WHERE codigo = \'cat_banco\'
           AND NOT EXISTS (SELECT 1 FROM opcionesmenu WHERE codigo = \'banco_resumen\')'
    );
    $resumen->execute();
}

function menu_asegurar_mantenimiento(): void
{
    $categoria = db()->prepare(
        'INSERT INTO opcionesmenu
            (padre_id, tipo, codigo, titulo, descripcion, url, icono, orden, nivel, activo, visible)
         SELECT NULL, \'categoria\', \'cat_mantenimiento\', \'Mantenimiento\', \'Copias de seguridad del sistema\', NULL, \'bi-tools\', 4, 0, 1, 1
         WHERE NOT EXISTS (SELECT 1 FROM opcionesmenu WHERE codigo = \'cat_mantenimiento\')'
    );
    $categoria->execute();

    $backupBd = db()->prepare(
        'INSERT INTO opcionesmenu
            (padre_id, tipo, codigo, titulo, descripcion, url, icono, orden, nivel, activo, visible)
         SELECT id, \'opcion\', \'mantenimiento_backup_bd\', \'Backup de base de datos\', \'Generar y descargar una copia de la base de datos\', \'backup_bd.php\', \'bi-database-down\', 1, 1, 1, 1
         FROM opcionesmenu
         WHERE codigo = \'cat_mantenimiento\'
           AND NOT EXISTS (SELECT 1 FROM opcionesmenu WHERE codigo = \'mantenimiento_backup_bd\')'
    );
    $backupBd->execute();

    $backupUploads = db()->prepare(
        'INSERT INTO opcionesmenu
            (padre_id, tipo, codigo, titulo, descripcion, url, icono, orden, nivel, activo, visible)
         SELECT id, \'opcion\', \'mantenimiento_backup_uploads\', \'Backup de archivos\', \'Generar y descargar una copia de la carpeta uploads\', \'backup_uploads.php\', \'bi-folder-symlink\', 2, 1, 1, 1
         FROM opcionesmenu
         WHERE codigo = \'cat_mantenimiento\'
           AND NOT EXISTS (SELECT 1 FROM opcionesmenu WHERE codigo = \'mantenimiento_backup_uploads\')'
    );
    $backupUploads->execute();
}

function menu_sidebar(): array
{
    menu_asegurar_alta_cliente();
    menu_asegurar_contacto_cliente();
    menu_asegurar_pagos_factura();
    menu_asegurar_constancia_pago();
    menu_asegurar_estado_cuenta();
    menu_asegurar_mantenimiento();

    $stmt = db()->query(
        'SELECT id, padre_id, tipo, codigo, titulo, descripcion, url, icono, orden, nivel,
                abre_nueva_pestana, css_clase
         FROM opcionesmenu
         WHERE activo = 1 AND visible = 1
         ORDER BY orden ASC, id ASC'
    );

    $categorias = [];
    $opcionesPorPadre = [];

    foreach ($stmt->fetchAll() as $fila) {
        if ($fila['tipo'] === 'categoria') {
            $fila['opciones'] = [];
            $categorias[(int) $fila['id']] = $fila;
            continue;
        }

        $padreId = (int) $fila['padre_id'];
        $opcionesPorPadre[$padreId][] = $fila;
    }

    uasort($categorias, static function (array $a, array $b): int {
        return [$a['orden'], $a['id']] <=> [$b['orden'], $b['id']];
    });

    foreach ($categorias as $id => $categoria) {
        $opciones = $opcionesPorPadre[$id] ?? [];
        usort($opciones, static function (array $a, array $b): int {
            return [$a['orden'], $a['id']] <=> [$b['orden'], $b['id']];
        });
        $categorias[$id]['opciones'] = $opciones;
    }

    return array_values($categorias);
}

function menu_url_actual(): string
{
    if (!empty($GLOBALS['rutaActual'])) {
        return (string) $GLOBALS['rutaActual'];
    }

    return basename((string) ($_SERVER['PHP_SELF'] ?? ''));
}

function menu_opcion_activa(array $opcion, string $urlActual): bool
{
    return isset($opcion['url']) && basename((string) $opcion['url']) === $urlActual;
}

function menu_icono(?string $icono): string
{
    $icono = trim((string) $icono);

    if ($icono === '') {
        return 'bi bi-circle';
    }

    if (str_starts_with($icono, 'bi ')) {
        return $icono;
    }

    if (str_starts_with($icono, 'bi-')) {
        return 'bi ' . $icono;
    }

    $mapa = [
        'home' => 'bi bi-house',
        'dashboard' => 'bi bi-speedometer2',
        'users' => 'bi bi-people',
        'list' => 'bi bi-list-ul',
        'card' => 'bi bi-credit-card',
        'repeat' => 'bi bi-arrow-repeat',
    ];

    return $mapa[$icono] ?? 'bi bi-circle';
}
