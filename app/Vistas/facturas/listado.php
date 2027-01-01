<div class="card card-primary card-outline">
                        <div class="card-header">
                            <h3 class="card-title">Subir facturas</h3>
                        </div>
                        <div class="card-body">
                            <form method="post" action="<?= e(url_app('facturas.php')) ?>" enctype="multipart/form-data" class="formulario-subir-facturas">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <div class="d-flex flex-wrap align-items-baseline column-gap-2 mb-1">
                                    <label class="form-label mb-0" for="archivo_zip">Archivos ZIP de las facturas</label>
                                    <span class="text-secondary">Se lee el XML interno. RUC emisor: <?= e(factura_ruc_emisor()) ?>. Hasta <?= (int) FACTURA_MAX_ARCHIVOS ?> archivos ZIP a la vez.</span>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <input
                                        type="file"
                                        class="form-control form-control-sm campo-archivo-zip"
                                        id="archivo_zip"
                                        name="archivo_zip[]"
                                        accept=".zip,application/zip"
                                        multiple
                                        required
                                    >
                                    <button type="submit" class="btn btn-primary btn-sm text-nowrap" title="Subir y leer XML">
                                        <i class="bi bi-upload"></i> Subir
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <?php $pagosSinFactura = $pagosSinFactura ?? []; ?>
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Pagos sin factura</h3>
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
                                        <th>Comprobante</th>
                                        <th class="text-end">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($pagosSinFactura === []): ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-secondary py-2">No hay pagos pendientes de factura.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($pagosSinFactura as $pagoSuelto): ?>
                                            <tr>
                                                <td><?= e(formato_fecha((string) $pagoSuelto['fecha_pago'])) ?></td>
                                                <td class="text-end"><?= e(factura_importe($pagoSuelto['monto'])) ?></td>
                                                <td><?= e(cobro_etiqueta_medio((string) $pagoSuelto['medio_pago'])) ?></td>
                                                <td><?= e((string) $pagoSuelto['archivo_original']) ?></td>
                                                <td class="text-end text-nowrap acciones-registro">
                                                    <a class="btn btn-outline-success btn-sm" href="<?= e(url_app('factura_pago_pendiente.php?id=' . (int) $pagoSuelto['id'])) ?>" title="Relacionar factura">
                                                        Relacionar
                                                    </a>
                                                    <div class="dropdown d-inline-block">
                                                        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" title="Acciones">
                                                            <i class="bi bi-three-dots-vertical"></i>
                                                        </button>
                                                        <ul class="dropdown-menu dropdown-menu-end">
                                                            <li>
                                                                <a class="dropdown-item" href="<?= e(url_app('factura_pago_archivo.php?pago_id=' . (int) $pagoSuelto['id'])) ?>" target="_blank" rel="noopener">
                                                                    <i class="bi bi-paperclip me-2"></i>Ver comprobante
                                                                </a>
                                                            </li>
                                                            <li>
                                                                <a class="dropdown-item" href="<?= e(url_app('factura_pago_nuevo.php?id=' . (int) $pagoSuelto['id'])) ?>">
                                                                    <i class="bi bi-pencil me-2"></i>Editar
                                                                </a>
                                                            </li>
                                                            <li>
                                                                <button
                                                                    type="button"
                                                                    class="dropdown-item text-danger"
                                                                    data-bs-toggle="modal"
                                                                    data-bs-target="#modalEliminarPago"
                                                                    data-id="<?= (int) $pagoSuelto['id'] ?>"
                                                                    data-nombre="<?= e(formato_fecha((string) $pagoSuelto['fecha_pago']) . ' · ' . factura_importe($pagoSuelto['monto']) . ' · ' . (string) $pagoSuelto['archivo_original']) ?>"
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
                                        <input type="hidden" name="volver" value="facturas.php">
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

                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Facturas cargadas</h3>
                            <div class="card-tools">
                                <span class="cantidad-registros" id="cantidadFacturas">Cargando...</span>
                            </div>
                        </div>
                        <div class="card-body border-bottom">
                            <form class="row g-2 align-items-end formulario-listado-ajax" method="post" action="<?= e(url_app('facturas.php')) ?>" data-listado="facturas" data-carga-inicial="1" data-base="<?= e(url_app('facturas.php')) ?>">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <div class="col-12 col-md-auto">
                                    <div class="d-flex gap-2 filtro-periodo">
                                        <div class="filtro-periodo-campo">
                                            <label class="form-label" for="anio">Año</label>
                                            <select class="form-select form-select-sm filtro-anio" id="anio" name="anio">
                                                <?php foreach ($anios as $anioOpcion): ?>
                                                    <option value="<?= (int) $anioOpcion ?>" <?= (int) $anioOpcion === (int) $anio ? 'selected' : '' ?>>
                                                        <?= (int) $anioOpcion ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="filtro-periodo-campo">
                                            <label class="form-label" for="mes">Mes</label>
                                            <select class="form-select form-select-sm filtro-mes" id="mes" name="mes">
                                                <option value="0" <?= (int) $mes === 0 ? 'selected' : '' ?>>Todos</option>
                                                <?php foreach ($meses as $mesNumero => $mesNombre): ?>
                                                    <option value="<?= (int) $mesNumero ?>" <?= (int) $mesNumero === (int) $mes ? 'selected' : '' ?>>
                                                        <?= e($mesNombre) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-12 col-md">
                                    <label class="form-label" for="q">Buscar</label>
                                    <input
                                        type="search"
                                        class="form-control form-control-sm"
                                        id="q"
                                        name="q"
                                        value="<?= e($busqueda) ?>"
                                        placeholder="Buscar por serie, documento o cliente"
                                    >
                                </div>
                                <div class="col-12 col-md-auto">
                                    <div class="d-flex gap-2 filtro-acciones">
                                        <button type="submit" name="filtrar" value="1" class="btn btn-outline-primary btn-sm">Filtrar</button>
                                        <div class="<?= ($busqueda !== '' || (int) $anio !== (int) date('Y') || (int) $mes !== (int) date('n')) ? '' : 'd-none' ?>" id="limpiarFacturasCaja">
                                            <button type="submit" name="limpiar" value="1" class="btn btn-outline-secondary btn-sm" formnovalidate>Limpiar</button>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                        <div class="card-body table-responsive p-0">
                            <table class="table table-sm table-hover table-striped align-middle mb-0 tabla-facturas">
                                <thead>
                                    <tr>
                                        <th class="col-fecha">Fecha</th>
                                        <th>Serie-número</th>
                                        <th>Cliente</th>
                                        <th>Documento</th>
                                        <th class="col-moneda">Moneda</th>
                                        <th class="text-end col-importe">Importe</th>
                                        <th>Pago</th>
                                        <th class="text-end">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody id="cuerpoFacturas">
                                    <tr>
                                        <td colspan="8" class="text-center text-secondary py-2">Cargando facturas...</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>