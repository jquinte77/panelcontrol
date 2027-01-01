<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/auth.php';
require_once dirname(__DIR__) . '/Modelos/EstadoCuentaModelo.php';

final class EstadoCuentaControlador
{
    public static function listado(): void
    {
        $usuario = requerir_login();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $tamanoSolicitud = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
            if ($tamanoSolicitud > 0 && $_POST === [] && $_FILES === []) {
                flash('danger', 'El hosting rechazó la subida porque el archivo supera el tamaño permitido.');
                redirect('estado_cuenta.php');
            }

            if (!csrf_verify((string) ($_POST['csrf_token'] ?? ''))) {
                flash('danger', 'La sesión del formulario expiró. Inténtalo de nuevo.');
                redirect('estado_cuenta.php');
            }

            try {
                $resultado = estado_cuenta_guardar_pdf(
                    $_FILES['archivo_pdf'] ?? null,
                    (string) ($_POST['clave_pdf'] ?? '')
                );
            } catch (Throwable $e) {
                error_log('Error al cargar estado de cuenta: ' . $e->getMessage());
                flash('danger', 'No se pudo cargar el PDF. Revisa el archivo y el permiso de escritura en uploads/estados_cuenta.');
                redirect('estado_cuenta.php');
            }

            if (!empty($resultado['ok'])) {
                flash('success', (string) $resultado['mensaje']);
                redirect('estado_cuenta_ver.php?id=' . (int) $resultado['id']);
            }

            flash('danger', (string) ($resultado['mensaje'] ?? 'No se pudo cargar el PDF.'));
            if (!empty($resultado['id'])) {
                redirect('estado_cuenta_ver.php?id=' . (int) $resultado['id']);
            }
            redirect('estado_cuenta.php');
        }

        try {
            $estados = estado_cuenta_listar();
        } catch (Throwable $e) {
            error_log('No se pudieron listar los estados de cuenta: ' . $e->getMessage());
            $estados = [];
            flash('danger', 'No se pudieron leer los estados de cuenta.');
        }

        vista_panel('estados_cuenta/listado', [
            'usuario' => $usuario,
            'estados' => $estados,
            'tituloPagina' => 'Estado de cuenta',
            'subtituloPagina' => 'Sube el PDF del banco y cada línea queda como un registro',
            'menuUrlActiva' => 'estado_cuenta.php',
        ]);
    }

    public static function ver(): void
    {
        $usuario = requerir_login();
        $id = (int) ($_GET['id'] ?? 0);
        $estado = $id > 0 ? estado_cuenta_por_id($id) : null;

        if ($estado === null) {
            flash('danger', 'El estado de cuenta no existe.');
            redirect('estado_cuenta.php');
        }

        vista_panel('estados_cuenta/ver', [
            'usuario' => $usuario,
            'estado' => $estado,
            'lineas' => estado_cuenta_lineas($id),
            'tituloPagina' => 'Líneas del estado de cuenta',
            'subtituloPagina' => (string) $estado['archivo_original'],
            'menuUrlActiva' => 'estado_cuenta.php',
        ]);
    }

    public static function eliminar(): void
    {
        requerir_login();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify((string) ($_POST['csrf_token'] ?? ''))) {
            flash('danger', 'La sesión del formulario expiró. Inténtalo de nuevo.');
            redirect('estado_cuenta.php');
        }

        $id = (int) ($_POST['id'] ?? 0);

        try {
            estado_cuenta_eliminar($id);
            flash('success', 'Estado de cuenta eliminado.');
        } catch (Throwable $e) {
            error_log('Error al eliminar estado de cuenta: ' . $e->getMessage());
            flash('danger', $e->getMessage() !== '' ? $e->getMessage() : 'No se pudo eliminar el estado de cuenta.');
        }

        redirect('estado_cuenta.php');
    }

    public static function archivo(): void
    {
        requerir_login();
        $id = (int) ($_GET['id'] ?? 0);
        $estado = $id > 0 ? estado_cuenta_por_id($id) : null;
        $ruta = $estado !== null ? estado_cuenta_ruta($estado) : null;

        if ($estado === null || $ruta === null) {
            http_response_code(404);
            echo 'PDF no encontrado.';
            exit;
        }

        $nombre = basename((string) $estado['archivo_original']);
        header('Content-Type: application/pdf');
        header('Content-Length: ' . (string) filesize($ruta));
        header('Content-Disposition: inline; filename="' . str_replace('"', '', $nombre) . '"');
        header('Cache-Control: private, no-store');
        readfile($ruta);
        exit;
    }
}
