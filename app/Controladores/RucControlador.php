<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/auth.php';
require_once dirname(__DIR__) . '/Servicios/ConsultaRucServicio.php';

final class RucControlador
{
    public static function consultar(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $consulta = consultar_ruc_publico((string) ($_GET['numero'] ?? ''));

        if (!($consulta['ok'] ?? false)) {
            http_response_code(422);
        }

        echo json_encode($consulta, JSON_UNESCAPED_UNICODE);
    }
}
