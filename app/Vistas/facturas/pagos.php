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
                            <td class="text-end text-nowrap acciones-registro">
                                <a class="btn btn-outline-success btn-sm" href="<?= e(url_app('factura_pago_pendiente.php?id=' . (int) $pago['id'])) ?>" title="Relacionar factura">
                                    Relacionar
                                </a>
                                <div class="dropdown d-inline-block">
                                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" title="Acciones">
                                        <i class="bi bi-three-dots-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li>
                                            <a class="dropdown-item" href="<?= e(url_app('factura_pago_archivo.php?pago_id=' . (int) $pago['id'])) ?>" target="_blank" rel="noopener">
                                                <i class="bi bi-paperclip me-2"></i>Ver comprobante
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item" href="<?= e(url_app('factura_pago_nuevo.php?id=' . (int) $pago['id'])) ?>">
                                                <i class="bi bi-pencil me-2"></i>Editar
                                            </a>
                                        </li>
                                        <li>
                                            <button
                                                type="button"
                                                class="dropdown-item text-danger"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalEliminarPago"
                                                data-id="<?= (int) $pago['id'] ?>"
                                                data-nombre="<?= e(formato_fecha((string) $pago['fecha_pago']) . ' · ' . factura_importe($pago['monto']) . ' · ' . (string) $pago['archivo_original']) ?>"
                                            >
                                                <i class="bi bi-trash me-2"></i>Eliminar
                                            </button>
                                        </li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="modalEliminarPago" tabindex="-1" aria-labelledby="modalEliminarPagoTitulo" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post" action="<?= e(url_app('factura_pago_eliminar.php')) ?>">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalEliminarPagoTitulo">Eliminar pago</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="id" id="eliminarPagoId" value="">
                    <input type="hidden" name="volver" value="factura_pagos.php">
                    <p class="mb-0">¿Eliminar el pago <strong id="eliminarPagoNombre"></strong>? Esta acción no se puede deshacer.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger btn-sm">Eliminar</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
    document.getElementById('modalEliminarPago')?.addEventListener('show.bs.modal', function (event) {
        const boton = event.relatedTarget;
        document.getElementById('eliminarPagoId').value = boton?.getAttribute('data-id') || '';
        document.getElementById('eliminarPagoNombre').textContent = boton?.getAttribute('data-nombre') || '';
    });
</script>
