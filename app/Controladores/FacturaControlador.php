<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/auth.php';
require_once dirname(__DIR__) . '/Modelos/FacturaModelo.php';

final class FacturaControlador
{
    public static function listado(): void
    {
        $usuario = requerir_login();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_verify((string) ($_POST['csrf_token'] ?? ''))) {
                flash('danger', 'La sesión del formulario expiró. Inténtalo de nuevo.');
                redirect('facturas.php');
            }

            $resultado = factura_guardar_varios($_FILES['archivo_zip'] ?? null);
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

        $busqueda = trim((string) ($_GET['q'] ?? ''));
        $facturas = factura_listar($busqueda);

        vista_panel('facturas/listado', [
            'usuario' => $usuario,
            'tituloPagina' => 'Facturas ZIP',
            'subtituloPagina' => 'Sube uno o varios ZIP y lee el XML de cada factura',
            'busqueda' => $busqueda,
            'facturas' => $facturas,
            'itemsPorFactura' => factura_items_de_listado($facturas),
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
            'tituloPagina' => (string) $factura['serie_numero'],
            'subtituloPagina' => factura_tipo_nombre((string) $factura['tipo_documento']) . ' emitida a ' . $factura['cliente_razon_social'],
            'menuUrlActiva' => 'facturas.php',
        ]);
    }
}
