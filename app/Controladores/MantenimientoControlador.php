<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/auth.php';
require_once dirname(__DIR__) . '/Servicios/BackupServicio.php';

final class MantenimientoControlador
{
    public static function backupBd(): void
    {
        self::mostrar('bd', 'backup_bd.php');
    }

    public static function backupUploads(): void
    {
        self::mostrar('uploads', 'backup_uploads.php');
    }

    public static function descargar(): void
    {
        requerir_login();

        $tipo = (string) ($_GET['tipo'] ?? '');
        $nombre = basename((string) ($_GET['archivo'] ?? ''));

        try {
            backup_tipo($tipo);
        } catch (Throwable $e) {
            http_response_code(404);
            echo 'Backup no encontrado.';
            exit;
        }

        backup_descargar($tipo, $nombre);
    }

    private static function mostrar(string $tipo, string $ruta): void
    {
        $usuario = requerir_login();
        $info = backup_tipo($tipo);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_verify((string) ($_POST['csrf_token'] ?? ''))) {
                flash('danger', 'La sesión del formulario expiró. Inténtalo de nuevo.');
                redirect($ruta);
            }

            $accion = (string) ($_POST['accion'] ?? '');

            try {
                if ($accion === 'crear') {
                    $creado = backup_crear($tipo);
                    flash(
                        'success',
                        'Backup creado en ' . $creado['ruta_relativa'] . ' (' . $creado['tamano_texto'] . '). Ya puedes descargarlo.'
                    );
                } elseif ($accion === 'eliminar') {
                    $nombre = basename((string) ($_POST['archivo'] ?? ''));
                    backup_eliminar($tipo, $nombre);
                    flash('success', 'Backup eliminado.');
                } else {
                    flash('danger', 'Acción no válida.');
                }
            } catch (Throwable $e) {
                error_log('Error de backup (' . $tipo . '): ' . $e->getMessage());
                flash('danger', $e->getMessage() !== '' ? $e->getMessage() : 'No se pudo completar el backup.');
            }

            redirect($ruta);
        }

        try {
            $backups = backup_listar($tipo);
        } catch (Throwable $e) {
            error_log('No se pudieron listar los backups (' . $tipo . '): ' . $e->getMessage());
            $backups = [];
            flash('danger', $e->getMessage() !== '' ? $e->getMessage() : 'No se pudieron leer los backups guardados.');
        }

        vista_panel('mantenimiento/backup', [
            'usuario' => $usuario,
            'tipoBackup' => $tipo,
            'infoBackup' => $info,
            'backups' => $backups,
            'rutaFormulario' => $ruta,
            'tituloPagina' => $info['titulo'],
            'subtituloPagina' => $info['descripcion'],
            'menuUrlActiva' => $ruta,
        ]);
    }
}
