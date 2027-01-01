<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/auth.php';
require_once dirname(__DIR__) . '/Modelos/ResumenBancoModelo.php';
require_once dirname(__DIR__) . '/Modelos/EstadoCuentaModelo.php';

final class ResumenBancoControlador
{
    public static function listado(): void
    {
        $usuario = requerir_login();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            estado_cuenta_pdf_preparar_lectura();
            $tamanoSolicitud = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
            if ($tamanoSolicitud > 0 && $_POST === [] && $_FILES === []) {
                flash('danger', 'El hosting rechazó la subida porque el archivo supera el tamaño permitido.');
                redirect('resumen_banco.php');
            }

            if (!csrf_verify((string) ($_POST['csrf_token'] ?? ''))) {
                flash('danger', 'La sesión del formulario expiró. Inténtalo de nuevo.');
                redirect('resumen_banco.php');
            }

            try {
                $resultado = resumen_banco_guardar_pdf(
                    $_FILES['archivo_pdf'] ?? null,
                    (string) ($_POST['clave_pdf'] ?? '')
                );
            } catch (Throwable $e) {
                error_log('Error al cargar resumen del banco: ' . $e->getMessage());
                flash('danger', 'No se pudo cargar el PDF. Revisa el archivo y el permiso de escritura en uploads/resumen_banco.');
                redirect('resumen_banco.php');
            }

            if (!empty($resultado['ok'])) {
                flash('success', (string) $resultado['mensaje']);
                redirect('resumen_banco_ver.php?id=' . (int) $resultado['id']);
            }

            flash('danger', (string) ($resultado['mensaje'] ?? 'No se pudo cargar el PDF.'));
            if (!empty($resultado['id'])) {
                redirect('resumen_banco_ver.php?id=' . (int) $resultado['id']);
            }
            redirect('resumen_banco.php');
        }

        try {
            $resumenes = resumen_banco_listar();
        } catch (Throwable $e) {
            error_log('No se pudieron listar los resúmenes del banco: ' . $e->getMessage());
            $resumenes = [];
            flash('danger', 'No se pudieron leer los resúmenes del banco.');
        }

        vista_panel('resumen_banco/listado', [
            'usuario' => $usuario,
            'resumenes' => $resumenes,
            'tituloPagina' => 'Resumen',
            'subtituloPagina' => 'Sube el resumen de operaciones y cada movimiento queda en su tabla',
            'menuUrlActiva' => 'resumen_banco.php',
        ]);
    }

    public static function ver(): void
    {
        $usuario = requerir_login();
        $id = (int) ($_GET['id'] ?? 0);
        $resumen = $id > 0 ? resumen_banco_por_id($id) : null;

        if ($resumen === null) {
            flash('danger', 'El resumen no existe.');
            redirect('resumen_banco.php');
        }

        vista_panel('resumen_banco/ver', [
            'usuario' => $usuario,
            'resumen' => $resumen,
            'operaciones' => resumen_banco_operaciones($id),
            'tituloPagina' => 'Operaciones del resumen',
            'subtituloPagina' => (string) $resumen['archivo_original'],
            'menuUrlActiva' => 'resumen_banco.php',
        ]);
    }

    public static function eliminar(): void
    {
        requerir_login();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify((string) ($_POST['csrf_token'] ?? ''))) {
            flash('danger', 'La sesión del formulario expiró. Inténtalo de nuevo.');
            redirect('resumen_banco.php');
        }

        $id = (int) ($_POST['id'] ?? 0);

        try {
            resumen_banco_eliminar($id);
            flash('success', 'Resumen eliminado.');
        } catch (Throwable $e) {
            error_log('Error al eliminar resumen del banco: ' . $e->getMessage());
            flash('danger', $e->getMessage() !== '' ? $e->getMessage() : 'No se pudo eliminar el resumen.');
        }

        redirect('resumen_banco.php');
    }

    public static function archivo(): void
    {
        requerir_login();
        $id = (int) ($_GET['id'] ?? 0);
        $resumen = $id > 0 ? resumen_banco_por_id($id) : null;
        $ruta = $resumen !== null ? resumen_banco_ruta($resumen) : null;

        if ($resumen === null || $ruta === null) {
            http_response_code(404);
            echo 'PDF no encontrado.';
            exit;
        }

        $nombre = basename((string) $resumen['archivo_original']);
        header('Content-Type: application/pdf');
        header('Content-Length: ' . (string) filesize($ruta));
        header('Content-Disposition: inline; filename="' . str_replace('"', '', $nombre) . '"');
        header('Cache-Control: private, no-store');
        readfile($ruta);
        exit;
    }
}
