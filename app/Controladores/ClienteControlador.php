<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/auth.php';
require_once dirname(__DIR__) . '/Modelos/ClienteModelo.php';
require_once dirname(__DIR__) . '/Modelos/PlanModelo.php';
require_once dirname(__DIR__) . '/Modelos/CobroModelo.php';

final class ClienteControlador
{
    public static function listado(): void
    {
        $usuario = requerir_login();
        $filtros = filtros_listado_tomar('clientes', 'clientes.php', ['q'], ['q' => '']);
        $busqueda = $filtros['q'];

        vista_panel('clientes/listado', [
            'usuario' => $usuario,
            'tituloPagina' => 'Listado de clientes',
            'subtituloPagina' => 'Consulta, registra, edita y elimina clientes',
            'busqueda' => $busqueda,
            'clientes' => cliente_listar($busqueda),
        ]);
    }

    public static function formulario(): void
    {
        $usuario = requerir_login();
        $id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        $editando = $id > 0;
        $cliente = $editando ? cliente_por_id($id) : cliente_vacio();

        if ($editando && $cliente === null) {
            flash('warning', 'El cliente que intentas editar no existe.');
            redirect('clientes.php');
        }

        $errores = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_verify((string) ($_POST['csrf_token'] ?? ''))) {
                $errores['formulario'] = 'La sesión del formulario expiró. Inténtalo de nuevo.';
            } else {
                $enviado = cliente_desde_post();
                $cliente = array_merge($cliente ?? cliente_vacio(), $enviado);
                $errores = cliente_validar($enviado, $editando ? $id : null);

                if ($errores === []) {
                    cliente_guardar($enviado, $editando ? $id : null);
                    $nuevoId = $editando ? $id : (int) db()->lastInsertId();
                    flash('success', $editando ? 'Cliente actualizado.' : 'Cliente registrado.');
                    redirect('cliente_ver.php?id=' . $nuevoId);
                }
            }
        }

        vista_panel('clientes/form', [
            'usuario' => $usuario,
            'cliente' => $cliente,
            'errores' => $errores,
            'tituloPagina' => $editando ? 'Editar cliente' : 'Nuevo cliente',
            'subtituloPagina' => $editando
                ? 'Actualiza los datos de ' . $cliente['razon_social']
                : 'Registra un cliente con su RUC y datos de contacto',
            'menuUrlActiva' => $editando ? 'clientes.php' : 'cliente_form.php',
            'accion' => $editando ? 'cliente_form.php?id=' . $id : 'cliente_form.php',
        ]);
    }

    public static function ver(): void
    {
        $usuario = requerir_login();
        $id = (int) ($_GET['id'] ?? 0);
        $cliente = $id > 0 ? cliente_por_id($id) : null;

        if ($cliente === null) {
            flash('warning', 'El cliente no existe.');
            redirect('clientes.php');
        }

        vista_panel('clientes/ver', [
            'usuario' => $usuario,
            'cliente' => $cliente,
            'tituloPagina' => $cliente['razon_social'],
            'subtituloPagina' => 'Ficha del cliente',
            'menuUrlActiva' => 'clientes.php',
            'planesCliente' => plan_listar_por_cliente((int) $cliente['id']),
            'cobrosCliente' => cobro_listar_por_cliente((int) $cliente['id']),
        ]);
    }

    public static function eliminar(): void
    {
        requerir_login();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify((string) ($_POST['csrf_token'] ?? ''))) {
            flash('danger', 'No se pudo confirmar la eliminación.');
            redirect('clientes.php');
        }

        $id = (int) ($_POST['id'] ?? 0);
        $cliente = $id > 0 ? cliente_por_id($id) : null;

        if ($cliente === null) {
            flash('warning', 'El cliente ya no existe.');
            redirect('clientes.php');
        }

        if (plan_cliente_tiene_planes($id) || cobro_cliente_tiene_cobros($id)) {
            flash('warning', 'No se puede eliminar a ' . $cliente['razon_social'] . ' porque tiene planes o cobros. Cancela o edita esos planes primero.');
            redirect('cliente_ver.php?id=' . $id);
        }

        cliente_eliminar($id);
        flash('success', 'Se eliminó a ' . $cliente['razon_social'] . '.');
        redirect('clientes.php');
    }
}
