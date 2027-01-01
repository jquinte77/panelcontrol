<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

function backup_tipos(): array
{
    return [
        'bd' => [
            'titulo' => 'Backup de base de datos',
            'descripcion' => 'Genera un ZIP con el archivo SQL de todas las tablas del panel para poder restaurarlo después.',
            'carpeta' => 'bd',
            'extension' => 'zip',
            'prefijo' => 'backup_bd_',
            'mime' => 'application/zip',
            'ruta_relativa' => 'backups/bd',
            'vacio' => 'Aún no hay backups de la base de datos.',
        ],
        'uploads' => [
            'titulo' => 'Backup de archivos',
            'descripcion' => 'Genera un ZIP con los archivos subidos en la carpeta uploads, incluidas facturas y comprobantes.',
            'carpeta' => 'uploads',
            'extension' => 'zip',
            'prefijo' => 'backup_uploads_',
            'mime' => 'application/zip',
            'ruta_relativa' => 'backups/uploads',
            'vacio' => 'Aún no hay backups de los archivos subidos.',
        ],
    ];
}

function backup_tipo(string $tipo): array
{
    $tipos = backup_tipos();
    if (!isset($tipos[$tipo])) {
        throw new InvalidArgumentException('Tipo de backup no válido.');
    }

    return $tipos[$tipo];
}

function backup_carpeta_raiz(): string
{
    $carpeta = raiz() . '/backups';

    if (!is_dir($carpeta) && !mkdir($carpeta, 0775, true) && !is_dir($carpeta)) {
        throw new RuntimeException('No se pudo crear la carpeta de backups.');
    }

    return $carpeta;
}

function backup_carpeta(string $tipo): string
{
    $info = backup_tipo($tipo);
    backup_carpeta_raiz();
    $carpeta = raiz() . '/backups/' . $info['carpeta'];

    if (!is_dir($carpeta) && !mkdir($carpeta, 0775, true) && !is_dir($carpeta)) {
        throw new RuntimeException('No se pudo crear la carpeta ' . $info['ruta_relativa'] . '.');
    }

    if (!is_writable($carpeta)) {
        throw new RuntimeException('La carpeta ' . $info['ruta_relativa'] . ' no tiene permiso de escritura.');
    }

    return $carpeta;
}

function backup_extensiones(string $tipo): array
{
    $info = backup_tipo($tipo);
    if ($tipo === 'bd') {
        return ['zip', 'sql'];
    }

    return [$info['extension']];
}

function backup_nombre_valido(string $tipo, string $nombre): bool
{
    $info = backup_tipo($tipo);
    $extensiones = implode('|', array_map(static fn(string $extension): string => preg_quote($extension, '/'), backup_extensiones($tipo)));
    $patron = '/^' . preg_quote($info['prefijo'], '/') . '\d{8}_\d{6}\.(?:' . $extensiones . ')$/';

    return preg_match($patron, $nombre) === 1;
}

function backup_ruta_archivo(string $tipo, string $nombre): ?string
{
    if (!backup_nombre_valido($tipo, $nombre)) {
        return null;
    }

    $carpeta = realpath(backup_carpeta($tipo));
    if ($carpeta === false) {
        return null;
    }

    $ruta = realpath($carpeta . DIRECTORY_SEPARATOR . $nombre);
    if ($ruta === false || !is_file($ruta)) {
        return null;
    }

    $carpetaNormal = str_replace('\\', '/', $carpeta);
    $rutaNormal = str_replace('\\', '/', $ruta);

    if ($rutaNormal !== $carpetaNormal && !str_starts_with($rutaNormal, $carpetaNormal . '/')) {
        return null;
    }

    return $ruta;
}

function backup_formato_tamano(int $bytes): string
{
    if ($bytes < 1024) {
        return $bytes . ' B';
    }

    if ($bytes < 1048576) {
        return number_format($bytes / 1024, 1, '.', '') . ' KB';
    }

    return number_format($bytes / 1048576, 2, '.', '') . ' MB';
}

function backup_listar(string $tipo): array
{
    $info = backup_tipo($tipo);
    $carpeta = backup_carpeta($tipo);
    $archivos = [];
    foreach (backup_extensiones($tipo) as $extension) {
        $archivos = array_merge($archivos, glob($carpeta . '/' . $info['prefijo'] . '*.' . $extension) ?: []);
    }
    $lista = [];

    foreach ($archivos as $ruta) {
        $nombre = basename($ruta);
        if (!backup_nombre_valido($tipo, $nombre) || !is_file($ruta)) {
            continue;
        }

        $lista[] = [
            'nombre' => $nombre,
            'ruta_relativa' => $info['ruta_relativa'] . '/' . $nombre,
            'tamano' => (int) filesize($ruta),
            'tamano_texto' => backup_formato_tamano((int) filesize($ruta)),
            'fecha' => date('Y-m-d H:i:s', (int) filemtime($ruta)),
        ];
    }

    usort($lista, static function (array $a, array $b): int {
        return [$b['fecha'], $b['nombre']] <=> [$a['fecha'], $a['nombre']];
    });

    return $lista;
}

function backup_crear(string $tipo): array
{
    if ($tipo === 'bd') {
        return backup_crear_bd();
    }

    if ($tipo === 'uploads') {
        return backup_crear_uploads();
    }

    throw new InvalidArgumentException('Tipo de backup no válido.');
}

function backup_crear_bd(): array
{
    set_time_limit(300);

    if (!class_exists('ZipArchive')) {
        throw new RuntimeException('El hosting no tiene la extensión ZIP de PHP.');
    }

    $info = backup_tipo('bd');
    $carpeta = backup_carpeta('bd');
    $sello = date('Ymd_His');
    $nombreSql = $info['prefijo'] . $sello . '.sql';
    $nombre = $info['prefijo'] . $sello . '.zip';
    $rutaSql = $carpeta . '/' . $nombreSql . '.tmp';
    $ruta = $carpeta . '/' . $nombre;
    $temporal = $ruta . '.tmp';

    $archivo = fopen($rutaSql, 'wb');
    if ($archivo === false) {
        throw new RuntimeException('No se pudo crear el archivo de backup de la base de datos.');
    }

    try {
        backup_escribir_sql($archivo);
    } catch (Throwable $e) {
        fclose($archivo);
        if (is_file($rutaSql)) {
            unlink($rutaSql);
        }
        throw $e;
    }

    fclose($archivo);

    $zip = new ZipArchive();
    if ($zip->open($temporal, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        if (is_file($rutaSql)) {
            unlink($rutaSql);
        }
        throw new RuntimeException('No se pudo crear el ZIP del backup de la base de datos.');
    }

    if (!$zip->addFile($rutaSql, $nombreSql) || !$zip->close()) {
        $zip->close();
        if (is_file($rutaSql)) {
            unlink($rutaSql);
        }
        if (is_file($temporal)) {
            unlink($temporal);
        }
        throw new RuntimeException('No se pudo comprimir el backup de la base de datos.');
    }

    if (is_file($rutaSql)) {
        unlink($rutaSql);
    }

    if (!rename($temporal, $ruta)) {
        if (is_file($temporal)) {
            unlink($temporal);
        }
        throw new RuntimeException('No se pudo guardar el backup de la base de datos.');
    }

    return [
        'nombre' => $nombre,
        'ruta_relativa' => $info['ruta_relativa'] . '/' . $nombre,
        'tamano_texto' => backup_formato_tamano((int) filesize($ruta)),
    ];
}

function backup_escribir_sql($archivo): void
{
    $config = require raiz() . '/config/database.php';
    $base = (string) ($config['name'] ?? '');

    fwrite($archivo, "-- Backup de base de datos\n");
    fwrite($archivo, '-- Base: ' . $base . "\n");
    fwrite($archivo, '-- Fecha: ' . date('Y-m-d H:i:s') . "\n\n");
    fwrite($archivo, "SET NAMES utf8mb4;\n");
    fwrite($archivo, "SET FOREIGN_KEY_CHECKS=0;\n");
    fwrite($archivo, "SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n");

    $tablas = db()->query('SHOW FULL TABLES')->fetchAll(PDO::FETCH_NUM);

    foreach ($tablas as $filaTabla) {
        $tabla = (string) ($filaTabla[0] ?? '');
        $tipoTabla = strtoupper((string) ($filaTabla[1] ?? 'BASE TABLE'));

        if ($tabla === '' || preg_match('/^[A-Za-z0-9_]+$/', $tabla) !== 1) {
            continue;
        }

        if ($tipoTabla !== 'BASE TABLE') {
            continue;
        }

        $crear = db()->query('SHOW CREATE TABLE `' . $tabla . '`')->fetch(PDO::FETCH_ASSOC);
        $sqlCrear = (string) ($crear['Create Table'] ?? '');
        if ($sqlCrear === '') {
            throw new RuntimeException('No se pudo leer la estructura de la tabla ' . $tabla . '.');
        }

        fwrite($archivo, '-- Tabla: ' . $tabla . "\n");
        fwrite($archivo, 'DROP TABLE IF EXISTS `' . $tabla . "`;\n");
        fwrite($archivo, $sqlCrear . ";\n\n");

        $columnas = db()->query('SHOW COLUMNS FROM `' . $tabla . '`')->fetchAll(PDO::FETCH_COLUMN);
        if ($columnas === []) {
            continue;
        }

        $nombres = [];
        foreach ($columnas as $columna) {
            $nombres[] = '`' . str_replace('`', '``', (string) $columna) . '`';
        }

        $stmt = db()->query('SELECT * FROM `' . $tabla . '`');
        $lote = [];

        while ($fila = $stmt->fetch(PDO::FETCH_NUM)) {
            $valores = [];
            foreach ($fila as $valor) {
                $valores[] = $valor === null ? 'NULL' : db()->quote((string) $valor);
            }
            $lote[] = '(' . implode(', ', $valores) . ')';

            if (count($lote) >= 50) {
                backup_escribir_insert($archivo, $tabla, $nombres, $lote);
                $lote = [];
            }
        }

        if ($lote !== []) {
            backup_escribir_insert($archivo, $tabla, $nombres, $lote);
        }

        fwrite($archivo, "\n");
    }

    fwrite($archivo, "SET FOREIGN_KEY_CHECKS=1;\n");
}

function backup_escribir_insert($archivo, string $tabla, array $nombres, array $lote): void
{
    fwrite(
        $archivo,
        'INSERT INTO `' . $tabla . '` (' . implode(', ', $nombres) . ") VALUES\n"
        . implode(",\n", $lote) . ";\n"
    );
}

function backup_crear_uploads(): array
{
    set_time_limit(300);

    if (!class_exists('ZipArchive')) {
        throw new RuntimeException('El hosting no tiene la extensión ZIP de PHP.');
    }

    $info = backup_tipo('uploads');
    $carpeta = backup_carpeta('uploads');
    $nombre = $info['prefijo'] . date('Ymd_His') . '.zip';
    $ruta = $carpeta . '/' . $nombre;
    $temporal = $ruta . '.tmp';
    $origen = raiz() . '/uploads';

    if (!is_dir($origen) && !mkdir($origen, 0775, true) && !is_dir($origen)) {
        throw new RuntimeException('No se encontró la carpeta uploads.');
    }

    $zip = new ZipArchive();
    if ($zip->open($temporal, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        throw new RuntimeException('No se pudo crear el ZIP de los archivos subidos.');
    }

    try {
        $zip->addEmptyDir('uploads');
        $iterador = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($origen, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterador as $item) {
            $relativo = 'uploads/' . str_replace('\\', '/', substr($item->getPathname(), strlen($origen) + 1));
            if ($item->isDir()) {
                $zip->addEmptyDir($relativo);
                continue;
            }

            if (!$zip->addFile($item->getPathname(), $relativo)) {
                throw new RuntimeException('No se pudo agregar el archivo ' . $relativo . ' al ZIP.');
            }
        }

        if (!$zip->close()) {
            throw new RuntimeException('No se pudo cerrar el ZIP de los archivos subidos.');
        }
    } catch (Throwable $e) {
        $zip->close();
        if (is_file($temporal)) {
            unlink($temporal);
        }
        throw $e;
    }

    if (!rename($temporal, $ruta)) {
        if (is_file($temporal)) {
            unlink($temporal);
        }
        throw new RuntimeException('No se pudo guardar el backup de los archivos.');
    }

    return [
        'nombre' => $nombre,
        'ruta_relativa' => $info['ruta_relativa'] . '/' . $nombre,
        'tamano_texto' => backup_formato_tamano((int) filesize($ruta)),
    ];
}

function backup_eliminar(string $tipo, string $nombre): void
{
    $ruta = backup_ruta_archivo($tipo, $nombre);
    if ($ruta === null) {
        throw new RuntimeException('El backup no existe o el nombre no es válido.');
    }

    if (!unlink($ruta)) {
        throw new RuntimeException('No se pudo eliminar el backup.');
    }
}

function backup_descargar(string $tipo, string $nombre): never
{
    $info = backup_tipo($tipo);
    $ruta = backup_ruta_archivo($tipo, $nombre);

    if ($ruta === null) {
        http_response_code(404);
        echo 'Backup no encontrado.';
        exit;
    }

    $nombreDescarga = str_replace(['"', "\r", "\n"], '', $nombre);
    $mime = str_ends_with(strtolower($nombre), '.sql') ? 'application/sql' : $info['mime'];
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . (string) filesize($ruta));
    header('Content-Disposition: attachment; filename="' . $nombreDescarga . '"');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store');
    readfile($ruta);
    exit;
}
