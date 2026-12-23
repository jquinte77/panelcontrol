<?php

declare(strict_types=1);

$clase = static function (string $campo) use ($errores): string {
    return isset($errores[$campo]) ? ' is-invalid' : '';
};
?>
<div class="card card-primary card-outline">
    <div class="card-header">
        <h3 class="card-title">Cambiar contraseña</h3>
    </div>
    <div class="card-body">
        <?php if (isset($errores['formulario'])): ?>
            <div class="alert alert-danger py-1"><?= e($errores['formulario']) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= e(url_app('cambiar_password.php')) ?>" autocomplete="off" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <div class="row g-2">
                <div class="col-md-6">
                    <label class="form-label" for="password_actual">Contraseña actual</label>
                    <input
                        type="password"
                        class="form-control form-control-sm<?= $clase('password_actual') ?>"
                        id="password_actual"
                        name="password_actual"
                        autocomplete="current-password"
                        required
                        autofocus
                    >
                    <?php if (isset($errores['password_actual'])): ?>
                        <div class="invalid-feedback"><?= e($errores['password_actual']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="col-md-6 d-none d-md-block"></div>
                <div class="col-md-6">
                    <label class="form-label" for="password_nueva">Nueva contraseña</label>
                    <input
                        type="password"
                        class="form-control form-control-sm<?= $clase('password_nueva') ?>"
                        id="password_nueva"
                        name="password_nueva"
                        autocomplete="new-password"
                        minlength="8"
                        required
                    >
                    <div class="form-text">Mínimo 8 caracteres.</div>
                    <?php if (isset($errores['password_nueva'])): ?>
                        <div class="invalid-feedback"><?= e($errores['password_nueva']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="password_confirmacion">Confirmar nueva contraseña</label>
                    <input
                        type="password"
                        class="form-control form-control-sm<?= $clase('password_confirmacion') ?>"
                        id="password_confirmacion"
                        name="password_confirmacion"
                        autocomplete="new-password"
                        minlength="8"
                        required
                    >
                    <?php if (isset($errores['password_confirmacion'])): ?>
                        <div class="invalid-feedback"><?= e($errores['password_confirmacion']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="d-flex gap-2 mt-2">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="bi bi-check-lg"></i> Guardar
                </button>
                <a href="<?= e(url_app('index.php')) ?>" class="btn btn-outline-secondary btn-sm">Cancelar</a>
            </div>
        </form>
    </div>
</div>
