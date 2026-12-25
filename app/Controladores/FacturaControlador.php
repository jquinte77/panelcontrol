<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/auth.php';
require_once dirname(__DIR__) . '/Modelos/FacturaModelo.php';
require_once dirname(__DIR__) . '/Modelos/FacturaPagoModelo.php';

final class FacturaControlador
{
    public static function listado(): void
    {
        $usuario = requerir_login();

        if (
            $_SERVER['REQUEST_METHOD'] === 'POST'
            && !isset($_POST['filtrar'])
            && !isset($_POST['limpiar'])
        ) {
            $tamanoSolicitud = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
            if ($tamanoSolicitud > 0 && $_POST === [] && $_FILES === []) {
                flash('danger', 'El hosting rechazó la subida porque el archivo supera el tamaño permitido.');
                redirect('facturas.php');
            }

            if (!csrf_verify((string) ($_POST['csrf_token'] ?? ''))) {
                flash('danger', 'La sesión del formulario expiró. Inténtalo de nuevo.');
                redirect('facturas.php');
            }

            try {
                $resultado = factura_guardar_varios($_FILES['archivo_zip'] ?? null);
            } catch (Throwable $e) {
                error_log('Error al cargar facturas ZIP: ' . $e->getMessage());
                flash('danger', 'No se pudieron cargar los ZIP. Revisa que el hosting tenga la extensión ZIP de PHP y permiso de escritura en uploads/facturas.');
                redirect('facturas.php');
            }
            $cargadas = $resultado['cargadas'];
            $errores = $resultado['errores'];

            if ($cargadas !== [] && $errores === [] && count($cargadas) === 1) {
                flash('success', $resultado['mensaje']);
                redirect('factura_ver.php?id=' . (int) $cargadas[0]['id']);
            }

            if ($cargadas !== [] && $errores === []) {
                flash('success', $resultado['mensaje']);
            } elseif ($cargadas !== []) {
                flash('warning', $resultado['mensaje']);
            } else {
                flash('danger', $resultado['mensaje']);
            }

            redirect('facturas.php');
        }

        $anioActual = (int) date('Y');
        $mesActual = (int) date('n');
        $filtros = filtros_listado_tomar('facturas', 'facturas.php', ['q', 'anio', 'mes'], [
            'q' => '',
            'anio' => (string) $anioActual,
            'mes' => (string) $mesActual,
        ]);
        $busqueda = $filtros['q'];
        $anio = (int) $filtros['anio'];
        $mes = (int) $filtros['mes'];
        $anios = factura_anios_disponibles();

        if (!in_array($anio, $anios, true)) {
            $anio = $anioActual;
        }

        if ($mes !== 0 && ($mes < 1 || $mes > 12)) {
            $mes = $mesActual;
        }

        factura_pago_asegurar_tabla();
        $facturas = factura_listar($busqueda, $anio, $mes);

        vista_panel('facturas/listado', [
            'usuario' => $usuario,
            'tituloPagina' => 'Facturas ZIP',
            'subtituloPagina' => '',
            'busqueda' => $busqueda,
            'anio' => $anio,
            'mes' => $mes,
            'anios' => $anios,
            'meses' => factura_meses(),
            'facturas' => $facturas,
            'itemsPorFactura' => factura_items_de_listado($facturas),
            'pagosPorFactura' => factura_pagos_de_listado($facturas),
        ]);
    }

    public static function ver(): void
    {
        $usuario = requerir_login();
        $id = (int) ($_GET['id'] ?? 0);
        $factura = $id > 0 ? factura_por_id($id) : null;

        if ($factura === null) {
            flash('warning', 'La factura no existe.');
            redirect('facturas.php');
        }

        if (factura_normalizar_ruc((string) $factura['emisor_ruc']) !== factura_ruc_emisor()) {
            flash('warning', 'Esa factura no pertenece al RUC emisor ' . factura_ruc_emisor() . '.');
            redirect('facturas.php');
        }

        vista_panel('facturas/ver', [
            'usuario' => $usuario,
            'factura' => $factura,
            'items' => factura_items($id),
            'pago' => factura_pago_por_factura($id),
            'tituloPagina' => (string) $factura['serie_numero'],
            'subtituloPagina' => factura_tipo_nombre((string) $factura['tipo_documento']) . ' emitida a ' . $factura['cliente_razon_social'],
            'menuUrlActiva' => 'facturas.php',
        ]);
    }

    public static function pago(): void
    {
        $usuario = requerir_login();
        $id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        $factura = $id > 0 ? factura_por_id($id) : null;

        if ($factura === null) {
            flash('warning', 'La factura no existe.');
            redirect('facturas.php');
        }

        if (factura_normalizar_ruc((string) $factura['emisor_ruc']) !== factura_ruc_emisor()) {
            flash('warning', 'Esa factura no pertenece al RUC emisor ' . factura_ruc_emisor() . '.');
            redirect('facturas.php');
        }

        $pagoExistente = factura_pago_por_factura($id);
        $errores = [];
        $pago = [
            'fecha_pago' => (string) ($pagoExistente['fecha_pago'] ?? date('Y-m-d')),
            'monto' => number_format((float) ($pagoExistente['monto'] ?? $factura['total']), 2, '.', ''),
            'medio_pago' => (string) ($pagoExistente['medio_pago'] ?? 'transferencia'),
            'nota' => (string) ($pagoExistente['nota'] ?? ''),
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $tamanoSolicitud = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
            if ($tamanoSolicitud > 0 && $_POST === [] && $_FILES === []) {
                flash('danger', 'El hosting rechazó la subida porque el archivo supera el tamaño permitido.');
                redirect('factura_pago.php?id=' . $id);
            }

            if (!csrf_verify((string) ($_POST['csrf_token'] ?? ''))) {
                $errores['formulario'] = 'La sesión del formulario expiró. Inténtalo de nuevo.';
            } else {
                $pago = factura_pago_desde_post();
                $archivo = $_FILES['comprobante'] ?? null;
                $errores = factura_pago_validar($pago, $factura, is_array($archivo) ? $archivo : null, $pagoExistente === null);

                if ($errores === []) {
                    try {
                        factura_pago_guardar($factura, $pago, is_array($archivo) ? $archivo : null);
                        flash('success', 'Pago y comprobante registrados.');
                        redirect('factura_pago.php?id=' . $id);
                    } catch (Throwable $e) {
                        error_log('Error al guardar comprobante de pago: ' . $e->getMessage());
                        $errores['formulario'] = 'No se pudo guardar el comprobante. Revisa el permiso de escritura en uploads/pagos.';
                    }
                }
            }
        }

        vista_panel('facturas/pago', [
            'usuario' => $usuario,
            'factura' => $factura,
            'pago' => $pago,
            'pagoExistente' => $pagoExistente,
            'errores' => $errores,
            'tituloPagina' => 'Pago de ' . $factura['serie_numero'],
            'subtituloPagina' => 'Registra el comprobante JPG, PNG o PDF enviado por el cliente',
            'menuUrlActiva' => 'facturas.php',
        ]);
    }

    public static function pagoArchivo(): void
    {
        requerir_login();
        $id = (int) ($_GET['id'] ?? 0);
        $pago = $id > 0 ? factura_pago_por_factura($id) : null;
        $ruta = $pago !== null ? factura_pago_ruta_archivo($pago) : null;

        if ($ruta === null) {
            http_response_code(404);
            echo 'Comprobante no encontrado.';
            exit;
        }

        $mime = factura_pago_mime($ruta);
        $nombre = basename((string) ($pago['archivo_original'] ?: $pago['archivo']));
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . (string) filesize($ruta));
        header('Content-Disposition: inline; filename="' . str_replace('"', '', $nombre) . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=0, must-revalidate');
        readfile($ruta);
        exit;
    }
}
