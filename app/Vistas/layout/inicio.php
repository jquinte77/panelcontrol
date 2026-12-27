<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/Modelos/MenuModelo.php';

$menu = menu_sidebar();
$urlActual = $menuUrlActiva ?? menu_url_actual();
$tituloPagina = $tituloPagina ?? 'Panel de control';
$subtituloPagina = $subtituloPagina ?? '';
$flash = flash_tomar();
?>
<!doctype html>
<html lang="es">
<head>
    <title><?= e($tituloPagina) ?> | Panel de control</title>
    <?php require __DIR__ . '/head.php'; ?>
</head>
<body class="layout-fixed sidebar-expand-lg sidebar-collapse bg-body-tertiary vista-compacta">
    <div id="estadoEspera" class="estado-espera" hidden>
        <div class="estado-espera-caja" role="status" aria-live="assertive">
            <div class="spinner-border text-light" aria-hidden="true"></div>
            <p class="mb-0">Procesando, espera un momento...</p>
        </div>
    </div>
    <div class="app-wrapper">
        <nav class="app-header navbar navbar-expand bg-body">
            <div class="container-fluid">
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link" data-lte-toggle="sidebar" href="#" role="button" aria-label="Mostrar u ocultar menú">
                            <i class="bi bi-list"></i>
                        </a>
                    </li>
                    <li class="nav-item d-none d-md-block">
                        <a href="<?= e(url_app('index.php')) ?>" class="nav-link">
                            <i class="bi bi-speedometer2 me-1" aria-hidden="true"></i>
                            Dashboard
                        </a>
                    </li>
                </ul>

                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="#" data-lte-toggle="fullscreen" aria-label="Pantalla completa">
                            <i data-lte-icon="maximize" class="bi bi-arrows-fullscreen"></i>
                            <i data-lte-icon="minimize" class="bi bi-fullscreen-exit d-none"></i>
                        </a>
                    </li>
                    <li class="nav-item dropdown">
                        <button
                            class="btn btn-link nav-link py-2 px-0 px-lg-2 dropdown-toggle d-flex align-items-center"
                            id="bd-theme"
                            type="button"
                            aria-expanded="false"
                            data-bs-toggle="dropdown"
                            data-bs-display="static"
                            aria-label="Cambiar tema"
                        >
                            <span class="theme-icon-active">
                                <i class="bi bi-circle-half"></i>
                            </span>
                            <span class="d-none d-lg-inline ms-2">Tema</span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="bd-theme">
                            <li>
                                <button type="button" class="dropdown-item d-flex align-items-center" data-bs-theme-value="light">
                                    <i class="bi bi-sun-fill me-2"></i>
                                    Claro
                                    <i class="bi bi-check-lg ms-auto d-none"></i>
                                </button>
                            </li>
                            <li>
                                <button type="button" class="dropdown-item d-flex align-items-center" data-bs-theme-value="dark">
                                    <i class="bi bi-moon-stars-fill me-2"></i>
                                    Oscuro
                                    <i class="bi bi-check-lg ms-auto d-none"></i>
                                </button>
                            </li>
                            <li>
                                <button type="button" class="dropdown-item d-flex align-items-center active" data-bs-theme-value="auto">
                                    <i class="bi bi-circle-half me-2"></i>
                                    Auto
                                    <i class="bi bi-check-lg ms-auto d-none"></i>
                                </button>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown user-menu">
                        <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown">
                            <span class="user-image rounded-circle shadow d-inline-flex align-items-center justify-content-center bg-primary text-white">
                                <i class="bi bi-person-fill"></i>
                            </span>
                            <span class="d-none d-md-inline"><?= e($usuario['nombre']) ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-lg dropdown-menu-end">
                            <li class="user-header text-bg-primary">
                                <span class="rounded-circle shadow d-inline-flex align-items-center justify-content-center bg-white text-primary user-avatar-lg">
                                    <i class="bi bi-person-fill"></i>
                                </span>
                                <p>
                                    <?= e($usuario['nombre']) ?>
                                    <small><?= e($usuario['usuario']) ?></small>
                                </p>
                            </li>
                            <li class="user-footer d-flex justify-content-between align-items-center gap-2">
                                <a href="<?= e(url_app('cambiar_password.php')) ?>" class="btn btn-outline-primary btn-sm" title="Cambiar contraseña">Contraseña</a>
                                <a href="<?= e(url_app('logout.php')) ?>" class="btn btn-outline-danger btn-sm" title="Cerrar sesión">Salir</a>
                            </li>
                        </ul>
                    </li>
                </ul>
            </div>
        </nav>

        <aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark">
            <div class="sidebar-brand">
                <a href="<?= e(url_app('index.php')) ?>" class="brand-link">
                    <span class="brand-image opacity-75 shadow d-inline-flex align-items-center justify-content-center">
                        <i class="bi bi-building"></i>
                    </span>
                    <span class="brand-text fw-light">Sayge Perú</span>
                </a>
            </div>

            <div class="sidebar-wrapper">
                <nav class="mt-2" aria-label="Menú principal">
                    <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" role="menu" data-accordion="false">
                        <?php foreach ($menu as $categoria): ?>
                            <li class="nav-header"><?= e($categoria['titulo']) ?></li>
                            <?php foreach ($categoria['opciones'] as $opcion): ?>
                                <?php
                                $activa = menu_opcion_activa($opcion, $urlActual);
                                $target = !empty($opcion['abre_nueva_pestana']) ? '_blank' : '_self';
                                $clase = 'nav-link' . ($activa ? ' active' : '');
                                if (!empty($opcion['css_clase'])) {
                                    $clase .= ' ' . $opcion['css_clase'];
                                }
                                ?>
                                <li class="nav-item">
                                    <a
                                        href="<?= e(url_app((string) $opcion['url'])) ?>"
                                        class="<?= e($clase) ?>"
                                        target="<?= e($target) ?>"
                                        title="<?= e((string) ($opcion['descripcion'] ?? $opcion['titulo'])) ?>"
                                    >
                                        <i class="nav-icon <?= e(menu_icono($opcion['icono'] ?? null)) ?>"></i>
                                        <p><?= e($opcion['titulo']) ?></p>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </ul>
                </nav>
            </div>
        </aside>

        <main class="app-main">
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
