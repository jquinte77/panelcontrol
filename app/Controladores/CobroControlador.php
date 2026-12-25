<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/auth.php';
require_once dirname(__DIR__) . '/Servicios/CobrosProcesoServicio.php';

final class CobroControlador
{
    public static function listado(): void
    {
        $usuario = requerir_login();
        cobros_proceso_si_toca('panel');
        $filtros = filtros_listado_tomar('cobros', 'pagos.php', ['q', 'estado'], [
            'q' => '',
            'estado' => '',
        ]);
        $busqueda = $filtros['q'];
        $estado = $filtros['estado'];

        vista_panel('cobros/listado', [
            'usuario' => $usuario,
            'tituloPagina' => 'Pagos recurrentes',
            'subtituloPagina' => 'Cobros del periodo, avisos por correo y pagos',
            'busqueda' => $busqueda,
            'estado' => $estado,
            'cobros' => cobro_listar($busqueda, $estado),
            'ultimoProceso' => cobro_ultimo_proceso(),
        ]);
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
            } elseif ($accion === 'pago') {
                $pago = cobro_pago_desde_post();
                $errores = cobro_pago_validar($pago, $cobro);

                if ($errores === []) {
                    cobro_pago_guardar($cobro, $pago);
                    flash('success', 'Pago registrado.');
                    redirect('cobro_ver.php?id=' . $id);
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
}
