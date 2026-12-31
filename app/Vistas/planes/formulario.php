<?php

declare(strict_types=1);

$valor = static function (string $campo) use ($plan): string {
    return (string) ($plan[$campo] ?? '');
};

$clase = static function (string $campo) use ($errores): string {
    return isset($errores[$campo]) ? ' is-invalid' : '';
};
?>
<form method="post" action="<?= e(url_app($accion)) ?>" class="formulario-plan" novalidate>
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <?php if (!empty($plan['id'])): ?>
        <input type="hidden" name="id" value="<?= (int) $plan['id'] ?>">
    <?php endif; ?>

    <div class="row g-2">
        <div class="col-12 col-md-6">
            <label class="form-label" for="cliente_id">Cliente</label>
            <select class="form-select form-select-sm combo-cliente<?= $clase('cliente_id') ?>" id="cliente_id" name="cliente_id" required autofocus>
                <option value="">Selecciona un cliente</option>
                <?php foreach ($clientes as $clienteOpcion): ?>
                    <option value="<?= (int) $clienteOpcion['id'] ?>" <?= (string) $clienteOpcion['id'] === $valor('cliente_id') ? 'selected' : '' ?>>
                        <?= e($clienteOpcion['ruc'] . ' — ' . $clienteOpcion['razon_social']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errores['cliente_id'])): ?>
                <div class="invalid-feedback"><?= e($errores['cliente_id']) ?></div>
            <?php endif; ?>
        </div>
        <div class="col-12 col-md-6">
            <label class="form-label" for="concepto">Concepto</label>
            <input
                type="text"
                class="form-control form-control-sm campo-concepto<?= $clase('concepto') ?>"
                id="concepto"
                name="concepto"
                value="<?= e($valor('concepto')) ?>"
                maxlength="255"
                placeholder="Sistema en línea 24/7"
                required
            >
            <?php if (isset($errores['concepto'])): ?>
                <div class="invalid-feedback"><?= e($errores['concepto']) ?></div>
            <?php endif; ?>
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label" for="monto">Monto</label>
            <input
                type="text"
                class="form-control form-control-sm campo-monto campo-decimal<?= $clase('monto') ?>"
                id="monto"
                name="monto"
                value="<?= e($valor('monto')) ?>"
                inputmode="decimal"
                autocomplete="off"
                required
            >
            <?php if (isset($errores['monto'])): ?>
                <div class="invalid-feedback"><?= e($errores['monto']) ?></div>
            <?php endif; ?>
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label" for="moneda">Moneda</label>
            <select class="form-select form-select-sm combo-moneda<?= $clase('moneda') ?>" id="moneda" name="moneda" required>
                <?php foreach (plan_monedas() as $codigo => $etiqueta): ?>
                    <option value="<?= e($codigo) ?>" <?= $valor('moneda') === $codigo ? 'selected' : '' ?>><?= e($etiqueta) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errores['moneda'])): ?>
                <div class="invalid-feedback"><?= e($errores['moneda']) ?></div>
            <?php endif; ?>
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label" for="periodicidad">Periodicidad</label>
            <select class="form-select form-select-sm combo-periodicidad<?= $clase('periodicidad') ?>" id="periodicidad" name="periodicidad" required>
                <?php foreach (plan_periodicidades() as $codigo => $etiqueta): ?>
                    <option value="<?= e($codigo) ?>" <?= $valor('periodicidad') === $codigo ? 'selected' : '' ?>><?= e($etiqueta) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errores['periodicidad'])): ?>
                <div class="invalid-feedback"><?= e($errores['periodicidad']) ?></div>
            <?php endif; ?>
            <div class="form-text">Mensual cubre un mes completo.</div>
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label" for="dia_vencimiento">Día de vencimiento</label>
            <input
                type="number"
                class="form-control form-control-sm campo-dia<?= $clase('dia_vencimiento') ?>"
                id="dia_vencimiento"
                name="dia_vencimiento"
                value="<?= e($valor('dia_vencimiento')) ?>"
                min="1"
                max="31"
                required
            >
            <?php if (isset($errores['dia_vencimiento'])): ?>
                <div class="invalid-feedback"><?= e($errores['dia_vencimiento']) ?></div>
            <?php endif; ?>
            <div class="form-text">Día del mes en que vence el pago.</div>
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label" for="fecha_inicio">Fecha de inicio</label>
            <input
                type="text"
                class="form-control form-control-sm campo-fecha<?= $clase('fecha_inicio') ?>"
                id="fecha_inicio"
                name="fecha_inicio"
                value="<?= e(formato_fecha($valor('fecha_inicio'))) ?>"
                placeholder="dd/mm/yyyy"
                maxlength="10"
                autocomplete="off"
                required
            >
            <?php if (isset($errores['fecha_inicio'])): ?>
                <div class="invalid-feedback"><?= e($errores['fecha_inicio']) ?></div>
            <?php endif; ?>
            <div class="form-text">Desde ese día corre el primer periodo completo.</div>
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label" for="dias_aviso">Días de anticipación del aviso</label>
            <input
                type="number"
                class="form-control form-control-sm campo-dias<?= $clase('dias_aviso') ?>"
                id="dias_aviso"
                name="dias_aviso"
                value="<?= e($valor('dias_aviso')) ?>"
                min="0"
                max="60"
                required
            >
            <?php if (isset($errores['dias_aviso'])): ?>
                <div class="invalid-feedback d-block"><?= e($errores['dias_aviso']) ?></div>
            <?php endif; ?>
            <div class="form-text">Por ejemplo, 5 días antes del vencimiento.</div>
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label" for="estado">Estado</label>
            <select class="form-select form-select-sm combo-estado<?= $clase('estado') ?>" id="estado" name="estado" required>
                <?php foreach (plan_estados() as $codigo => $etiqueta): ?>
                    <option value="<?= e($codigo) ?>" <?= $valor('estado') === $codigo ? 'selected' : '' ?>><?= e($etiqueta) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errores['estado'])): ?>
                <div class="invalid-feedback"><?= e($errores['estado']) ?></div>
            <?php endif; ?>
        </div>
    </div>

    <div class="d-flex gap-2 mt-2">
        <button type="submit" class="btn btn-primary btn-sm">
            <i class="bi bi-check-lg"></i> Guardar
        </button>
        <a href="<?= e(url_app('planes.php')) ?>" class="btn btn-outline-secondary btn-sm">Cancelar</a>
    </div>
</form>
