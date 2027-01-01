<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/auth.php';
require_once dirname(__DIR__) . '/Servicios/CobrosProcesoServicio.php';
require_once dirname(__DIR__) . '/Servicios/CorreoServicio.php';
require_once dirname(__DIR__) . '/Modelos/ConstanciaModelo.php';

final class CobroControlador
{
    public static function listado(): void
    {
        $usuario = requerir_login();
        $ajax = es_peticion_ajax();
        if (!$ajax) {
            cobros_proceso_si_toca('panel');
        }
        $anioActual = (int) date('Y');
        $mesActual = (int) date('n');
        $filtros = filtros_listado_tomar('cobros', 'pagos.php', ['q', 'estado', 'orden', 'dir', 'anio', 'mes'], [
            'q' => '',
            'estado' => '',
            'orden' => 'vence',
            'dir' => 'asc',
            'anio' => (string) $anioActual,
            'mes' => (string) $mesActual,
        ], !$ajax);
        $busqueda = $filtros['q'];
        $estadosFiltro = cobro_estados_normalizar($filtros['estado']);
        $estado = cobro_estados_filtro_texto($estadosFiltro);
        [$orden, $dir] = cobro_orden_normalizar((string) ($filtros['orden'] ?? 'vence'), (string) ($filtros['dir'] ?? 'asc'));
        $anios = cobro_anios_filtro();
        $anio = (int) $filtros['anio'];
        $mes = (int) $filtros['mes'];
        if (!in_array($anio, $anios, true)) {
            $anio = $anioActual;
        }
        if ($mes !== 0 && ($mes < 1 || $mes > 12)) {
            $mes = $mesActual;
        }
        $cobros = cobro_listar($busqueda, $estadosFiltro, $orden, $dir, $anio, $mes);
        $filtroPredeterminado = $anio === $anioActual && $mes === $mesActual;

        if ($ajax) {
            $filas = [];
            foreach ($cobros as $cobro) {
                $filas[] = [
                    'id' => (int) $cobro['id'],
                    'cliente_id' => (int) $cobro['cliente_id'],
                    'razon_social' => (string) $cobro['razon_social'],
                    'concepto' => (string) $cobro['concepto'],
                    'periodo' => (string) $cobro['periodo_etiqueta'],
                    'monto' => plan_formato_monto((string) $cobro['monto'], (string) $cobro['moneda']),
                    'saldo' => plan_formato_monto((string) cobro_saldo($cobro), (string) $cobro['moneda']),
                    'aviso' => formato_fecha((string) $cobro['fecha_aviso']),
                    'vence' => formato_fecha((string) $cobro['fecha_vencimiento']),
                    'estado' => cobro_etiqueta_estado((string) $cobro['estado']),
                    'clase_estado' => cobro_clase_estado((string) $cobro['estado']),
                    'url_cliente' => url_app('cliente_ver.php?id=' . (int) $cobro['cliente_id']),
                    'url_ver' => url_app('cobro_ver.php?id=' . (int) $cobro['id']),
                    'puede_avisar' => $cobro['estado'] !== 'pagado',
                    'tipo_aviso' => $cobro['fecha_solicitud'] ? ($cobro['fecha_vencimiento'] < date('Y-m-d') ? 'mora' : 'recordatorio') : 'solicitud',
                    'tiene_pagos' => (float) $cobro['monto_pagado'] > 0,
                    'nombre' => $cobro['razon_social'] . ' · ' . $cobro['concepto'] . ' · ' . $cobro['periodo_etiqueta'],
                    'csrf' => csrf_token(),
                ];
            }

            json_respuesta([
                'ok' => true,
                'cantidad' => texto_cantidad_registros(count($cobros)),
                'vacio' => ($busqueda === '' && $estadosFiltro === [])
                    ? 'No hay cobros del mes y año seleccionados.'
                    : 'No hay cobros que coincidan con la búsqueda.',
                'mostrar_limpiar' => $busqueda !== '' || $estadosFiltro !== [] || !$filtroPredeterminado,
                'orden' => $orden,
                'dir' => $dir,
                'cobros' => $filas,
            ]);
        }

        vista_panel('cobros/listado', [
            'usuario' => $usuario,
            'tituloPagina' => 'Pagos recurrentes',
            'subtituloPagina' => 'Cobros del periodo, avisos por correo y pagos',
            'busqueda' => $busqueda,
            'estado' => $estado,
            'estadosFiltro' => $estadosFiltro,
            'orden' => $orden,
            'dir' => $dir,
            'anio' => $anio,
            'mes' => $mes,
            'anios' => $anios,
            'meses' => cobro_meses_filtro(),
            'cobros' => $cobros,
            'ultimoProceso' => cobro_ultimo_proceso(),
        ]);
    }

    public static function eliminar(): void
    {
        requerir_login();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify((string) ($_POST['csrf_token'] ?? ''))) {
            flash('danger', 'No se pudo confirmar la eliminación.');
            redirect('pagos.php');
        }

        $id = (int) ($_POST['id'] ?? 0);
        $cobro = $id > 0 ? cobro_por_id($id) : null;
        $volver = (string) ($_POST['volver'] ?? '');
        $volverId = (int) ($_POST['volver_id'] ?? 0);
        $destino = 'pagos.php';
        if ($volver === 'cobro_ver.php' && $id > 0) {
            $destino = 'cobro_ver.php?id=' . $id;
        } elseif ($volver === 'cliente_ver.php' && $volverId > 0) {
            $destino = 'cliente_ver.php?id=' . $volverId;
        } elseif ($volver === 'plan_ver.php' && $volverId > 0) {
            $destino = 'plan_ver.php?id=' . $volverId;
        }

        if ($cobro === null) {
            flash('warning', 'El cobro ya no existe.');
            redirect('pagos.php');
        }

        try {
            cobro_eliminar($id);
            cobro_generar_periodos(new DateTimeImmutable('today'));
            flash('success', 'Se eliminó el cobro de ' . $cobro['razon_social'] . '. Ese periodo no se volverá a generar.');
            redirect($destino === 'cobro_ver.php?id=' . $id ? 'pagos.php' : $destino);
        } catch (Throwable $e) {
            error_log('Error al eliminar cobro: ' . $e->getMessage());
            flash('danger', 'No se pudo eliminar el cobro.');
            redirect($destino);
        }
    }

    public static function ver(): void
    {
        $usuario = requerir_login();
        $id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        $cobro = $id > 0 ? cobro_por_id($id) : null;

        if ($cobro === null) {
            flash('warning', 'El cobro no existe.');
            redirect('pagos.php');
        }

        $errores = [];
        $pago = [
            'fecha_pago' => date('Y-m-d'),
            'monto' => number_format(cobro_saldo($cobro), 2, '.', ''),
            'medio_pago' => 'transferencia',
            'factura_id' => '',
            'nota' => '',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $accion = (string) ($_POST['accion'] ?? '');

            if (!csrf_verify((string) ($_POST['csrf_token'] ?? ''))) {
                $errores['formulario'] = 'La sesión del formulario expiró. Inténtalo de nuevo.';
            } elseif ($accion === 'aviso') {
                $tipo = (string) ($_POST['tipo'] ?? '');
                if (!isset(cobro_tipos_aviso()[$tipo])) {
                    flash('warning', 'El tipo de aviso no es válido.');
                } else {
                    $resultado = cobro_enviar_aviso($cobro, $tipo);
                    if (!empty($resultado['ok'])) {
                        flash('success', 'El correo se envió y recién entonces se actualizó el cobro.');
                    } elseif (($resultado['motivo'] ?? '') === 'sin_correo') {
                        flash('warning', 'El cliente no tiene correo. El cobro sigue pendiente de aviso.');
                    } else {
                        flash('danger', 'El envío falló. El cobro no se marcó como avisado y se puede reintentar.');
                    }
                }
                redirect('cobro_ver.php?id=' . $id);
            } elseif ($accion === 'validar_constancia' || $accion === 'rechazar_constancia') {
                $constanciaId = (int) ($_POST['constancia_id'] ?? 0);
                $constancia = $constanciaId > 0 ? constancia_por_id($constanciaId) : null;
                if ($constancia === null || (int) $constancia['cobro_id'] !== $id) {
                    flash('warning', 'La constancia no existe.');
                } elseif ($accion === 'rechazar_constancia') {
                    constancia_rechazar($constanciaId);
                    flash('success', 'La constancia quedó rechazada. El cobro sigue pendiente.');
                } else {
                    try {
                        constancia_validar_pago($constanciaId);
                        cobro_generar_periodos(new DateTimeImmutable('today'));
                        flash('success', 'El pago quedó validado con la constancia del cliente.');
                    } catch (Throwable $e) {
                        error_log('Error al validar constancia: ' . $e->getMessage());
                        flash('danger', $e->getMessage());
                    }
                }
                redirect('cobro_ver.php?id=' . $id);
            } elseif ($accion === 'pago') {
                $pago = cobro_pago_desde_post();
                $archivo = $_FILES['comprobante'] ?? null;
                $errores = cobro_pago_validar($pago, $cobro, is_array($archivo) ? $archivo : null);

                if ($errores === []) {
                    try {
                        cobro_pago_guardar($cobro, $pago, $archivo);
                        cobro_generar_periodos(new DateTimeImmutable('today'));
                        flash('success', 'Pago y comprobante registrados.');
                        redirect('cobro_ver.php?id=' . $id);
                    } catch (Throwable $e) {
                        error_log('Error al guardar comprobante de cobro: ' . $e->getMessage());
                        $errores['formulario'] = 'No se pudo guardar el comprobante. Revisa el permiso de escritura en uploads/pagos.';
                    }
                }
            }
        }

        $cobro = cobro_por_id($id) ?? $cobro;

        vista_panel('cobros/ver', [
            'usuario' => $usuario,
            'cobro' => $cobro,
            'errores' => $errores,
            'pago' => $pago,
            'avisos' => cobro_avisos($id),
            'pagos' => cobro_pagos($id),
            'constancias' => constancia_listar_por_cobro($id),
            'facturas' => cobro_facturas_cliente($cobro),
            'saldo' => cobro_saldo($cobro),
            'tituloPagina' => $cobro['concepto'],
            'subtituloPagina' => 'Cobro de ' . $cobro['razon_social'] . ' · ' . $cobro['periodo_etiqueta'],
            'menuUrlActiva' => 'pagos.php',
        ]);
    }

    public static function proceso(): void
    {
        requerir_login();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify((string) ($_POST['csrf_token'] ?? ''))) {
            flash('danger', 'No se pudo ejecutar el proceso de cobros.');
            redirect('pagos.php');
        }

        $resultado = cobros_proceso_ejecutar('manual');
        flash(!empty($resultado['ok']) ? 'success' : 'warning', (string) ($resultado['detalle'] ?? 'Proceso terminado.'));
        redirect('pagos.php');
    }

    public static function pagoArchivo(): void
    {
        requerir_login();
        require_once dirname(__DIR__) . '/Modelos/FacturaPagoModelo.php';
        $pago = cobro_pago_por_id((int) ($_GET['id'] ?? 0));
        $ruta = $pago !== null ? factura_pago_ruta_archivo($pago) : null;

        if ($ruta === null) {
            http_response_code(404);
            echo 'Comprobante no encontrado.';
            exit;
        }

        $nombre = basename((string) ($pago['archivo_original'] ?: $pago['archivo']));
        header('Content-Type: ' . factura_pago_mime($ruta));
        header('Content-Length: ' . (string) filesize($ruta));
        header('Content-Disposition: inline; filename="' . str_replace('"', '', $nombre) . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=0, must-revalidate');
        readfile($ruta);
        exit;
    }

    public static function constanciaEnlace(): void
    {
        $usuario = requerir_login();
        $enlace = url_absoluta('constancia_pago.php');
        $errores = [];
        $correo = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $accion = (string) ($_POST['accion'] ?? 'correo');

            if (!csrf_verify((string) ($_POST['csrf_token'] ?? ''))) {
                $errores['formulario'] = 'La sesión del formulario expiró. Inténtalo de nuevo.';
            } elseif ($accion === 'validar' || $accion === 'rechazar') {
                $id = (int) ($_POST['id'] ?? 0);
                $constancia = $id > 0 ? constancia_por_id($id) : null;
                if ($constancia === null) {
                    flash('warning', 'La constancia no existe.');
                } elseif ($accion === 'rechazar') {
                    constancia_rechazar($id);
                    flash('success', 'La constancia quedó rechazada. El cobro sigue pendiente.');
                } else {
                    try {
                        constancia_validar_pago($id);
                        cobro_generar_periodos(new DateTimeImmutable('today'));
                        flash('success', 'El pago quedó validado con la constancia del cliente.');
                    } catch (Throwable $e) {
                        error_log('Error al validar constancia: ' . $e->getMessage());
                        flash('danger', $e->getMessage());
                    }
                }
                redirect('cliente_constancia.php');
            } else {
                $correo = trim((string) ($_POST['correo'] ?? ''));
                if ($correo === '' || filter_var($correo, FILTER_VALIDATE_EMAIL) === false) {
                    $errores['correo'] = 'Ingresa un correo válido para enviar el enlace.';
                } else {
                    $texto = "Hola,\r\n"
                        . "Para enviar tu constancia de pago en Sayge Perú, usa este enlace:\r\n"
                        . $enlace . "\r\n"
                        . 'Sayge Perú';
                    $envio = correo_enviar($correo, 'Constancia de pago en Sayge Perú', $texto);

                    if (!empty($envio['ok'])) {
                        flash('success', 'El enlace de constancia se envió a ' . $correo . '.');
                        redirect('cliente_constancia.php');
                    }

                    $errores['formulario'] = 'No se pudo enviar el correo. Revisa la configuración de correo e inténtalo de nuevo.';
                }
            }
        }

        vista_panel('cobros/constancia_enlace', [
            'usuario' => $usuario,
            'enlace' => $enlace,
            'correo' => $correo,
            'errores' => $errores,
            'constancias' => constancia_listar(),
            'tituloPagina' => 'Constancia de pago',
            'subtituloPagina' => 'El cliente registra la constancia y tú validas el pago',
            'menuUrlActiva' => 'cliente_constancia.php',
        ]);
    }

    public static function constanciaPublica(): void
    {
        $errores = [];
        $enviado = false;
        $cliente = null;
        $cobros = [];
        $constancia = [
            'cobro_id' => '',
            'fecha_pago' => date('Y-m-d'),
            'monto' => '',
            'medio_pago' => 'transferencia',
            'nota' => '',
        ];

        $token = strtolower(trim((string) ($_GET['t'] ?? $_POST['t'] ?? $_SESSION['constancia_token'] ?? '')));
        $cobroEnlace = $token !== '' ? cobro_por_token($token) : null;
        if ($token !== '' && $cobroEnlace === null) {
            $errores['formulario'] = 'El enlace de pago no es válido.';
            $token = '';
            unset($_SESSION['constancia_token'], $_SESSION['constancia_cliente_id']);
        } elseif ($cobroEnlace !== null) {
            $_SESSION['constancia_token'] = $token;
            $_SESSION['constancia_cliente_id'] = (int) $cobroEnlace['cliente_id'];
        }

        $clienteId = (int) ($_SESSION['constancia_cliente_id'] ?? 0);
        if ($cobroEnlace !== null) {
            $cliente = cliente_por_id((int) $cobroEnlace['cliente_id']);
            if ($cobroEnlace['estado'] !== 'pagado' && cobro_saldo($cobroEnlace) > 0) {
                $cobros = [$cobroEnlace];
                $constancia['cobro_id'] = (string) $cobroEnlace['id'];
                $constancia['monto'] = number_format(cobro_saldo($cobroEnlace), 2, '.', '');
            }
        } elseif ($clienteId > 0) {
            $cliente = cliente_por_id($clienteId);
            if ($cliente === null) {
                unset($_SESSION['constancia_cliente_id']);
            } else {
                $cobros = constancia_cobros_abiertos($clienteId);
                if (count($cobros) === 1) {
                    $constancia['cobro_id'] = (string) $cobros[0]['id'];
                    $constancia['monto'] = number_format(cobro_saldo($cobros[0]), 2, '.', '');
                }
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $accion = (string) ($_POST['accion'] ?? '');

            if (trim((string) ($_POST['sitio_web'] ?? '')) !== '') {
                unset($_SESSION['constancia_cliente_id'], $_SESSION['constancia_token']);
                $_SESSION['constancia_publica'] = [
                    'errores' => [],
                    'enviado' => true,
                ];
            } elseif (!csrf_verify((string) ($_POST['csrf_token'] ?? ''))) {
                $_SESSION['constancia_publica'] = [
                    'errores' => ['formulario' => 'La sesión del formulario expiró. Inténtalo de nuevo.'],
                    'enviado' => false,
                ];
            } elseif ($accion === 'cambiar') {
                unset($_SESSION['constancia_cliente_id'], $_SESSION['constancia_token']);
                $_SESSION['constancia_publica'] = [
                    'errores' => [],
                    'enviado' => false,
                ];
            } elseif ($accion === 'buscar') {
                $ruc = preg_replace('/\s+/', '', trim((string) ($_POST['ruc'] ?? ''))) ?? '';
                if (!preg_match('/^\d{11}$/', $ruc)) {
                    $_SESSION['constancia_publica'] = [
                        'errores' => ['ruc' => 'El RUC debe tener 11 dígitos.'],
                        'enviado' => false,
                    ];
                } else {
                    $encontrado = cliente_por_ruc($ruc);
                    if ($encontrado === null) {
                        $_SESSION['constancia_publica'] = [
                            'errores' => ['ruc' => 'No hay un cliente registrado con ese RUC.'],
                            'enviado' => false,
                        ];
                    } else {
                        $_SESSION['constancia_cliente_id'] = (int) $encontrado['id'];
                        $_SESSION['constancia_publica'] = [
                            'errores' => [],
                            'enviado' => false,
                        ];
                    }
                }
            } elseif ($accion === 'enviar') {
                if ($cliente === null) {
                    $_SESSION['constancia_publica'] = [
                        'errores' => ['formulario' => 'Ingresa tu RUC para enviar la constancia.'],
                        'enviado' => false,
                    ];
                } else {
                    $datos = constancia_desde_post();
                    if ($cobroEnlace !== null) {
                        $datos['cobro_id'] = (string) $cobroEnlace['id'];
                    }
                    $archivo = $_FILES['comprobante'] ?? null;
                    $erroresEnvio = constancia_validar($datos, $cliente, is_array($archivo) ? $archivo : null);

                    if ($erroresEnvio === []) {
                        try {
                            constancia_guardar($cliente, $datos, $archivo);
                            unset($_SESSION['constancia_cliente_id'], $_SESSION['constancia_token']);
                            $_SESSION['constancia_publica'] = [
                                'errores' => [],
                                'enviado' => true,
                            ];
                        } catch (Throwable $e) {
                            error_log('Error al guardar constancia de pago: ' . $e->getMessage());
                            $_SESSION['constancia_publica'] = [
                                'errores' => ['formulario' => 'No se pudo guardar la constancia. Inténtalo de nuevo.'],
                                'enviado' => false,
                            ];
                        }
                    } else {
                        $_SESSION['constancia_publica'] = [
                            'errores' => $erroresEnvio,
                            'enviado' => false,
                        ];
                    }
                }
            }

            $destino = 'constancia_pago.php';
            if ($token !== '' && empty($_SESSION['constancia_publica']['enviado'])) {
                $destino .= '?t=' . rawurlencode($token);
            }
            redirect($destino);
        }

        if (isset($_SESSION['constancia_publica']) && is_array($_SESSION['constancia_publica'])) {
            $estado = $_SESSION['constancia_publica'];
            unset($_SESSION['constancia_publica']);
            $errores = is_array($estado['errores'] ?? null) ? $estado['errores'] : [];
            $enviado = !empty($estado['enviado']);
        }

        if ($enviado) {
            $cliente = null;
            $cobros = [];
            $token = '';
            $cobroEnlace = null;
        }

        vista('cobros/constancia_publica', [
            'cliente' => $cliente,
            'cobros' => $cobros,
            'constancia' => $constancia,
            'errores' => $errores,
            'enviado' => $enviado,
            'token' => $token,
            'identificado' => $cobroEnlace !== null,
        ]);
    }

    public static function constanciaArchivo(): void
    {
        requerir_login();
        $constancia = constancia_por_id((int) ($_GET['id'] ?? 0));
        $ruta = $constancia !== null ? factura_pago_ruta_archivo($constancia) : null;

        if ($ruta === null) {
            http_response_code(404);
            echo 'Constancia no encontrada.';
            exit;
        }

        $nombre = basename((string) ($constancia['archivo_original'] ?: $constancia['archivo']));
        header('Content-Type: ' . factura_pago_mime($ruta));
        header('Content-Length: ' . (string) filesize($ruta));
        header('Content-Disposition: inline; filename="' . str_replace('"', '', $nombre) . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=0, must-revalidate');
        readfile($ruta);
        exit;
    }
}
