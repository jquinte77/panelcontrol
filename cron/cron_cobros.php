<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo 'Este proceso automático solo se ejecuta por consola o desde el panel.';
    exit;
}

require_once dirname(__DIR__) . '/app/Servicios/CobrosProcesoServicio.php';

$resultado = cobros_proceso_ejecutar('cron');
echo ($resultado['detalle'] ?? 'Proceso terminado.') . PHP_EOL;
exit(!empty($resultado['ok']) ? 0 : 1);
