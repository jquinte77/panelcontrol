<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/auth.php';
require_once dirname(__DIR__) . '/Modelos/PlanModelo.php';
require_once dirname(__DIR__) . '/Modelos/CobroModelo.php';

final class PlanControlador
{
    public static function listado(): void
    {
        $usuario = requerir_login();
        $ajax = es_peticion_ajax();
        $filtros = filtros_listado_tomar('planes', 'planes.php', ['q', 'estado'], [
            'q' => '',
            'estado' => '',
        ], !$ajax);
        $busqueda = $filtros['q'];
        $estado = $filtros['estado'];
        $planes = plan_listar($busqueda, $estado);

        if ($ajax) {
            $filas = [];
            foreach ($planes as $plan) {
                $filas[] = [
                    'id' => (int) $plan['id'],
                    'cliente_id' => (int) $plan['cliente_id'],
                    'razon_social' => (string) $plan['razon_social'],
                    'concepto' => (string) $plan['concepto'],
                    'monto' => plan_formato_monto((string) $plan['monto'], (string) $plan['moneda']),
                    'periodicidad' => plan_etiqueta_periodicidad((string) $plan['periodicidad']),
                    'vence' => 'Día ' . (int) $plan['dia_vencimiento'],
                    'inicio' => formato_fecha((string) $plan['fecha_inicio']),
                    'aviso' => (int) $plan['dias_aviso'] . ' días',
                    'estado' => plan_etiqueta_estado((string) $plan['estado']),
                    'clase_estado' => plan_clase_estado((string) $plan['estado']),
                    'url_cliente' => url_app('cliente_ver.php?id=' . (int) $plan['cliente_id']),
                    'url_ver' => url_app('plan_ver.php?id=' . (int) $plan['id']),
                    'url_editar' => url_app('plan_form.php?id=' . (int) $plan['id']),
                ];
            }

            json_respuesta([
                'ok' => true,
                'cantidad' => texto_cantidad_registros(count($planes)),
                'vacio' => ($busqueda === '' && $estado === '') ? 'Aún no hay planes de cobro registrados.' : 'No hay planes que coincidan con la búsqueda.',
                'mostrar_limpiar' => $busqueda !== '' || $estado !== '',
                'planes' => $filas,
            ]);
        }

        vista_panel('planes/listado', [
            'usuario' => $usuario,
            'tituloPagina' => 'Planes de cobro',
            'subtituloPagina' => 'Registra el plan de cada cliente antes de generar un cobro',
            'busqueda' => $busqueda,
            'estado' => $estado,
            'planes' => $planes,
        ]);
    }

    public static function formulario(): void
    {
        $usuario = requerir_login();
        $id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        $editando = $id > 0;
        $clientePreseleccionado = (int) ($_GET['cliente_id'] ?? 0);
        $plan = $editando ? plan_por_id($id) : plan_vacio($clientePreseleccionado);

        if ($editando && $plan === null) {
            flash('warning', 'El plan que intentas editar no existe.');
            redirect('planes.php');
        }

        $errores = [];
        $clientes = cliente_listar();

        if ($clientes === []) {
            flash('warning', 'Primero registra un cliente para crear su plan de cobro.');
            redirect('cliente_form.php');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_verify((string) ($_POST['csrf_token'] ?? ''))) {
                $errores['formulario'] = 'La sesión del formulario expiró. Inténtalo de nuevo.';
            } else {
                $enviado = plan_desde_post();
                $plan = array_merge($plan ?? plan_vacio(), $enviado);
                $errores = plan_validar($enviado, $editando ? $id : null);

                if ($errores === []) {
                    plan_guardar($enviado, $editando ? $id : null);
                    $nuevoId = $editando ? $id : (int) db()->lastInsertId();
                    flash('success', $editando ? 'Plan de cobro actualizado.' : 'Plan de cobro registrado.');
                    redirect('plan_ver.php?id=' . $nuevoId);
                }
            }
        }

        vista_panel('planes/form', [
            'usuario' => $usuario,
            'plan' => $plan,
            'clientes' => $clientes,
            'errores' => $errores,
            'tituloPagina' => $editando ? 'Editar plan de cobro' : 'Nuevo plan de cobro',
            'subtituloPagina' => $editando
                ? 'Actualiza el plan de ' . (string) ($plan['razon_social'] ?? '')
                : 'Define cliente, concepto, monto, periodicidad y aviso',
            'menuUrlActiva' => $editando ? 'planes.php' : 'plan_form.php',
            'accion' => $editando ? 'plan_form.php?id=' . $id : 'plan_form.php',
        ]);
    }

    public static function ver(): void
    {
        $usuario = requerir_login();
        $id = (int) ($_GET['id'] ?? 0);
        $plan = $id > 0 ? plan_por_id($id) : null;

        if ($plan === null) {
            flash('warning', 'El plan de cobro no existe.');
            redirect('planes.php');
        }

        vista_panel('planes/ver', [
            'usuario' => $usuario,
            'plan' => $plan,
            'tituloPagina' => $plan['concepto'],
            'subtituloPagina' => 'Plan de cobro de ' . $plan['razon_social'],
            'menuUrlActiva' => 'planes.php',
            'cobrosPlan' => cobro_listar_por_plan((int) $plan['id']),
        ]);
    }
}
