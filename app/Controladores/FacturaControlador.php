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

        $busqueda = trim((string) ($_GET['q'] ?? ''));
        $anioActual = (int) date('Y');
        $mesActual = (int) date('n');
        $anio = (int) ($_GET['anio'] ?? $anioActual);
        $mesGet = $_GET['mes'] ?? null;
        $anios = factura_anios_disponibles();

        if (!in_array($anio, $anios, true)) {
            $anio = $anioActual;
        }

        if ($mesGet === null || $mesGet === '') {
            $mes = $mesActual;
        } else {
            $mes = (int) $mesGet;
            if ($mes !== 0 && ($mes < 1 || $mes > 12)) {
                $mes = $mesActual;
            }
        }

        $facturas = factura_listar($busqueda, $anio, $mes);

        vista_panel('facturas/listado', [
            'usuario' => $usuario,
            'tituloPagina' => 'Facturas ZIP',
            'subtituloPagina' => 'Sube uno o varios ZIP y lee el XML de cada factura',
            'busqueda' => $busqueda,
            'anio' => $anio,
            'mes' => $mes,
            'anios' => $anios,
            'meses' => factura_meses(),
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
