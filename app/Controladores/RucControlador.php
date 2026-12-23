<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/auth.php';
require_once dirname(__DIR__) . '/Servicios/ConsultaRucServicio.php';

final class RucControlador
{
    public static function consultar(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        if (usuario_actual() === null) {
            http_response_code(401);
            echo json_encode(['ok' => false, 'mensaje' => 'Debes iniciar sesión.'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $consulta = consultar_ruc_publico((string) ($_GET['numero'] ?? ''));

        if (!($consulta['ok'] ?? false)) {
            http_response_code(422);
        }

        echo json_encode($consulta, JSON_UNESCAPED_UNICODE);
    }
}
