<div class="card card-primary card-outline">
    <div class="card-header">
        <h3 class="card-title">Pagos pendientes de factura</h3>
        <div class="card-tools">
            <span class="cantidad-registros"><?= e(texto_cantidad_registros(count($pagosSinFactura))) ?></span>
            <a href="<?= e(url_app('factura_pago_nuevo.php')) ?>" class="btn btn-primary btn-sm" title="Registrar pago">
                <i class="bi bi-plus-lg"></i> Pago
            </a>
        </div>
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-sm table-hover table-striped align-middle mb-0">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th class="text-end">Monto</th>
                    <th>Medio</th>
                    <th>Nota</th>
                    <th>Comprobante</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($pagosSinFactura === []): ?>
                    <tr>
                        <td colspan="6" class="text-center text-secondary py-2">No hay pagos pendientes de factura.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($pagosSinFactura as $pago): ?>
                        <tr>
                            <td><?= e(formato_fecha((string) $pago['fecha_pago'])) ?></td>
                            <td class="text-end"><?= e(factura_importe($pago['monto'])) ?></td>
                            <td><?= e(cobro_etiqueta_medio((string) $pago['medio_pago'])) ?></td>
                            <td><?= e((string) ($pago['nota'] ?: '—')) ?></td>
                            <td><?= e((string) $pago['archivo_original']) ?></td>
                            <td class="text-end">
                                <a class="btn btn-outline-primary btn-sm" href="<?= e(url_app('factura_pago_archivo.php?pago_id=' . (int) $pago['id'])) ?>" target="_blank" rel="noopener" title="Ver comprobante">
                                    <i class="bi bi-paperclip"></i>
                                </a>
                                <a class="btn btn-outline-success btn-sm" href="<?= e(url_app('factura_pago_pendiente.php?id=' . (int) $pago['id'])) ?>" title="Relacionar factura">
                                    Relacionar
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
