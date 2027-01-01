<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/Controladores/AuthControlador.php';
require_once __DIR__ . '/Controladores/DashboardControlador.php';
require_once __DIR__ . '/Controladores/ClienteControlador.php';
require_once __DIR__ . '/Controladores/PlanControlador.php';
require_once __DIR__ . '/Controladores/FacturaControlador.php';
require_once __DIR__ . '/Controladores/CobroControlador.php';
require_once __DIR__ . '/Controladores/RucControlador.php';
require_once __DIR__ . '/Controladores/MantenimientoControlador.php';
require_once __DIR__ . '/Controladores/EstadoCuentaControlador.php';
require_once __DIR__ . '/Controladores/ResumenBancoControlador.php';

$assetSolicitado = ruta_asset_solicitada();
if ($assetSolicitado !== null) {
    servir_asset($assetSolicitado);
}

function ruta_solicitada(): string
{
    $rutaPost = trim((string) ($_POST['ruta'] ?? ''));
    if ($rutaPost !== '') {
        return basename($rutaPost);
    }

    $rutaQuery = trim((string) ($_GET['ruta'] ?? ''));
    if ($rutaQuery !== '') {
        return basename($rutaQuery);
    }

    $pathInfo = trim((string) ($_SERVER['PATH_INFO'] ?? $_SERVER['ORIG_PATH_INFO'] ?? ''), '/');
    if ($pathInfo !== '') {
        return basename($pathInfo);
    }

    $uri = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?? '/';
    $scriptDir = str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '')));
    $base = preg_replace('#/public$#', '', $scriptDir) ?: '';

    if ($base !== '' && str_starts_with($uri, $base)) {
        $uri = substr($uri, strlen($base));
    }

    $uri = trim(str_replace('\\', '/', $uri), '/');

    if ($uri === '' || $uri === 'index.php' || $uri === 'public' || $uri === 'public/index.php') {
        return 'index.php';
    }

    return basename($uri);
}

$ruta = ruta_solicitada();
$GLOBALS['rutaActual'] = $ruta;

$mapa = [
    'index.php' => [DashboardControlador::class, 'mostrar'],
    'login.php' => [AuthControlador::class, 'login'],
    'logout.php' => [AuthControlador::class, 'logout'],
    'cambiar_password.php' => [AuthControlador::class, 'cambiarPassword'],
    'clientes.php' => [ClienteControlador::class, 'listado'],
    'cliente_form.php' => [ClienteControlador::class, 'formulario'],
    'cliente_ver.php' => [ClienteControlador::class, 'ver'],
    'cliente_eliminar.php' => [ClienteControlador::class, 'eliminar'],
    'cliente_alta.php' => [ClienteControlador::class, 'altaEnlace'],
    'alta_cliente.php' => [ClienteControlador::class, 'altaPublica'],
    'cliente_contacto.php' => [ClienteControlador::class, 'contactoEnlace'],
    'actualizar_contacto.php' => [ClienteControlador::class, 'contactoPublico'],
    'consultar_ruc.php' => [RucControlador::class, 'consultar'],
    'planes.php' => [PlanControlador::class, 'listado'],
    'plan_form.php' => [PlanControlador::class, 'formulario'],
    'plan_ver.php' => [PlanControlador::class, 'ver'],
    'facturas.php' => [FacturaControlador::class, 'listado'],
    'factura_ver.php' => [FacturaControlador::class, 'ver'],
    'factura_items.php' => [FacturaControlador::class, 'items'],
    'factura_pdf_enlace.php' => [FacturaControlador::class, 'pdfEnlace'],
    'factura_pdf_archivo.php' => [FacturaControlador::class, 'pdfArchivo'],
    'factura_pdf.php' => [FacturaControlador::class, 'pdfPublico'],
    'factura_pago.php' => [FacturaControlador::class, 'pago'],
    'factura_pagos.php' => [FacturaControlador::class, 'pagos'],
    'factura_pago_nuevo.php' => [FacturaControlador::class, 'pagoNuevo'],
    'factura_pago_pendiente.php' => [FacturaControlador::class, 'pagoPendiente'],
    'factura_pago_eliminar.php' => [FacturaControlador::class, 'pagoEliminar'],
    'factura_pago_archivo.php' => [FacturaControlador::class, 'pagoArchivo'],
    'pagos.php' => [CobroControlador::class, 'listado'],
    'cobro_ver.php' => [CobroControlador::class, 'ver'],
    'cobro_eliminar.php' => [CobroControlador::class, 'eliminar'],
    'cobro_pago_archivo.php' => [CobroControlador::class, 'pagoArchivo'],
    'cliente_constancia.php' => [CobroControlador::class, 'constanciaEnlace'],
    'constancia_pago.php' => [CobroControlador::class, 'constanciaPublica'],
    'constancia_archivo.php' => [CobroControlador::class, 'constanciaArchivo'],
    'proceso_cobros.php' => [CobroControlador::class, 'proceso'],
    'backup_bd.php' => [MantenimientoControlador::class, 'backupBd'],
    'backup_uploads.php' => [MantenimientoControlador::class, 'backupUploads'],
    'backup_descargar.php' => [MantenimientoControlador::class, 'descargar'],
    'estado_cuenta.php' => [EstadoCuentaControlador::class, 'listado'],
    'estado_cuenta_ver.php' => [EstadoCuentaControlador::class, 'ver'],
    'estado_cuenta_eliminar.php' => [EstadoCuentaControlador::class, 'eliminar'],
    'estado_cuenta_archivo.php' => [EstadoCuentaControlador::class, 'archivo'],
    'resumen_banco.php' => [ResumenBancoControlador::class, 'listado'],
    'resumen_banco_ver.php' => [ResumenBancoControlador::class, 'ver'],
    'resumen_banco_relacionar.php' => [ResumenBancoControlador::class, 'relacionar'],
    'resumen_banco_relacion_guardar.php' => [ResumenBancoControlador::class, 'relacionGuardar'],
    'resumen_banco_relacion_quitar.php' => [ResumenBancoControlador::class, 'relacionQuitar'],
    'resumen_banco_eliminar.php' => [ResumenBancoControlador::class, 'eliminar'],
    'resumen_banco_archivo.php' => [ResumenBancoControlador::class, 'archivo'],
];

if (!isset($mapa[$ruta])) {
    http_response_code(404);
    echo 'Página no encontrada.';
    exit;
}

[$clase, $metodo] = $mapa[$ruta];
$clase::$metodo();
