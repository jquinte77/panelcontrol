<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/auth.php';
require_once dirname(__DIR__) . '/Modelos/FacturaModelo.php';
require_once dirname(__DIR__) . '/Modelos/FacturaPagoModelo.php';
require_once dirname(__DIR__) . '/Modelos/ClienteModelo.php';
require_once dirname(__DIR__) . '/Servicios/FacturaPdfServicio.php';
require_once dirname(__DIR__) . '/Servicios/CorreoServicio.php';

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
            $detalle = [];
            foreach ($cargadas as $cargada) {
                $detalle[] = (string) $cargada['mensaje'];
            }
            foreach ($errores as $errorCarga) {
                $detalle[] = (string) $errorCarga;
            }

            if ($cargadas !== [] && $errores === [] && count($cargadas) === 1) {
                flash('success', $resultado['mensaje']);
                redirect('factura_ver.php?id=' . (int) $cargadas[0]['id']);
            }

            $tipoFlash = 'danger';
            if ($cargadas !== [] && $errores === []) {
                $tipoFlash = 'success';
            } elseif ($cargadas !== []) {
                $tipoFlash = 'warning';
            }

            flash($tipoFlash, $resultado['mensaje'], count($detalle) > 1 ? $detalle : []);

            redirect('facturas.php');
        }

        $anioActual = (int) date('Y');
        $mesActual = (int) date('n');
        $ajax = es_peticion_ajax();
        $filtros = filtros_listado_tomar('facturas', 'facturas.php', ['q', 'anio', 'mes'], [
            'q' => '',
            'anio' => (string) $anioActual,
            'mes' => (string) $mesActual,
        ], !$ajax);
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

        if ($ajax) {
            $facturas = factura_listar($busqueda, $anio, $mes);
            $pagosPorFactura = factura_pagos_de_listado($facturas);
            json_respuesta(factura_listado_json($facturas, $pagosPorFactura, $busqueda, $anio, $mes));
        }

        vista_panel('facturas/listado', [
            'usuario' => $usuario,
            'tituloPagina' => 'Facturas ZIP',
            'subtituloPagina' => '',
            'busqueda' => $busqueda,
            'anio' => $anio,
            'mes' => $mes,
            'anios' => $anios,
            'meses' => factura_meses(),
            'pagosSinFactura' => factura_pagos_sin_factura(),
        ]);
    }

    public static function items(): void
    {
        requerir_login();
        $id = (int) ($_GET['id'] ?? 0);
        $factura = $id > 0 ? factura_por_id($id) : null;

        if ($factura === null || factura_normalizar_ruc((string) $factura['emisor_ruc']) !== factura_ruc_emisor()) {
            json_respuesta(['ok' => false, 'mensaje' => 'La factura no existe.'], 404);
        }

        $items = [];
        foreach (factura_items($id) as $item) {
            $items[] = [
                'item' => (int) $item['item'],
                'descripcion' => (string) $item['descripcion'],
                'unidad' => (string) ($item['unidad'] ?: '—'),
                'cantidad' => number_format((float) $item['cantidad'], 2, '.', ','),
                'precio_unitario' => number_format((float) $item['precio_unitario'], 2, '.', ','),
                'total' => number_format((float) $item['total'], 2, '.', ','),
            ];
        }

        json_respuesta(['ok' => true, 'items' => $items]);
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

        $pagos = factura_pagos_por_factura($id);
        $montoPagado = factura_pago_monto_pagado($id);
        $saldo = factura_pago_saldo($factura);
        $errores = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string) ($_POST['accion'] ?? '') === 'relacionar') {
            if (!csrf_verify((string) ($_POST['csrf_token'] ?? ''))) {
                $errores['formulario'] = 'La sesión del formulario expiró. Inténtalo de nuevo.';
            } elseif ($saldo <= 0) {
                $errores['formulario'] = 'Esta factura ya está pagada.';
            } else {
                $pagoId = (int) ($_POST['pago_id'] ?? 0);
                $pagoSuelto = $pagoId > 0 ? factura_pago_por_id($pagoId) : null;
                if ($pagoSuelto === null || !empty($pagoSuelto['factura_id'])) {
                    $errores['pago_id'] = 'Selecciona un pago pendiente de factura.';
                } elseif ((float) $pagoSuelto['monto'] - $saldo > 0.009) {
                    $errores['pago_id'] = 'El monto del pago supera el saldo de la factura.';
                } else {
                    try {
                        factura_pago_relacionar($pagoId, $id);
                        flash('success', 'El pago quedó relacionado con la factura.');
                        redirect('factura_ver.php?id=' . $id);
                    } catch (Throwable $e) {
                        error_log('Error al relacionar pago: ' . $e->getMessage());
                        $errores['formulario'] = 'No se pudo relacionar el pago con la factura.';
                    }
                }
            }
        }

        vista_panel('facturas/ver', [
            'usuario' => $usuario,
            'factura' => $factura,
            'items' => factura_items($id),
            'pagos' => $pagos,
            'montoPagado' => $montoPagado,
            'saldo' => $saldo,
            'pagosSinFactura' => $saldo > 0 ? factura_pagos_sin_factura_hasta($saldo) : [],
            'errores' => $errores,
            'tituloPagina' => (string) $factura['serie_numero'],
            'subtituloPagina' => factura_tipo_nombre((string) $factura['tipo_documento']) . ' emitida a ' . $factura['cliente_razon_social'],
            'menuUrlActiva' => 'facturas.php',
        ]);
    }

    public static function pdfEnlace(): void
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

        $pdf = factura_pdf_generar($factura);
        if (empty($pdf['ok'])) {
            flash('danger', (string) ($pdf['mensaje'] ?? 'No se pudo generar el PDF de la factura.'));
            redirect('factura_ver.php?id=' . $id);
        }

        try {
            $enlace = factura_pdf_url($factura);
        } catch (Throwable $e) {
            error_log('Error al cifrar enlace de PDF: ' . $e->getMessage());
            flash('danger', 'No se pudo crear el enlace cifrado del PDF.');
            redirect('factura_ver.php?id=' . $id);
        }

        $cliente = null;
        if (!empty($factura['cliente_id'])) {
            $cliente = cliente_por_id((int) $factura['cliente_id']);
        }
        if ($cliente === null) {
            $cliente = cliente_por_ruc(factura_normalizar_ruc((string) $factura['cliente_documento']));
        }

        $errores = [];
        $correo = trim((string) ($cliente['correo'] ?? ''));
        $telefono = trim((string) ($cliente['telefono'] ?? ''));

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $correo = trim((string) ($_POST['correo'] ?? ''));

            if (!csrf_verify((string) ($_POST['csrf_token'] ?? ''))) {
                $errores['formulario'] = 'La sesión del formulario expiró. Inténtalo de nuevo.';
            } elseif ($correo === '' || filter_var($correo, FILTER_VALIDATE_EMAIL) === false) {
                $errores['correo'] = 'Ingresa un correo válido para enviar el enlace.';
            } else {
                $texto = "Hola,\r\n"
                    . 'Descarga el PDF de tu ' . strtolower(factura_tipo_nombre((string) $factura['tipo_documento']))
                    . ' ' . $factura['serie_numero'] . " en este enlace:\r\n"
                    . $enlace . "\r\n"
                    . 'El enlace vence en ' . FACTURA_PDF_DIAS_ENLACE . " días.\r\n"
                    . 'Sayge Perú';
                $envio = correo_enviar($correo, 'PDF de ' . $factura['serie_numero'] . ' | Sayge Perú', $texto);

                if (!empty($envio['ok'])) {
                    flash('success', 'El enlace del PDF se envió a ' . $correo . '.');
                    redirect('factura_pdf_enlace.php?id=' . $id);
                }

                $errores['formulario'] = 'No se pudo enviar el correo. Revisa la configuración de correo e inténtalo de nuevo.';
            }
        }

        vista_panel('facturas/pdf_enlace', [
            'usuario' => $usuario,
            'factura' => $factura,
            'enlace' => $enlace,
            'correo' => $correo,
            'telefono' => $telefono,
            'errores' => $errores,
            'tituloPagina' => 'PDF de ' . $factura['serie_numero'],
            'subtituloPagina' => 'Envía el enlace cifrado para que el cliente descargue su PDF',
            'menuUrlActiva' => 'facturas.php',
        ]);
    }

    public static function pdfArchivo(): void
    {
        requerir_login();
        $id = (int) ($_GET['id'] ?? 0);
        $factura = $id > 0 ? factura_por_id($id) : null;

        if ($factura === null || factura_normalizar_ruc((string) $factura['emisor_ruc']) !== factura_ruc_emisor()) {
            http_response_code(404);
            echo 'Factura no encontrada.';
            exit;
        }

        $pdf = factura_pdf_generar($factura);
        if (empty($pdf['ok']) || empty($pdf['ruta']) || !is_file((string) $pdf['ruta'])) {
            http_response_code(500);
            echo 'No se pudo generar el PDF.';
            exit;
        }

        factura_pdf_servir((string) $pdf['ruta'], (string) $pdf['nombre'], false);
    }

    public static function pdfPublico(): void
    {
        $token = trim((string) ($_GET['d'] ?? ''));
        $factura = $token !== '' ? factura_pdf_por_token($token) : null;
        $errores = [];
        $pdfListo = false;

        if ($factura === null) {
            $errores['formulario'] = 'El enlace del PDF no es válido o ya venció.';
        } else {
            $pdf = factura_pdf_asegurar($factura);
            $pdfListo = !empty($pdf['ok']);
            if (!$pdfListo) {
                $errores['formulario'] = 'No se pudo preparar el PDF de la factura.';
            } elseif ((string) ($_GET['descargar'] ?? '') === '1') {
                factura_pdf_servir((string) $pdf['ruta'], (string) $pdf['nombre'], true);
            }
        }

        vista('facturas/pdf_publico', [
            'factura' => $factura,
            'token' => $token,
            'errores' => $errores,
            'pdfListo' => $pdfListo,
        ]);
    }

    public static function pagos(): void
    {
        $usuario = requerir_login();
        factura_pago_asegurar_tabla();

        vista_panel('facturas/pagos', [
            'usuario' => $usuario,
            'pagosSinFactura' => factura_pagos_sin_factura(),
            'tituloPagina' => 'Pagos de facturas',
            'subtituloPagina' => 'Registra el pago primero y relaciona la factura después',
            'menuUrlActiva' => 'factura_pagos.php',
        ]);
    }

    public static function pagoNuevo(): void
    {
        $usuario = requerir_login();
        factura_pago_asegurar_tabla();
        $id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        $pagoExistente = $id > 0 ? factura_pago_por_id($id) : null;

        if ($id > 0 && ($pagoExistente === null || !empty($pagoExistente['factura_id']))) {
            flash('warning', $pagoExistente === null ? 'El pago no existe.' : 'Ese pago ya está relacionado con una factura.');
            redirect($pagoExistente !== null && !empty($pagoExistente['factura_id'])
                ? 'factura_pago.php?id=' . (int) $pagoExistente['factura_id'] . '&pago_id=' . (int) $pagoExistente['id']
                : 'factura_pagos.php');
        }

        $errores = [];
        $pago = [
            'fecha_pago' => (string) ($pagoExistente['fecha_pago'] ?? date('Y-m-d')),
            'monto' => $pagoExistente !== null ? number_format((float) $pagoExistente['monto'], 2, '.', '') : '',
            'medio_pago' => (string) ($pagoExistente['medio_pago'] ?? 'transferencia'),
            'nota' => (string) ($pagoExistente['nota'] ?? ''),
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $tamanoSolicitud = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
            if ($tamanoSolicitud > 0 && $_POST === [] && $_FILES === []) {
                flash('danger', 'El hosting rechazó la subida porque el archivo supera el tamaño permitido.');
                redirect($pagoExistente !== null ? 'factura_pago_nuevo.php?id=' . $id : 'factura_pago_nuevo.php');
            }

            if (!csrf_verify((string) ($_POST['csrf_token'] ?? ''))) {
                $errores['formulario'] = 'La sesión del formulario expiró. Inténtalo de nuevo.';
            } else {
                $pago = factura_pago_desde_post();
                $archivo = $_FILES['comprobante'] ?? null;
                $errores = factura_pago_validar($pago, null, is_array($archivo) ? $archivo : null, $pagoExistente === null);

                if ($errores === []) {
                    try {
                        if ($pagoExistente !== null) {
                            factura_pago_actualizar($pagoExistente, $pago, is_array($archivo) ? $archivo : null);
                            flash('success', 'Pago actualizado.');
                            redirect('factura_pagos.php');
                        }

                        if (!is_array($archivo)) {
                            throw new RuntimeException('Falta el comprobante de pago.');
                        }
                        $pagoId = factura_pago_guardar_suelto($pago, $archivo);
                        flash('success', 'Pago registrado. Cuando tengas la factura, relaciónala con este pago.');
                        redirect('factura_pago_pendiente.php?id=' . $pagoId);
                    } catch (Throwable $e) {
                        error_log('Error al guardar pago sin factura: ' . $e->getMessage());
                        $errores['formulario'] = 'No se pudo guardar el comprobante. Revisa el permiso de escritura en uploads/pagos.';
                    }
                }
            }
        }

        vista_panel('facturas/pago_nuevo', [
            'usuario' => $usuario,
            'pago' => $pago,
            'pagoExistente' => $pagoExistente,
            'errores' => $errores,
            'tituloPagina' => $pagoExistente !== null ? 'Editar pago' : 'Registrar pago',
            'subtituloPagina' => $pagoExistente !== null
                ? 'Actualiza el pago pendiente de factura'
                : 'Guarda el comprobante ahora y relaciona la factura después',
            'menuUrlActiva' => 'factura_pagos.php',
        ]);
    }

    public static function pagoEliminar(): void
    {
        requerir_login();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify((string) ($_POST['csrf_token'] ?? ''))) {
            flash('danger', 'No se pudo confirmar la eliminación.');
            redirect('factura_pagos.php');
        }

        $id = (int) ($_POST['id'] ?? 0);
        $pago = $id > 0 ? factura_pago_por_id($id) : null;
        $volver = trim((string) ($_POST['volver'] ?? 'factura_pagos.php'));
        if (!in_array($volver, ['factura_pagos.php', 'facturas.php'], true)) {
            $volver = 'factura_pagos.php';
        }

        if ($pago === null) {
            flash('warning', 'El pago ya no existe.');
            redirect($volver);
        }

        if (!empty($pago['factura_id'])) {
            flash('warning', 'Ese pago ya está relacionado con una factura.');
            redirect('factura_pago.php?id=' . (int) $pago['factura_id']);
        }

        try {
            factura_pago_eliminar($id);
            flash('success', 'Se eliminó el pago.');
        } catch (Throwable $e) {
            error_log('Error al eliminar pago: ' . $e->getMessage());
            flash('danger', 'No se pudo eliminar el pago.');
        }

        redirect($volver);
    }

    public static function pagoPendiente(): void
    {
        $usuario = requerir_login();
        $id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        $pago = $id > 0 ? factura_pago_por_id($id) : null;

        if ($pago === null) {
            flash('warning', 'El pago no existe.');
            redirect('factura_pagos.php');
        }

        if (!empty($pago['factura_id'])) {
            redirect('factura_pago.php?id=' . (int) $pago['factura_id']);
        }

        $errores = [];
        $facturas = factura_sin_pago_listar();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_verify((string) ($_POST['csrf_token'] ?? ''))) {
                $errores['formulario'] = 'La sesión del formulario expiró. Inténtalo de nuevo.';
            } else {
                $facturaId = (int) ($_POST['factura_id'] ?? 0);
                $factura = $facturaId > 0 ? factura_por_id($facturaId) : null;

                if ($factura === null || factura_normalizar_ruc((string) $factura['emisor_ruc']) !== factura_ruc_emisor()) {
                    $errores['factura_id'] = 'Selecciona una factura.';
                } elseif (factura_pago_saldo($factura) <= 0) {
                    $errores['factura_id'] = 'Esa factura ya está pagada.';
                } elseif ((float) $pago['monto'] - factura_pago_saldo($factura) > 0.009) {
                    $errores['factura_id'] = 'El monto del pago supera el saldo de la factura.';
                } else {
                    try {
                        factura_pago_relacionar($id, $facturaId);
                        flash('success', 'El pago quedó relacionado con la factura ' . $factura['serie_numero'] . '.');
                        redirect('factura_pago.php?id=' . $facturaId);
                    } catch (Throwable $e) {
                        error_log('Error al relacionar pago: ' . $e->getMessage());
                        $errores['formulario'] = 'No se pudo relacionar el pago con la factura.';
                    }
                }
            }
        }

        vista_panel('facturas/pago_pendiente', [
            'usuario' => $usuario,
            'pago' => $pago,
            'facturas' => $facturas,
            'errores' => $errores,
            'tituloPagina' => 'Pago pendiente de factura',
            'subtituloPagina' => 'Relaciona este pago con la factura cuando ya esté cargada',
            'menuUrlActiva' => 'factura_pagos.php',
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

        $pagos = factura_pagos_por_factura($id);
        $saldo = factura_pago_saldo($factura);
        $pagoEditarId = (int) ($_GET['pago_id'] ?? $_POST['pago_id'] ?? 0);
        $pagoExistente = null;
        if ($pagoEditarId > 0 && (string) ($_POST['accion'] ?? '') !== 'relacionar') {
            $pagoExistente = factura_pago_por_id($pagoEditarId);
            if ($pagoExistente === null || (int) ($pagoExistente['factura_id'] ?? 0) !== $id) {
                flash('warning', 'Ese pago no pertenece a esta factura.');
                redirect('factura_pago.php?id=' . $id);
            }
        }

        $errores = [];
        $pago = [
            'fecha_pago' => (string) ($pagoExistente['fecha_pago'] ?? date('Y-m-d')),
            'monto' => number_format((float) ($pagoExistente['monto'] ?? $saldo), 2, '.', ''),
            'medio_pago' => (string) ($pagoExistente['medio_pago'] ?? 'transferencia'),
            'nota' => (string) ($pagoExistente['nota'] ?? ''),
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string) ($_POST['accion'] ?? '') === 'relacionar') {
            if (!csrf_verify((string) ($_POST['csrf_token'] ?? ''))) {
                $errores['formulario'] = 'La sesión del formulario expiró. Inténtalo de nuevo.';
            } elseif ($saldo <= 0) {
                $errores['formulario'] = 'Esta factura ya está pagada.';
            } else {
                $pagoId = (int) ($_POST['pago_id'] ?? 0);
                $pagoSuelto = $pagoId > 0 ? factura_pago_por_id($pagoId) : null;
                if ($pagoSuelto === null || !empty($pagoSuelto['factura_id'])) {
                    $errores['pago_id'] = 'Selecciona un pago pendiente de factura.';
                } elseif ((float) $pagoSuelto['monto'] - $saldo > 0.009) {
                    $errores['pago_id'] = 'El monto del pago supera el saldo de la factura.';
                } else {
                    try {
                        factura_pago_relacionar($pagoId, $id);
                        flash('success', 'El pago quedó relacionado con la factura.');
                        redirect('factura_pago.php?id=' . $id);
                    } catch (Throwable $e) {
                        error_log('Error al relacionar pago: ' . $e->getMessage());
                        $errores['formulario'] = 'No se pudo relacionar el pago con la factura.';
                    }
                }
            }
        } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $tamanoSolicitud = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
            if ($tamanoSolicitud > 0 && $_POST === [] && $_FILES === []) {
                flash('danger', 'El hosting rechazó la subida porque el archivo supera el tamaño permitido.');
                redirect('factura_pago.php?id=' . $id);
            }

            if (!csrf_verify((string) ($_POST['csrf_token'] ?? ''))) {
                $errores['formulario'] = 'La sesión del formulario expiró. Inténtalo de nuevo.';
            } elseif ($pagoExistente === null && $saldo <= 0) {
                $errores['formulario'] = 'Esta factura ya está pagada.';
            } else {
                $pago = factura_pago_desde_post();
                $archivo = $_FILES['comprobante'] ?? null;
                $errores = factura_pago_validar(
                    $pago,
                    $factura,
                    is_array($archivo) ? $archivo : null,
                    $pagoExistente === null,
                    $pagoExistente !== null ? (int) $pagoExistente['id'] : null
                );

                if ($errores === []) {
                    try {
                        if ($pagoExistente !== null) {
                            factura_pago_actualizar($pagoExistente, $pago, is_array($archivo) ? $archivo : null);
                            flash('success', 'Pago y comprobante actualizados.');
                        } else {
                            if (!is_array($archivo)) {
                                throw new RuntimeException('Falta el comprobante de pago.');
                            }
                            factura_pago_guardar($factura, $pago, $archivo);
                            flash('success', 'Pago y comprobante registrados.');
                        }
                        redirect('factura_pago.php?id=' . $id);
                    } catch (Throwable $e) {
                        error_log('Error al guardar comprobante de pago: ' . $e->getMessage());
                        $errores['formulario'] = 'No se pudo guardar el comprobante. Revisa el permiso de escritura en uploads/pagos.';
                    }
                }
            }
        }

        $saldo = factura_pago_saldo($factura);
        $pagos = factura_pagos_por_factura($id);

        vista_panel('facturas/pago', [
            'usuario' => $usuario,
            'factura' => $factura,
            'pago' => $pago,
            'pagos' => $pagos,
            'saldo' => $saldo,
            'montoPagado' => factura_pago_monto_pagado($id),
            'pagoExistente' => $pagoExistente,
            'pagosSinFactura' => $pagoExistente === null && $saldo > 0 ? factura_pagos_sin_factura_hasta($saldo) : [],
            'errores' => $errores,
            'tituloPagina' => 'Pago de ' . $factura['serie_numero'],
            'subtituloPagina' => 'Registra uno o varios comprobantes JPG, PNG o PDF enviados por el cliente',
            'menuUrlActiva' => 'facturas.php',
        ]);
    }

    public static function pagoArchivo(): void
    {
        requerir_login();
        $pagoId = (int) ($_GET['pago_id'] ?? 0);
        $id = (int) ($_GET['id'] ?? 0);
        $pago = null;
        if ($pagoId > 0) {
            $pago = factura_pago_por_id($pagoId);
        } elseif ($id > 0) {
            $pagosFactura = factura_pagos_por_factura($id);
            $pago = count($pagosFactura) === 1 ? $pagosFactura[0] : null;
        }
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

function factura_pdf_servir(string $ruta, string $nombre, bool $descargar): never
{
    $nombre = str_replace(['"', "\r", "\n"], '', $nombre);
    header('Content-Type: application/pdf');
    header('Content-Length: ' . (string) filesize($ruta));
    header('Content-Disposition: ' . ($descargar ? 'attachment' : 'inline') . '; filename="' . $nombre . '"');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, max-age=0, must-revalidate');
    readfile($ruta);
    exit;
}

function factura_listado_vacio(string $busqueda, int $mes): string
{
    if ($busqueda !== '') {
        return 'No hay facturas que coincidan con los filtros.';
    }

    if ($mes === 0) {
        return 'No hay facturas cargadas en el año seleccionado.';
    }

    return 'No hay facturas cargadas en el mes y año seleccionados.';
}

function factura_listado_json(array $facturas, array $pagosPorFactura, string $busqueda, int $anio, int $mes): array
{
    $filas = [];
    foreach ($facturas as $factura) {
        $facturaId = (int) $factura['id'];
        $resumen = $pagosPorFactura[$facturaId] ?? ['cantidad' => 0, 'monto' => 0.0];
        $montoPagado = (float) ($resumen['monto'] ?? 0);
        $estadoPago = factura_pago_estado((float) $factura['total'], $montoPagado);
        $filas[] = [
            'id' => $facturaId,
            'fecha' => formato_fecha((string) $factura['fecha_emision']),
            'serie_numero' => (string) $factura['serie_numero'],
            'cliente' => (string) $factura['cliente_razon_social'],
            'documento' => (string) $factura['cliente_documento'],
            'moneda' => (string) $factura['moneda'],
            'importe' => factura_importe($factura['total']),
            'pagado' => $estadoPago === 'pagado',
            'tiene_pagos' => (int) ($resumen['cantidad'] ?? 0) > 0,
            'estado_pago' => $estadoPago,
        ];
    }

    $anioActual = (int) date('Y');
    $mesActual = (int) date('n');

    return [
        'ok' => true,
        'cantidad' => texto_cantidad_registros(count($facturas)),
        'vacio' => factura_listado_vacio($busqueda, $mes),
        'mostrar_limpiar' => $busqueda !== '' || $anio !== $anioActual || $mes !== $mesActual,
        'facturas' => $filas,
    ];
}
