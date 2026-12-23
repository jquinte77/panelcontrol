<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/auth.php';
require_once dirname(__DIR__) . '/Modelos/FacturaModelo.php';
require_once dirname(__DIR__) . '/Modelos/PlanModelo.php';
require_once dirname(__DIR__) . '/Servicios/CobrosProcesoServicio.php';

final class DashboardControlador
{
    public static function mostrar(): void
    {
        $usuario = requerir_login();

        try {
            cobros_proceso_si_toca('panel');
        } catch (Throwable $e) {
            error_log('No se pudo ejecutar el proceso de cobros: ' . $e->getMessage());
        }

        try {
            $totalClientes = (int) db()->query('SELECT COUNT(*) FROM clientes')->fetchColumn();
            $stmtFacturas = db()->prepare('SELECT COUNT(*) FROM facturas WHERE emisor_ruc = :emisor');
            $stmtFacturas->execute(['emisor' => factura_ruc_emisor()]);
            $totalFacturas = (int) $stmtFacturas->fetchColumn();
            $totalPlanesActivos = plan_contar_activos();
            $totalCobrosAbiertos = cobro_contar_abiertos();
        } catch (Throwable $e) {
            error_log('No se pudo cargar el dashboard: ' . $e->getMessage());
            http_response_code(500);
            echo 'No se pudo cargar el panel. Faltan tablas en la base de datos del hosting: clientes, facturas, planes_cobro, cobros u opcionesmenu.';
            return;
        }

        try {
            vista_panel('dashboard', [
                'usuario' => $usuario,
                'tituloPagina' => 'Dashboard',
                'subtituloPagina' => 'Resumen de clientes y pagos recurrentes',
                'totalClientes' => $totalClientes,
                'totalFacturas' => $totalFacturas,
                'totalPlanesActivos' => $totalPlanesActivos,
                'totalCobrosAbiertos' => $totalCobrosAbiertos,
            ]);
        } catch (Throwable $e) {
            error_log('No se pudo mostrar el dashboard: ' . $e->getMessage());
            http_response_code(500);
            echo 'No se pudo mostrar el panel. Revisa que exista la tabla opcionesmenu y los archivos de vistas en el hosting.';
        }
    }
}
