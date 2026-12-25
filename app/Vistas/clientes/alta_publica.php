<!doctype html>
<html lang="es">
<head>
    <title>Alta de cliente | Sayge Perú</title>
    <?php require dirname(__DIR__) . '/layout/head.php'; ?>
</head>
<body class="login-page bg-body-secondary vista-compacta">
    <main class="alta-box">
        <div class="login-logo">
            <a href="<?= e(url_app('alta_cliente.php')) ?>"><b>Sayge</b> Perú</a>
        </div>
        <div class="card">
            <div class="card-body login-card-body">
                <?php if ($registrado): ?>
                    <p class="login-box-msg mb-2">Tus datos quedaron registrados. Sayge Perú usará este correo para informarte sobre tus cobros.</p>
                <?php else: ?>
                    <p class="login-box-msg">Completa tus datos para darte de alta.</p>

                    <?php if (isset($errores['formulario'])): ?>
                        <div class="alert alert-danger py-1" role="alert"><?= e($errores['formulario']) ?></div>
                    <?php endif; ?>

                    <?php
                    $valor = static function (string $campo) use ($cliente): string {
                        return (string) ($cliente[$campo] ?? '');
                    };
                    $clase = static function (string $campo) use ($errores): string {
                        return isset($errores[$campo]) ? ' is-invalid' : '';
                    };
                    ?>
                    <form method="post" action="<?= e(url_app('alta_cliente.php')) ?>" class="formulario-cliente" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <div class="alta-trampa" aria-hidden="true">
                            <label for="sitio_web">Sitio web</label>
                            <input type="text" id="sitio_web" name="sitio_web" tabindex="-1" autocomplete="off">
                        </div>

                        <div class="mb-2">
                            <label class="form-label" for="ruc">RUC</label>
                            <div class="input-group input-group-sm grupo-ruc">
                                <input type="text" class="form-control form-control-sm campo-ruc<?= $clase('ruc') ?>" id="ruc" name="ruc" value="<?= e($valor('ruc')) ?>" maxlength="11" inputmode="numeric" required autofocus>
                                <button type="button" class="btn btn-outline-primary btn-sm" id="consultar-ruc" data-url="<?= e(url_app('consultar_ruc.php')) ?>" title="Consultar RUC" aria-label="Consultar RUC">
                                    <i class="bi bi-search" aria-hidden="true"></i>
                                </button>
                            </div>
                            <div id="consulta-ruc-aviso" class="form-text">Escribe el RUC y pulsa buscar para completar la razón social.</div>
                            <?php if (isset($errores['ruc'])): ?>
                                <div class="invalid-feedback d-block"><?= e($errores['ruc']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="mb-2">
                            <label class="form-label" for="razon_social">Razón social</label>
                            <input type="text" class="form-control form-control-sm<?= $clase('razon_social') ?>" id="razon_social" name="razon_social" value="<?= e($valor('razon_social')) ?>" maxlength="255" required>
                            <?php if (isset($errores['razon_social'])): ?>
                                <div class="invalid-feedback"><?= e($errores['razon_social']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="mb-2">
                            <label class="form-label" for="telefono">Teléfono</label>
                            <input type="text" class="form-control form-control-sm campo-telefono<?= $clase('telefono') ?>" id="telefono" name="telefono" value="<?= e($valor('telefono')) ?>" maxlength="20">
                            <?php if (isset($errores['telefono'])): ?>
                                <div class="invalid-feedback"><?= e($errores['telefono']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="mb-2">
                            <label class="form-label" for="correo">Correo</label>
                            <input type="email" class="form-control form-control-sm<?= $clase('correo') ?>" id="correo" name="correo" value="<?= e($valor('correo')) ?>" maxlength="255" required>
                            <?php if (isset($errores['correo'])): ?>
                                <div class="invalid-feedback"><?= e($errores['correo']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-sm">Registrarme</button>
                        </div>
                    </form>
                    <script src="<?= e(asset('assets/js/consulta_ruc.js')) ?>"></script>
                <?php endif; ?>
            </div>
        </div>
    </main>
    <?php require dirname(__DIR__) . '/layout/scripts.php'; ?>
</body>
</html>
