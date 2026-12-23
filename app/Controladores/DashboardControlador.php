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
        cobros_proceso_si_toca('panel');

        $totalClientes = (int) db()->query('SELECT COUNT(*) FROM clientes')->fetchColumn();
        $stmtFacturas = db()->prepare('SELECT COUNT(*) FROM facturas WHERE emisor_ruc = :emisor');
        $stmtFacturas->execute(['emisor' => factura_ruc_emisor()]);

        vista_panel('dashboard', [
            'usuario' => $usuario,
            'tituloPagina' => 'Dashboard',
            'subtituloPagina' => 'Resumen de clientes y pagos recurrentes',
            'totalClientes' => $totalClientes,
            'totalFacturas' => (int) $stmtFacturas->fetchColumn(),
            'totalPlanesActivos' => plan_contar_activos(),
            'totalCobrosAbiertos' => cobro_contar_abiertos(),
        ]);
    }
}
