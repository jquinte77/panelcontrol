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
                                    <button type="submit" class="btn btn-primary btn-sm text-nowrap">
                                        <i class="bi bi-upload"></i> Subir y leer XML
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
                                <a href="<?= e(url_app('factura_pago_nuevo.php')) ?>" class="btn btn-primary btn-sm">
                                    <i class="bi bi-plus-lg"></i> Registrar pago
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
                                                <td class="text-end">
                                                    <a class="btn btn-outline-primary btn-sm" href="<?= e(url_app('factura_pago_archivo.php?pago_id=' . (int) $pagoSuelto['id'])) ?>" target="_blank" rel="noopener" title="Ver comprobante">
                                                        <i class="bi bi-paperclip"></i>
                                                    </a>
                                                    <a class="btn btn-outline-success btn-sm" href="<?= e(url_app('factura_pago_pendiente.php?id=' . (int) $pagoSuelto['id'])) ?>">
                                                        Relacionar factura
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Facturas cargadas</h3>
                            <div class="card-tools">
                                <span class="cantidad-registros"><?= e(texto_cantidad_registros(count($facturas))) ?></span>
                            </div>
                        </div>
                        <div class="card-body border-bottom">
                            <form class="row g-2 align-items-end" method="post" action="<?= e(url_app('facturas.php')) ?>">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <div class="col-auto">
                                    <label class="form-label" for="anio">Año</label>
                                    <select class="form-select form-select-sm filtro-anio" id="anio" name="anio">
                                        <?php foreach ($anios as $anioOpcion): ?>
                                            <option value="<?= (int) $anioOpcion ?>" <?= (int) $anioOpcion === (int) $anio ? 'selected' : '' ?>>
                                                <?= (int) $anioOpcion ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-auto">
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
                                <div class="col-md-5 col-lg-4">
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
                                <div class="col-auto">
                                    <button type="submit" name="filtrar" value="1" class="btn btn-outline-primary btn-sm">Filtrar</button>
                                </div>
                                <?php if ($busqueda !== '' || (int) $anio !== (int) date('Y') || (int) $mes !== (int) date('n')): ?>
                                    <div class="col-auto">
                                        <button type="submit" name="limpiar" value="1" class="btn btn-outline-secondary btn-sm" formnovalidate>Limpiar</button>
                                    </div>
                                <?php endif; ?>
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
                                <tbody>
                                    <?php if ($facturas === []): ?>
                                        <tr>
                                            <td colspan="9" class="text-center text-secondary py-2">
                                                <?php
                                                if ($busqueda !== '') {
                                                    echo 'No hay facturas que coincidan con los filtros.';
                                                } elseif ((int) $mes === 0) {
                                                    echo 'No hay facturas cargadas en el año seleccionado.';
                                                } else {
                                                    echo 'No hay facturas cargadas en el mes y año seleccionados.';
                                                }
                                                ?>
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($facturas as $factura): ?>
                                            <?php
                                            $facturaId = (int) $factura['id'];
                                            $items = $itemsPorFactura[$facturaId] ?? [];
                                            $pagoFactura = $pagosPorFactura[$facturaId] ?? null;
                                            $detalleId = 'detalle-factura-' . $facturaId;
                                            ?>
                                            <tr>
                                                <td class="col-fecha"><?= e(formato_fecha((string) $factura['fecha_emision'])) ?></td>
                                                <td><?= e((string) $factura['serie_numero']) ?></td>
                                                <td><?= e((string) $factura['cliente_razon_social']) ?></td>
                                                <td><?= e((string) $factura['cliente_documento']) ?></td>
                                                <td class="col-moneda"><?= e((string) $factura['moneda']) ?></td>
                                                <td class="text-end col-importe"><?= e(factura_importe($factura['total'])) ?></td>
                                                <td>
                                                    <?php if ($pagoFactura): ?>
                                                        <span class="badge text-bg-success">Pagado</span>
                                                    <?php else: ?>
                                                        <span class="badge text-bg-warning">Pendiente</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-end">
                                                    <button
                                                        type="button"
                                                        class="btn btn-outline-primary btn-sm btn-detalle-factura"
                                                        data-detalle="<?= e($detalleId) ?>"
                                                        aria-expanded="false"
                                                        aria-controls="<?= e($detalleId) ?>"
                                                        title="Ver contenido vendido"
                                                    >
                                                        <i class="bi bi-chevron-down"></i>
                                                    </button>
                                                    <a class="btn btn-outline-secondary btn-sm" href="<?= e(url_app('factura_ver.php?id=' . $facturaId)) ?>" title="Ver">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                    <a class="btn btn-outline-primary btn-sm" href="<?= e(url_app('factura_pdf_enlace.php?id=' . $facturaId)) ?>" title="Generar PDF y enviar enlace">
                                                        <i class="bi bi-file-earmark-pdf"></i>
                                                    </a>
                                                    <a class="btn btn-outline-success btn-sm" href="<?= e(url_app('factura_pago.php?id=' . $facturaId)) ?>" title="<?= $pagoFactura ? 'Ver o actualizar pago' : 'Registrar pago' ?>">
                                                        <i class="bi bi-cash-coin"></i>
                                                    </a>
                                                    <?php if ($pagoFactura): ?>
                                                        <a class="btn btn-outline-primary btn-sm" href="<?= e(url_app('factura_pago_archivo.php?id=' . $facturaId)) ?>" target="_blank" rel="noopener" title="Ver comprobante">
                                                            <i class="bi bi-paperclip"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                            <tr class="fila-detalle-factura d-none" id="<?= e($detalleId) ?>">
                                                <td colspan="9">
                                                    <?php if ($items === []): ?>
                                                        <div class="detalle-venta-vacio">Esta factura no tiene detalle de venta.</div>
                                                    <?php else: ?>
                                                        <table class="table table-sm mb-0 tabla-detalle-venta">
                                                            <thead>
                                                                <tr>
                                                                    <th>Ítem</th>
                                                                    <th>Descripción</th>
                                                                    <th>Unidad</th>
                                                                    <th class="text-end">Cantidad</th>
                                                                    <th class="text-end">Precio unit.</th>
                                                                    <th class="text-end">Total</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                <?php foreach ($items as $item): ?>
                                                                    <tr>
                                                                        <td><?= (int) $item['item'] ?></td>
                                                                        <td><?= e((string) $item['descripcion']) ?></td>
                                                                        <td><?= e((string) ($item['unidad'] ?: '—')) ?></td>
                                                                        <td class="text-end"><?= e(number_format((float) $item['cantidad'], 2, '.', ',')) ?></td>
                                                                        <td class="text-end"><?= e(number_format((float) $item['precio_unitario'], 2, '.', ',')) ?></td>
                                                                        <td class="text-end"><?= e(number_format((float) $item['total'], 2, '.', ',')) ?></td>
                                                                    </tr>
                                                                <?php endforeach; ?>
                                                            </tbody>
                                                        </table>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>