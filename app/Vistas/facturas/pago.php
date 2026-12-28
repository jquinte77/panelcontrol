<?php
$pagos = $pagos ?? [];
$saldo = (float) ($saldo ?? $factura['total']);
$montoPagado = (float) ($montoPagado ?? 0);
$mostrarFormulario = $pagoExistente !== null || $saldo > 0;
?>
<div class="card card-primary card-outline">
    <div class="card-header">
        <h3 class="card-title"><?= $pagoExistente ? 'Actualizar pago' : ($saldo > 0 ? 'Registrar pago' : 'Pagos de la factura') ?></h3>
        <div class="card-tools">
            <a href="<?= e(url_app('factura_ver.php?id=' . (int) $factura['id'])) ?>" class="btn btn-outline-secondary btn-sm">Volver</a>
        </div>
    </div>
    <div class="card-body">
        <?php if (isset($errores['formulario'])): ?>
            <div class="alert alert-danger py-1"><?= e($errores['formulario']) ?></div>
        <?php endif; ?>

        <dl class="row mb-2 small ficha-datos">
            <dt class="col-sm-3">Factura</dt>
            <dd class="col-sm-9"><?= e((string) $factura['serie_numero']) ?></dd>
            <dt class="col-sm-3">Cliente</dt>
            <dd class="col-sm-9"><?= e((string) $factura['cliente_razon_social']) ?></dd>
            <dt class="col-sm-3">Total</dt>
            <dd class="col-sm-9"><?= e((string) $factura['moneda']) ?> <?= e(factura_importe($factura['total'])) ?></dd>
            <dt class="col-sm-3">Pagado</dt>
            <dd class="col-sm-9"><?= e((string) $factura['moneda']) ?> <?= e(factura_importe($montoPagado)) ?></dd>
            <dt class="col-sm-3">Saldo</dt>
            <dd class="col-sm-9"><?= e((string) $factura['moneda']) ?> <?= e(factura_importe($saldo)) ?></dd>
        </dl>

        <?php $pagosSinFactura = $pagosSinFactura ?? []; ?>
        <?php if (!$pagoExistente && $saldo > 0 && $pagosSinFactura !== []): ?>
            <form method="post" action="<?= e(url_app('factura_pago.php?id=' . (int) $factura['id'])) ?>" class="formulario-pago-factura mb-3" id="formularioRelacionarPagoFactura">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="id" value="<?= (int) $factura['id'] ?>">
                <input type="hidden" name="accion" value="relacionar">
                <label class="form-label" for="pago_id">O relaciona un pago ya registrado</label>
                <div class="d-flex flex-wrap align-items-start gap-2">
                    <select class="form-select form-select-sm combo-factura<?= isset($errores['pago_id']) ? ' is-invalid' : '' ?>" id="pago_id" name="pago_id" required>
                        <option value="">Selecciona el pago</option>
                        <?php foreach ($pagosSinFactura as $pagoSuelto): ?>
                            <option value="<?= (int) $pagoSuelto['id'] ?>">
                                <?= e(formato_fecha((string) $pagoSuelto['fecha_pago'])) ?>
                                · <?= e(factura_importe($pagoSuelto['monto'])) ?>
                                · <?= e(cobro_etiqueta_medio((string) $pagoSuelto['medio_pago'])) ?>
                                · <?= e((string) $pagoSuelto['archivo_original']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="button" class="btn btn-outline-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalConfirmarRelacionFactura" title="Relacionar pago">
                        Relacionar
                    </button>
                </div>
                <?php if (isset($errores['pago_id'])): ?>
                    <div class="invalid-feedback d-block"><?= e($errores['pago_id']) ?></div>
                <?php endif; ?>
            </form>
        <?php endif; ?>

        <?php if ($mostrarFormulario): ?>
        <form method="post" action="<?= e(url_app('factura_pago.php?id=' . (int) $factura['id'] . ($pagoExistente ? '&pago_id=' . (int) $pagoExistente['id'] : ''))) ?>" enctype="multipart/form-data" class="formulario-pago-factura" id="formularioPagoFactura" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="id" value="<?= (int) $factura['id'] ?>">
            <?php if ($pagoExistente): ?>
                <input type="hidden" name="pago_id" value="<?= (int) $pagoExistente['id'] ?>">
            <?php endif; ?>
            <div class="row g-2">
                <div class="col-6 col-md-auto">
                    <label class="form-label" for="fecha_pago">Fecha de pago</label>
                    <input type="text" class="form-control form-control-sm campo-fecha<?= isset($errores['fecha_pago']) ? ' is-invalid' : '' ?>" id="fecha_pago" name="fecha_pago" value="<?= e(formato_fecha((string) $pago['fecha_pago'])) ?>" placeholder="dd/mm/yyyy" maxlength="10" autocomplete="off" required>
                    <?php if (isset($errores['fecha_pago'])): ?>
                        <div class="invalid-feedback"><?= e($errores['fecha_pago']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="col-6 col-md-auto">
                    <label class="form-label" for="monto">Monto</label>
                    <input type="text" class="form-control form-control-sm campo-monto campo-decimal<?= isset($errores['monto']) ? ' is-invalid' : '' ?>" id="monto" name="monto" value="<?= e((string) $pago['monto']) ?>" inputmode="decimal" autocomplete="off" required>
                    <?php if (isset($errores['monto'])): ?>
                        <div class="invalid-feedback"><?= e($errores['monto']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="col-6 col-md-auto">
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
                <div class="col-6">
                    <label class="form-label" for="nota">Nota</label>
                    <input type="text" class="form-control form-control-sm<?= isset($errores['nota']) ? ' is-invalid' : '' ?>" id="nota" name="nota" value="<?= e((string) $pago['nota']) ?>" maxlength="255">
                    <?php if (isset($errores['nota'])): ?>
                        <div class="invalid-feedback"><?= e($errores['nota']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="col-12">
                    <label class="form-label" for="comprobante">Comprobante JPG, PNG o PDF</label>
                    <input type="file" class="form-control form-control-sm campo-comprobante<?= isset($errores['comprobante']) ? ' is-invalid' : '' ?>" id="comprobante" name="comprobante" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" <?= $pagoExistente ? '' : 'required' ?>>
                    <?php if (isset($errores['comprobante'])): ?>
                        <div class="invalid-feedback d-block"><?= e($errores['comprobante']) ?></div>
                    <?php endif; ?>
                    <?php if ($pagoExistente): ?>
                        <div class="form-text">Si no eliges otro archivo, se conserva el comprobante actual.</div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="d-flex gap-2 mt-2">
                <button type="button" class="btn btn-primary btn-sm" id="btnConfirmarPago" data-bs-toggle="modal" data-bs-target="#modalConfirmarPago">
                    <i class="bi bi-check-lg"></i> Guardar
                </button>
                <?php if ($pagoExistente): ?>
                    <a class="btn btn-outline-secondary btn-sm" href="<?= e(url_app('factura_pago.php?id=' . (int) $factura['id'])) ?>">Cancelar</a>
                    <a class="btn btn-outline-primary btn-sm" href="<?= e(url_app('factura_pago_archivo.php?pago_id=' . (int) $pagoExistente['id'])) ?>" target="_blank" rel="noopener">
                        <i class="bi bi-paperclip"></i> Comprobante
                    </a>
                <?php endif; ?>
            </div>
        </form>
        <?php elseif ($pagos !== []): ?>
            <p class="mb-0 small text-secondary">La factura ya está pagada. Puedes revisar o actualizar cada comprobante en la lista.</p>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Pagos registrados</h3>
        <div class="card-tools">
            <span class="cantidad-registros"><?= e(texto_cantidad_registros(count($pagos))) ?></span>
        </div>
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-sm table-striped align-middle mb-0">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Monto</th>
                    <th>Medio</th>
                    <th>Comprobante</th>
                    <th>Nota</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($pagos === []): ?>
                    <tr>
                        <td colspan="6" class="text-center text-secondary py-2">Todavía no hay pagos registrados.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($pagos as $pagoFila): ?>
                        <tr>
                            <td><?= e(formato_fecha((string) $pagoFila['fecha_pago'])) ?></td>
                            <td><?= e((string) $factura['moneda']) ?> <?= e(factura_importe($pagoFila['monto'])) ?></td>
                            <td><?= e(cobro_etiqueta_medio((string) $pagoFila['medio_pago'])) ?></td>
                            <td>
                                <a class="btn btn-outline-primary btn-sm" href="<?= e(url_app('factura_pago_archivo.php?pago_id=' . (int) $pagoFila['id'])) ?>" target="_blank" rel="noopener" title="Ver comprobante">
                                    <i class="bi bi-paperclip"></i>
                                </a>
                            </td>
                            <td><?= e((string) ($pagoFila['nota'] ?: '—')) ?></td>
                            <td class="text-end">
                                <a class="btn btn-outline-secondary btn-sm" href="<?= e(url_app('factura_pago.php?id=' . (int) $factura['id'] . '&pago_id=' . (int) $pagoFila['id'])) ?>" title="Actualizar pago">
                                    <i class="bi bi-pencil"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($pagoExistente): ?>
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Comprobante registrado</h3>
    </div>
    <div class="card-body">
        <p class="mb-2 small">
            <?= e(formato_fecha((string) $pagoExistente['fecha_pago'])) ?>
            · <?= e((string) $factura['moneda']) ?> <?= e(factura_importe($pagoExistente['monto'])) ?>
            · <?= e(cobro_etiqueta_medio((string) $pagoExistente['medio_pago'])) ?>
            · <?= e((string) $pagoExistente['archivo_original']) ?>
        </p>
        <?php if (str_ends_with(strtolower((string) $pagoExistente['archivo']), '.pdf')): ?>
            <iframe class="comprobante-pago-pdf" src="<?= e(url_app('factura_pago_archivo.php?pago_id=' . (int) $pagoExistente['id'])) ?>" title="Comprobante de pago"></iframe>
        <?php else: ?>
            <a href="<?= e(url_app('factura_pago_archivo.php?pago_id=' . (int) $pagoExistente['id'])) ?>" target="_blank" rel="noopener">
                <img class="comprobante-pago-img" src="<?= e(url_app('factura_pago_archivo.php?pago_id=' . (int) $pagoExistente['id'])) ?>" alt="Comprobante de pago">
            </a>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php if ($mostrarFormulario): ?>
<div class="modal fade" id="modalConfirmarPago" tabindex="-1" aria-labelledby="modalConfirmarPagoTitulo" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalConfirmarPagoTitulo">Confirmar pago</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">¿Confirmas <?= $pagoExistente ? 'la actualización' : 'el registro' ?> del pago de la factura <strong><?= e((string) $factura['serie_numero']) ?></strong>?</p>
                <dl class="row mb-0 small">
                    <dt class="col-4">Cliente</dt>
                    <dd class="col-8"><?= e((string) $factura['cliente_razon_social']) ?></dd>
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
                <button type="submit" class="btn btn-primary btn-sm" form="formularioPagoFactura">Confirmar</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
<?php if (!$pagoExistente && $saldo > 0 && ($pagosSinFactura ?? []) !== []): ?>
<div class="modal fade" id="modalConfirmarRelacionFactura" tabindex="-1" aria-labelledby="modalConfirmarRelacionFacturaTitulo" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalConfirmarRelacionFacturaTitulo">Confirmar relación</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">¿Confirmas relacionar el pago seleccionado con la factura <strong><?= e((string) $factura['serie_numero']) ?></strong>?</p>
                <p class="mb-0 small" id="confirmarPagoFactura">—</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary btn-sm" form="formularioRelacionarPagoFactura">Confirmar</button>
            </div>
        </div>
    </div>
</div>
<script>
    document.getElementById('modalConfirmarRelacionFactura')?.addEventListener('show.bs.modal', function () {
        const pago = document.getElementById('pago_id');
        document.getElementById('confirmarPagoFactura').textContent = pago?.selectedOptions?.[0]?.textContent?.trim() || '—';
    });
</script>
<?php endif; ?>
<?php if ($mostrarFormulario): ?>
<script>
    document.getElementById('modalConfirmarPago')?.addEventListener('show.bs.modal', function () {
        const fecha = document.getElementById('fecha_pago');
        const monto = document.getElementById('monto');
        const medio = document.getElementById('medio_pago');
        const archivo = document.getElementById('comprobante');
        const archivoActual = <?= json_encode((string) ($pagoExistente['archivo_original'] ?? ''), JSON_UNESCAPED_UNICODE) ?>;
        document.getElementById('confirmarFechaPago').textContent = fecha?.value || '—';
        document.getElementById('confirmarMontoPago').textContent = <?= json_encode((string) $factura['moneda']) ?> + ' ' + (monto?.value || '—');
        document.getElementById('confirmarMedioPago').textContent = medio?.selectedOptions?.[0]?.textContent || '—';
        document.getElementById('confirmarArchivoPago').textContent = archivo?.files?.[0]?.name || archivoActual || 'Sin archivo';
    });
</script>
<?php endif; ?>
