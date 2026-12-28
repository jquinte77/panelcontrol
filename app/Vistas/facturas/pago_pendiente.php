<div class="card card-primary card-outline">
    <div class="card-header">
        <h3 class="card-title">Pago pendiente de factura</h3>
        <div class="card-tools">
            <a href="<?= e(url_app('factura_pagos.php')) ?>" class="btn btn-outline-secondary btn-sm">Volver</a>
        </div>
    </div>
    <div class="card-body">
        <?php if (isset($errores['formulario'])): ?>
            <div class="alert alert-danger py-1"><?= e($errores['formulario']) ?></div>
        <?php endif; ?>

        <dl class="row mb-2 small ficha-datos">
            <dt class="col-sm-3">Fecha</dt>
            <dd class="col-sm-9"><?= e(formato_fecha((string) $pago['fecha_pago'])) ?></dd>
            <dt class="col-sm-3">Monto</dt>
            <dd class="col-sm-9"><?= e(factura_importe($pago['monto'])) ?></dd>
            <dt class="col-sm-3">Medio</dt>
            <dd class="col-sm-9"><?= e(cobro_etiqueta_medio((string) $pago['medio_pago'])) ?></dd>
            <dt class="col-sm-3">Comprobante</dt>
            <dd class="col-sm-9">
                <?= e((string) $pago['archivo_original']) ?>
                <a class="btn btn-outline-primary btn-sm ms-2" href="<?= e(url_app('factura_pago_archivo.php?pago_id=' . (int) $pago['id'])) ?>" target="_blank" rel="noopener">
                    <i class="bi bi-paperclip"></i> Ver
                </a>
            </dd>
            <?php if (!empty($pago['nota'])): ?>
                <dt class="col-sm-3">Nota</dt>
                <dd class="col-sm-9"><?= e((string) $pago['nota']) ?></dd>
            <?php endif; ?>
        </dl>

        <?php if (str_ends_with(strtolower((string) $pago['archivo']), '.pdf')): ?>
            <iframe class="comprobante-pago-pdf mb-3" src="<?= e(url_app('factura_pago_archivo.php?pago_id=' . (int) $pago['id'])) ?>" title="Comprobante de pago"></iframe>
        <?php else: ?>
            <a href="<?= e(url_app('factura_pago_archivo.php?pago_id=' . (int) $pago['id'])) ?>" target="_blank" rel="noopener">
                <img class="comprobante-pago-img mb-3" src="<?= e(url_app('factura_pago_archivo.php?pago_id=' . (int) $pago['id'])) ?>" alt="Comprobante de pago">
            </a>
        <?php endif; ?>

        <form method="post" action="<?= e(url_app('factura_pago_pendiente.php?id=' . (int) $pago['id'])) ?>" class="formulario-pago-factura" id="formularioRelacionarPago">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="id" value="<?= (int) $pago['id'] ?>">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-8">
                    <label class="form-label" for="factura_id">Factura</label>
                    <select class="form-select form-select-sm combo-factura<?= isset($errores['factura_id']) ? ' is-invalid' : '' ?>" id="factura_id" name="factura_id" required>
                        <option value="">Selecciona la factura</option>
                        <?php foreach ($facturas as $factura): ?>
                            <option value="<?= (int) $factura['id'] ?>">
                                <?= e((string) $factura['serie_numero']) ?>
                                · <?= e(formato_fecha((string) $factura['fecha_emision'])) ?>
                                · <?= e((string) $factura['cliente_razon_social']) ?>
                                · <?= e((string) $factura['moneda']) ?> <?= e(factura_importe($factura['total'])) ?>
                                · saldo <?= e(factura_importe(max(0, (float) $factura['total'] - (float) ($factura['monto_pagado'] ?? 0)))) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errores['factura_id'])): ?>
                        <div class="invalid-feedback d-block"><?= e($errores['factura_id']) ?></div>
                    <?php endif; ?>
                    <?php if ($facturas === []): ?>
                        <div class="form-text">No hay facturas con saldo pendiente. Carga el ZIP y vuelve a esta pantalla.</div>
                    <?php endif; ?>
                </div>
                <div class="col-auto">
                    <button type="button" class="btn btn-primary btn-sm" id="btnRelacionarFactura" title="Relacionar factura" <?= $facturas === [] ? 'disabled' : '' ?>>
                        Relacionar
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="modalConfirmarRelacion" tabindex="-1" aria-labelledby="modalConfirmarRelacionTitulo" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalConfirmarRelacionTitulo">Confirmar relación</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">¿Confirmas relacionar este pago con la factura seleccionada?</p>
                <dl class="row mb-0 small">
                    <dt class="col-4">Pago</dt>
                    <dd class="col-8"><?= e(formato_fecha((string) $pago['fecha_pago'])) ?> · <?= e(factura_importe($pago['monto'])) ?></dd>
                    <dt class="col-4">Factura</dt>
                    <dd class="col-8" id="confirmarFacturaPago">—</dd>
                </dl>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary btn-sm" form="formularioRelacionarPago">Confirmar</button>
            </div>
        </div>
    </div>
</div>
<script>
    (function () {
        const formulario = document.getElementById('formularioRelacionarPago');
        const factura = document.getElementById('factura_id');
        const boton = document.getElementById('btnRelacionarFactura');
        const modal = document.getElementById('modalConfirmarRelacion');

        const validar = function () {
            const mensaje = factura && factura.value !== '' ? '' : 'Selecciona una factura.';
            if (factura) {
                factura.classList.toggle('is-invalid', mensaje !== '');
                let aviso = factura.parentElement.querySelector('.invalid-feedback');
                if (!aviso) {
                    aviso = document.createElement('div');
                    aviso.className = 'invalid-feedback';
                    factura.insertAdjacentElement('afterend', aviso);
                }
                aviso.textContent = mensaje;
                aviso.classList.toggle('d-block', mensaje !== '');
            }
            if (mensaje !== '') {
                factura?.focus();
                return false;
            }
            return true;
        };

        boton?.addEventListener('click', function () {
            if (!validar()) {
                return;
            }
            document.getElementById('confirmarFacturaPago').textContent = factura.selectedOptions?.[0]?.textContent?.trim() || '—';
            bootstrap.Modal.getOrCreateInstance(modal).show();
        });

        formulario?.addEventListener('submit', function (evento) {
            if (!validar()) {
                evento.preventDefault();
            }
        });
    })();
</script>
