<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/auth.php';
require_once dirname(__DIR__) . '/Modelos/ResumenBancoModelo.php';
require_once dirname(__DIR__) . '/Modelos/EstadoCuentaModelo.php';

function resumen_banco_filtros_ver(): array
{
    $fuente = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
    $causal = strtoupper(trim((string) ($fuente['causal'] ?? '')));
    $relacion = trim((string) ($fuente['relacion'] ?? ''));

    return [
        'anio' => (int) ($fuente['anio'] ?? 0),
        'mes' => (int) ($fuente['mes'] ?? 0),
        'causal' => in_array($causal, ['ABONO', 'CARGO'], true) ? $causal : '',
        'relacion' => in_array($relacion, ['si', 'no', 'factura', 'cobro'], true) ? $relacion : '',
        'q' => trim((string) ($fuente['q'] ?? '')),
    ];
}

function resumen_banco_url_ver(int $id): string
{
    $filtros = resumen_banco_filtros_ver();
    $query = ['id' => $id];
    foreach ($filtros as $campo => $valor) {
        if ($valor !== '' && $valor !== 0) {
            $query[$campo] = $valor;
        }
    }

    return 'resumen_banco_ver.php?' . http_build_query($query);
}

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

        try {
            resumen_banco_reparar_importes($id);
        } catch (Throwable $e) {
            error_log('No se pudieron corregir los importes del resumen: ' . $e->getMessage());
        }

        try {
            resumen_banco_relacionar_automatico($id);
        } catch (Throwable $e) {
            error_log('No se pudieron relacionar las operaciones del resumen: ' . $e->getMessage());
        }

        $filtros = resumen_banco_filtros_ver();
        $documentos = ['facturas' => [], 'cobros' => []];
        try {
            $documentos = resumen_banco_documentos_relacion();
        } catch (Throwable $e) {
            error_log('No se pudieron leer facturas y cobros para el resumen: ' . $e->getMessage());
        }

        vista_panel('resumen_banco/ver', [
            'usuario' => $usuario,
            'resumen' => $resumen,
            'operaciones' => resumen_banco_operaciones($id, $filtros),
            'totalOperaciones' => (int) $resumen['total_operaciones'],
            'filtros' => $filtros,
            'anios' => resumen_banco_anios_operaciones($id),
            'meses' => resumen_banco_meses(),
            'facturas' => $documentos['facturas'],
            'cobros' => $documentos['cobros'],
            'tituloPagina' => 'Operaciones del resumen',
            'subtituloPagina' => (string) $resumen['archivo_original'],
            'menuUrlActiva' => 'resumen_banco.php',
        ]);
    }

    public static function relacionar(): void
    {
        requerir_login();
        $id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify((string) ($_POST['csrf_token'] ?? ''))) {
            flash('danger', 'La sesión del formulario expiró. Inténtalo de nuevo.');
            redirect('resumen_banco_ver.php?id=' . $id);
        }

        try {
            $cantidad = resumen_banco_relacionar_automatico($id);
            flash('success', $cantidad === 1 ? 'Se relacionó 1 operación.' : 'Se relacionaron ' . $cantidad . ' operaciones.');
        } catch (Throwable $e) {
            error_log('Error al relacionar resumen: ' . $e->getMessage());
            flash('danger', 'No se pudieron relacionar las operaciones.');
        }

        redirect(resumen_banco_url_ver($id));
    }

    public static function relacionGuardar(): void
    {
        requerir_login();
        $resumenId = (int) ($_POST['resumen_id'] ?? 0);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify((string) ($_POST['csrf_token'] ?? ''))) {
            flash('danger', 'La sesión del formulario expiró. Inténtalo de nuevo.');
            redirect('resumen_banco_ver.php?id=' . $resumenId);
        }

        $operacionId = (int) ($_POST['operacion_id'] ?? 0);
        $tipo = (string) ($_POST['tipo'] ?? '');
        $documentoId = (int) ($_POST['documento_id'] ?? 0);
        $operacion = $operacionId > 0 ? resumen_banco_operacion_por_id($operacionId) : null;

        if ($operacion === null || (int) $operacion['resumen_id'] !== $resumenId) {
            flash('danger', 'La operación no existe.');
            redirect('resumen_banco_ver.php?id=' . $resumenId);
        }

        if ($tipo === 'factura' && $documentoId > 0) {
            resumen_banco_guardar_relacion($operacionId, $documentoId, null, 'manual');
            flash('success', 'Operación relacionada con la factura.');
        } elseif ($tipo === 'cobro' && $documentoId > 0) {
            resumen_banco_guardar_relacion($operacionId, null, $documentoId, 'manual');
            flash('success', 'Operación relacionada con el cobro.');
        } else {
            flash('danger', 'Elige una factura o un cobro.');
        }

        redirect(resumen_banco_url_ver($resumenId));
    }

    public static function relacionQuitar(): void
    {
        requerir_login();
        $resumenId = (int) ($_POST['resumen_id'] ?? 0);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify((string) ($_POST['csrf_token'] ?? ''))) {
            flash('danger', 'La sesión del formulario expiró. Inténtalo de nuevo.');
            redirect('resumen_banco_ver.php?id=' . $resumenId);
        }

        $operacionId = (int) ($_POST['operacion_id'] ?? 0);
        $operacion = $operacionId > 0 ? resumen_banco_operacion_por_id($operacionId) : null;
        if ($operacion === null || (int) $operacion['resumen_id'] !== $resumenId) {
            flash('danger', 'La operación no existe.');
            redirect('resumen_banco_ver.php?id=' . $resumenId);
        }

        resumen_banco_guardar_relacion($operacionId, null, null, 'omitida');
        flash('success', 'Se quitó la relación.');
        redirect(resumen_banco_url_ver($resumenId));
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
