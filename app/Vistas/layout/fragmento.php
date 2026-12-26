<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/Modelos/MenuModelo.php';

$urlActual = $menuUrlActiva ?? menu_url_actual();
$tituloPagina = $tituloPagina ?? 'Panel de control';
$subtituloPagina = $subtituloPagina ?? '';
$flash = flash_tomar();

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('X-Panel-Title: ' . rawurlencode($tituloPagina));
header('X-Panel-Menu: ' . rawurlencode($urlActual));
?>
<div id="fragmentoPanel" data-titulo="<?= e($tituloPagina) ?>" data-menu="<?= e($urlActual) ?>">
            <div class="app-content-header">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-sm-6">
                            <h3 class="mb-0"><?= e($tituloPagina) ?></h3>
                            <?php if ($subtituloPagina !== ''): ?>
                                <p class="text-secondary mb-0 d-none d-md-block"><?= e($subtituloPagina) ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="col-sm-6">
                            <ol class="breadcrumb float-sm-end">
                                <li class="breadcrumb-item"><a href="<?= e(url_app('index.php')) ?>">Inicio</a></li>
                                <li class="breadcrumb-item active" aria-current="page"><?= e($tituloPagina) ?></li>
                            </ol>
                        </div>
                    </div>
                </div>
            </div>

            <div class="app-content">
                <div class="container-fluid">
                    <?php if (is_array($flash)): ?>
                        <?php $detalleFlash = is_array($flash['detalle'] ?? null) ? $flash['detalle'] : []; ?>
                        <div class="alert alert-<?= e($flash['tipo'] === 'error' ? 'danger' : $flash['tipo']) ?> alert-dismissible fade show py-1 alerta-carga" role="alert">
                            <div class="alerta-carga-linea">
                                <div class="alerta-carga-resumen"><?= e($flash['mensaje']) ?></div>
                                <?php if ($detalleFlash !== []): ?>
                                    <button
                                        type="button"
                                        class="btn btn-outline-secondary btn-sm alerta-carga-ampliar"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#detalleCargaFlash"
                                        aria-expanded="false"
                                        aria-controls="detalleCargaFlash"
                                    >
                                        Ver detalle
                                    </button>
                                <?php endif; ?>
                            </div>
                            <?php if ($detalleFlash !== []): ?>
                                <div class="collapse" id="detalleCargaFlash">
                                    <ul class="alerta-carga-detalle mb-0">
                                        <?php foreach ($detalleFlash as $lineaDetalle): ?>
                                            <li><?= e((string) $lineaDetalle) ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                        </div>
                    <?php endif; ?>
