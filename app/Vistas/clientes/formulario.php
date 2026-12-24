<?php

declare(strict_types=1);

$valor = static function (string $campo) use ($cliente): string {
    return (string) ($cliente[$campo] ?? '');
};

$clase = static function (string $campo) use ($errores): string {
    return isset($errores[$campo]) ? ' is-invalid' : '';
};
?>
<form method="post" action="<?= e(url_app($accion)) ?>" class="formulario-cliente" novalidate>
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <?php if (!empty($cliente['id'])): ?>
        <input type="hidden" name="id" value="<?= (int) $cliente['id'] ?>">
    <?php endif; ?>

    <div class="row g-2">
        <div class="col-md-4">
            <label class="form-label" for="ruc">RUC</label>
            <div class="input-group input-group-sm grupo-ruc">
                <input
                    type="text"
                    class="form-control form-control-sm campo-ruc<?= $clase('ruc') ?>"
                    id="ruc"
                    name="ruc"
                    value="<?= e($valor('ruc')) ?>"
                    maxlength="11"
                    inputmode="numeric"
                    required
                    autofocus
                >
                <button
                    type="button"
                    class="btn btn-outline-primary btn-sm"
                    id="consultar-ruc"
                    data-url="<?= e(url_app('consultar_ruc.php')) ?>"
                    title="Consultar RUC"
                    aria-label="Consultar RUC"
                >
                    <i class="bi bi-search" aria-hidden="true"></i>
                </button>
            </div>
            <div id="consulta-ruc-aviso" class="form-text">Escribe el RUC y pulsa buscar para completar la razón social.</div>
            <?php if (isset($errores['ruc'])): ?>
                <div class="invalid-feedback d-block"><?= e($errores['ruc']) ?></div>
            <?php endif; ?>
        </div>
        <div class="col-md-8">
            <label class="form-label" for="razon_social">Razón social</label>
            <input
                type="text"
                class="form-control form-control-sm campo-razon<?= $clase('razon_social') ?>"
                id="razon_social"
                name="razon_social"
                value="<?= e($valor('razon_social')) ?>"
                maxlength="255"
                required
            >
            <?php if (isset($errores['razon_social'])): ?>
                <div class="invalid-feedback"><?= e($errores['razon_social']) ?></div>
            <?php endif; ?>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="telefono">Teléfono</label>
            <input
                type="text"
                class="form-control form-control-sm campo-telefono<?= $clase('telefono') ?>"
                id="telefono"
                name="telefono"
                value="<?= e($valor('telefono')) ?>"
                maxlength="20"
            >
            <?php if (isset($errores['telefono'])): ?>
                <div class="invalid-feedback"><?= e($errores['telefono']) ?></div>
            <?php endif; ?>
        </div>
        <div class="col-md-8">
            <label class="form-label" for="correo">Correo</label>
            <input
                type="email"
                class="form-control form-control-sm campo-correo<?= $clase('correo') ?>"
                id="correo"
                name="correo"
                value="<?= e($valor('correo')) ?>"
                maxlength="255"
            >
            <?php if (isset($errores['correo'])): ?>
                <div class="invalid-feedback"><?= e($errores['correo']) ?></div>
            <?php endif; ?>
        </div>
    </div>

    <div class="d-flex gap-2 mt-2">
        <button type="submit" class="btn btn-primary btn-sm">
            <i class="bi bi-check-lg"></i> Guardar
        </button>
        <a href="<?= e(url_app('clientes.php')) ?>" class="btn btn-outline-secondary btn-sm">Cancelar</a>
    </div>
</form>
