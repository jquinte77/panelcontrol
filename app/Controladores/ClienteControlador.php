<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/auth.php';
require_once dirname(__DIR__) . '/Modelos/ClienteModelo.php';
require_once dirname(__DIR__) . '/Modelos/PlanModelo.php';
require_once dirname(__DIR__) . '/Modelos/CobroModelo.php';
require_once dirname(__DIR__) . '/Servicios/CorreoServicio.php';

final class ClienteControlador
{
    public static function listado(): void
    {
        $usuario = requerir_login();
        $ajax = es_peticion_ajax();
        $filtros = filtros_listado_tomar('clientes', 'clientes.php', ['q'], ['q' => ''], !$ajax);
        $busqueda = $filtros['q'];
        $clientes = cliente_listar($busqueda);

        if ($ajax) {
            $filas = [];
            foreach ($clientes as $cliente) {
                $filas[] = [
                    'id' => (int) $cliente['id'],
                    'ruc' => (string) $cliente['ruc'],
                    'razon_social' => (string) $cliente['razon_social'],
                    'telefono' => (string) ($cliente['telefono'] ?: '—'),
                    'correo' => (string) ($cliente['correo'] ?: '—'),
                    'url_ver' => url_app('cliente_ver.php?id=' . (int) $cliente['id']),
                    'url_editar' => url_app('cliente_form.php?id=' . (int) $cliente['id']),
                ];
            }

            json_respuesta([
                'ok' => true,
                'cantidad' => texto_cantidad_registros(count($clientes)),
                'vacio' => $busqueda === '' ? 'Aún no hay clientes registrados.' : 'No hay clientes que coincidan con la búsqueda.',
                'mostrar_limpiar' => $busqueda !== '',
                'clientes' => $filas,
            ]);
        }

        vista_panel('clientes/listado', [
            'usuario' => $usuario,
            'tituloPagina' => 'Listado de clientes',
            'subtituloPagina' => 'Consulta, registra, edita y elimina clientes',
            'busqueda' => $busqueda,
            'clientes' => $clientes,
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

    public static function altaPublica(): void
    {
        $cliente = cliente_vacio();
        $errores = [];
        $registrado = false;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (trim((string) ($_POST['sitio_web'] ?? '')) !== '') {
                $_SESSION['alta_publica'] = [
                    'cliente' => cliente_vacio(),
                    'errores' => [],
                    'registrado' => true,
                ];
            } elseif (!csrf_verify((string) ($_POST['csrf_token'] ?? ''))) {
                $_SESSION['alta_publica'] = [
                    'cliente' => cliente_vacio(),
                    'errores' => ['formulario' => 'La sesión del formulario expiró. Inténtalo de nuevo.'],
                    'registrado' => false,
                ];
            } else {
                $enviado = cliente_desde_post();
                $errores = cliente_validar($enviado, null, true);

                if ($errores === []) {
                    cliente_guardar($enviado);
                    $_SESSION['alta_publica'] = [
                        'cliente' => cliente_vacio(),
                        'errores' => [],
                        'registrado' => true,
                    ];
                } else {
                    $_SESSION['alta_publica'] = [
                        'cliente' => cliente_vacio(),
                        'errores' => $errores,
                        'registrado' => false,
                    ];
                }
            }

            redirect('alta_cliente.php');
        }

        if (isset($_SESSION['alta_publica']) && is_array($_SESSION['alta_publica'])) {
            $estado = $_SESSION['alta_publica'];
            unset($_SESSION['alta_publica']);
            $errores = is_array($estado['errores'] ?? null) ? $estado['errores'] : [];
            $registrado = !empty($estado['registrado']);
        }

        vista('clientes/alta_publica', [
            'cliente' => $cliente,
            'errores' => $errores,
            'registrado' => $registrado,
        ]);
    }

    public static function altaEnlace(): void
    {
        $usuario = requerir_login();
        $enlace = url_absoluta('alta_cliente.php');
        $errores = [];
        $correo = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $correo = trim((string) ($_POST['correo'] ?? ''));

            if (!csrf_verify((string) ($_POST['csrf_token'] ?? ''))) {
                $errores['formulario'] = 'La sesión del formulario expiró. Inténtalo de nuevo.';
            } elseif ($correo === '' || filter_var($correo, FILTER_VALIDATE_EMAIL) === false) {
                $errores['correo'] = 'Ingresa un correo válido para enviar el enlace.';
            } else {
                $texto = "Hola,\r\n"
                    . "Para darte de alta en Sayge Perú, completa tus datos en este enlace:\r\n"
                    . $enlace . "\r\n"
                    . 'Sayge Perú';
                $envio = correo_enviar($correo, 'Alta de cliente en Sayge Perú', $texto);

                if (!empty($envio['ok'])) {
                    flash('success', 'El enlace de alta se envió a ' . $correo . '.');
                    redirect('cliente_alta.php');
                }

                $errores['formulario'] = 'No se pudo enviar el correo. Revisa la configuración de correo e inténtalo de nuevo.';
            }
        }

        vista_panel('clientes/alta_enlace', [
            'usuario' => $usuario,
            'enlace' => $enlace,
            'correo' => $correo,
            'errores' => $errores,
            'tituloPagina' => 'Alta de clientes',
            'subtituloPagina' => 'Copia o envía el enlace por correo o WhatsApp',
            'menuUrlActiva' => 'cliente_alta.php',
        ]);
    }

    public static function contactoPublico(): void
    {
        $cliente = cliente_vacio();
        $errores = [];
        $actualizado = false;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (trim((string) ($_POST['sitio_web'] ?? '')) !== '') {
                $_SESSION['contacto_publico'] = [
                    'errores' => [],
                    'actualizado' => true,
                ];
            } elseif (!csrf_verify((string) ($_POST['csrf_token'] ?? ''))) {
                $_SESSION['contacto_publico'] = [
                    'errores' => ['formulario' => 'La sesión del formulario expiró. Inténtalo de nuevo.'],
                    'actualizado' => false,
                ];
            } else {
                $enviado = cliente_desde_post();
                $errores = cliente_validar_contacto($enviado);

                if ($errores === []) {
                    cliente_actualizar_contacto($enviado['ruc'], $enviado['telefono'], $enviado['correo']);
                    $_SESSION['contacto_publico'] = [
                        'errores' => [],
                        'actualizado' => true,
                    ];
                } else {
                    $_SESSION['contacto_publico'] = [
                        'errores' => $errores,
                        'actualizado' => false,
                    ];
                }
            }

            redirect('actualizar_contacto.php');
        }

        if (isset($_SESSION['contacto_publico']) && is_array($_SESSION['contacto_publico'])) {
            $estado = $_SESSION['contacto_publico'];
            unset($_SESSION['contacto_publico']);
            $errores = is_array($estado['errores'] ?? null) ? $estado['errores'] : [];
            $actualizado = !empty($estado['actualizado']);
        }

        vista('clientes/contacto_publico', [
            'cliente' => $cliente,
            'errores' => $errores,
            'actualizado' => $actualizado,
        ]);
    }

    public static function contactoEnlace(): void
    {
        $usuario = requerir_login();
        $enlace = url_absoluta('actualizar_contacto.php');
        $errores = [];
        $correo = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $correo = trim((string) ($_POST['correo'] ?? ''));

            if (!csrf_verify((string) ($_POST['csrf_token'] ?? ''))) {
                $errores['formulario'] = 'La sesión del formulario expiró. Inténtalo de nuevo.';
            } elseif ($correo === '' || filter_var($correo, FILTER_VALIDATE_EMAIL) === false) {
                $errores['correo'] = 'Ingresa un correo válido para enviar el enlace.';
            } else {
                $texto = "Hola,\r\n"
                    . "Para actualizar tu teléfono y correo en Sayge Perú, completa tus datos en este enlace:\r\n"
                    . $enlace . "\r\n"
                    . 'Sayge Perú';
                $envio = correo_enviar($correo, 'Actualizar teléfono y correo en Sayge Perú', $texto);

                if (!empty($envio['ok'])) {
                    flash('success', 'El enlace de actualización se envió a ' . $correo . '.');
                    redirect('cliente_contacto.php');
                }

                $errores['formulario'] = 'No se pudo enviar el correo. Revisa la configuración de correo e inténtalo de nuevo.';
            }
        }

        vista_panel('clientes/contacto_enlace', [
            'usuario' => $usuario,
            'enlace' => $enlace,
            'correo' => $correo,
            'errores' => $errores,
            'tituloPagina' => 'Actualizar contacto',
            'subtituloPagina' => 'Copia o envía el enlace por correo o WhatsApp',
            'menuUrlActiva' => 'cliente_contacto.php',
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
