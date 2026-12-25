<div class="card card-primary card-outline">
    <div class="card-header">
        <h3 class="card-title">Registrar pago</h3>
        <div class="card-tools">
            <a href="<?= e(url_app('factura_pagos.php')) ?>" class="btn btn-outline-secondary btn-sm">Volver</a>
        </div>
    </div>
    <div class="card-body">
        <?php if (isset($errores['formulario'])): ?>
            <div class="alert alert-danger py-1"><?= e($errores['formulario']) ?></div>
        <?php endif; ?>

        <p class="mb-2 small text-secondary">Guarda el comprobante ahora. La factura se relaciona después.</p>

        <form method="post" action="<?= e(url_app('factura_pago_nuevo.php')) ?>" enctype="multipart/form-data" class="formulario-pago-factura formulario-espera" id="formularioPagoFactura" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div class="row g-2">
                <div class="col-auto">
                    <label class="form-label" for="fecha_pago">Fecha de pago</label>
                    <input type="text" class="form-control form-control-sm campo-fecha<?= isset($errores['fecha_pago']) ? ' is-invalid' : '' ?>" id="fecha_pago" name="fecha_pago" value="<?= e(formato_fecha((string) $pago['fecha_pago'])) ?>" placeholder="dd/mm/yyyy" maxlength="10" autocomplete="off" required>
                    <?php if (isset($errores['fecha_pago'])): ?>
                        <div class="invalid-feedback"><?= e($errores['fecha_pago']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="col-auto">
                    <label class="form-label" for="monto">Monto</label>
                    <input type="text" class="form-control form-control-sm campo-monto<?= isset($errores['monto']) ? ' is-invalid' : '' ?>" id="monto" name="monto" value="<?= e((string) $pago['monto']) ?>" inputmode="decimal" required>
                    <?php if (isset($errores['monto'])): ?>
                        <div class="invalid-feedback"><?= e($errores['monto']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="col-auto">
                    <label class="form-label" for="medio_pago">Medio de pago</label>
                    <select class="form-select form-select-sm combo-medio<?= isset($errores['medio_pago']) ? ' is-invalid' : '' ?>" id="medio_pago" name="medio_pago" required>
                        <?php foreach (cobro_medios_pago() as $codigo => $etiqueta): ?>
                            <option value="<?= e($codigo) ?>" <?= $pago['medio_pago'] === $codigo ? 'selected' : '' ?>><?= e($etiqueta) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errores['medio_pago'])): ?>
                        <div class="invalid-feedback"><?= e($errores['medio_pago']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label" for="comprobante">Comprobante JPG, PNG o PDF</label>
                    <input type="file" class="form-control form-control-sm campo-comprobante<?= isset($errores['comprobante']) ? ' is-invalid' : '' ?>" id="comprobante" name="comprobante" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" required>
                    <?php if (isset($errores['comprobante'])): ?>
                        <div class="invalid-feedback d-block"><?= e($errores['comprobante']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label" for="nota">Nota</label>
                    <input type="text" class="form-control form-control-sm<?= isset($errores['nota']) ? ' is-invalid' : '' ?>" id="nota" name="nota" value="<?= e((string) $pago['nota']) ?>" maxlength="255">
                    <?php if (isset($errores['nota'])): ?>
                        <div class="invalid-feedback"><?= e($errores['nota']) ?></div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="d-flex gap-2 mt-2">
                <button type="button" class="btn btn-primary btn-sm" id="btnConfirmarPago" data-bs-toggle="modal" data-bs-target="#modalConfirmarPago">
                    <i class="bi bi-check-lg"></i> Guardar pago
                </button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="modalConfirmarPago" tabindex="-1" aria-labelledby="modalConfirmarPagoTitulo" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalConfirmarPagoTitulo">Confirmar pago</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">¿Confirmas el registro del pago? La factura se podrá relacionar después.</p>
                <dl class="row mb-0 small">
                    <dt class="col-4">Fecha</dt>
                    <dd class="col-8" id="confirmarFechaPago">—</dd>
                    <dt class="col-4">Monto</dt>
                    <dd class="col-8" id="confirmarMontoPago">—</dd>
                    <dt class="col-4">Medio</dt>
                    <dd class="col-8" id="confirmarMedioPago">—</dd>
                    <dt class="col-4">Comprobante</dt>
                    <dd class="col-8" id="confirmarArchivoPago">—</dd>
                </dl>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary btn-sm" form="formularioPagoFactura">Confirmar pago</button>
            </div>
        </div>
    </div>
</div>
<script>
    document.getElementById('modalConfirmarPago')?.addEventListener('show.bs.modal', function () {
        const fecha = document.getElementById('fecha_pago');
        const monto = document.getElementById('monto');
        const medio = document.getElementById('medio_pago');
        const archivo = document.getElementById('comprobante');
        document.getElementById('confirmarFechaPago').textContent = fecha?.value || '—';
        document.getElementById('confirmarMontoPago').textContent = monto?.value || '—';
        document.getElementById('confirmarMedioPago').textContent = medio?.selectedOptions?.[0]?.textContent || '—';
        document.getElementById('confirmarArchivoPago').textContent = archivo?.files?.[0]?.name || 'Sin archivo';
    });
</script>
