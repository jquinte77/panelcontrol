<div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Datos de la factura</h3>
                            <div class="card-tools">
                                <a href="<?= e(url_app('factura_pdf_enlace.php?id=' . (int) $factura['id'])) ?>" class="btn btn-outline-primary btn-sm">
                                    PDF
                                </a>
                                <a href="<?= e(url_app('factura_pago.php?id=' . (int) $factura['id'])) ?>" class="btn btn-outline-success btn-sm" title="<?= ($saldo ?? 0) > 0 ? 'Registrar pago' : 'Ver pagos' ?>">
                                    Pago
                                </a>
                                <a href="<?= e(url_app('facturas.php')) ?>" class="btn btn-outline-secondary btn-sm">Volver</a>
                            </div>
                        </div>
                        <div class="card-body table-responsive p-0">
                            <table class="table table-sm table-striped mb-0">
                                <tbody>
                                    <tr>
                                        <th>Tipo</th>
                                        <td><?= e(factura_tipo_nombre((string) $factura['tipo_documento'])) ?></td>
                                        <th>Serie-número</th>
                                        <td><?= e((string) $factura['serie_numero']) ?></td>
                                    </tr>
                                    <tr>
                                        <th>Fecha</th>
                                        <td><?= e(formato_fecha((string) $factura['fecha_emision'])) ?> <?= e((string) ($factura['hora_emision'] ?? '')) ?></td>
                                        <th>Moneda</th>
                                        <td><?= e((string) $factura['moneda']) ?></td>
                                    </tr>
                                    <tr>
                                        <th>Emisor</th>
                                        <td><?= e((string) $factura['emisor_razon_social']) ?></td>
                                        <th>RUC emisor</th>
                                        <td><?= e((string) $factura['emisor_ruc']) ?></td>
                                    </tr>
                                    <tr>
                                        <th>Cliente</th>
                                        <td><?= e((string) $factura['cliente_razon_social']) ?></td>
                                        <th>Documento</th>
                                        <td><?= e((string) $factura['cliente_documento']) ?></td>
                                    </tr>
                                    <tr>
                                        <th>Dirección</th>
                                        <td><?= e((string) ($factura['cliente_direccion'] ?: '—')) ?></td>
                                        <th>Forma de pago</th>
                                        <td><?= e((string) ($factura['forma_pago'] ?: '—')) ?></td>
                                    </tr>
                                    <tr>
                                        <th>Gravado</th>
                                        <td><?= e(factura_monto($factura['gravado'], (string) $factura['moneda'])) ?></td>
                                        <th>IGV</th>
                                        <td><?= e(factura_monto($factura['igv'], (string) $factura['moneda'])) ?></td>
                                    </tr>
                                    <tr>
                                        <th>Total</th>
                                        <td><?= e(factura_monto($factura['total'], (string) $factura['moneda'])) ?></td>
                                        <th>Archivo</th>
                                        <td><?= e((string) $factura['archivo_zip']) ?></td>
                                    </tr>
                                    <?php if (!empty($factura['nota'])): ?>
                                        <tr>
                                            <th>Nota</th>
                                            <td colspan="3"><?= e((string) $factura['nota']) ?></td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <?php
                    $pagos = $pagos ?? [];
                    $pagosSinFactura = $pagosSinFactura ?? [];
                    $errores = $errores ?? [];
                    $montoPagado = (float) ($montoPagado ?? 0);
                    $saldo = (float) ($saldo ?? $factura['total']);
                    $estadoPago = factura_pago_estado((float) $factura['total'], $montoPagado);
                    ?>
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Pagos del cliente</h3>
                            <div class="card-tools">
                                <span class="cantidad-registros"><?= e(texto_cantidad_registros(count($pagos))) ?></span>
                            </div>
                        </div>
                        <div class="card-body">
                            <?php if (isset($errores['formulario'])): ?>
                                <div class="alert alert-danger py-1"><?= e($errores['formulario']) ?></div>
                            <?php endif; ?>
                            <p class="mb-2 small">
                                <?php if ($estadoPago === 'pagado'): ?>
                                    <span class="badge text-bg-success">Pagado</span>
                                <?php elseif ($estadoPago === 'parcial'): ?>
                                    <span class="badge text-bg-info">Parcial</span>
                                <?php else: ?>
                                    <span class="badge text-bg-warning">Pendiente</span>
                                <?php endif; ?>
                                · Pagado <?= e((string) $factura['moneda']) ?> <?= e(factura_importe($montoPagado)) ?>
                                · Saldo <?= e((string) $factura['moneda']) ?> <?= e(factura_importe($saldo)) ?>
                            </p>
                            <?php if ($pagos === []): ?>
                                <p class="mb-2 small text-secondary">Todavía no se registró un comprobante de pago.</p>
                            <?php else: ?>
                                <div class="table-responsive mb-2">
                                    <table class="table table-sm table-striped align-middle mb-0">
                                        <thead>
                                            <tr>
                                                <th>Fecha</th>
                                                <th>Monto</th>
                                                <th>Medio</th>
                                                <th>Comprobante</th>
                                                <th>Nota</th>
                                            </tr>
                                        </thead>
                                        <tbody>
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
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                            <?php if ($saldo > 0): ?>
                                <a href="<?= e(url_app('factura_pago.php?id=' . (int) $factura['id'])) ?>" class="btn btn-outline-success btn-sm" title="Registrar pago">Pago</a>
                                <?php if ($pagosSinFactura !== []): ?>
                                    <form method="post" action="<?= e(url_app('factura_ver.php?id=' . (int) $factura['id'])) ?>" class="formulario-pago-factura mt-3" id="formularioRelacionarPagoFactura">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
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
                            <?php else: ?>
                                <a href="<?= e(url_app('factura_pago.php?id=' . (int) $factura['id'])) ?>" class="btn btn-outline-success btn-sm" title="Ver pagos">Ver pagos</a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Contenido vendido</h3>
                            <div class="card-tools">
                                <span class="cantidad-registros"><?= e(texto_cantidad_registros(count($items))) ?></span>
                            </div>
                        </div>
                        <div class="card-body table-responsive p-0">
                            <table class="table table-sm table-hover table-striped align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Ítem</th>
                                        <th>Código</th>
                                        <th>Descripción</th>
                                        <th>Unidad</th>
                                        <th class="text-end">Cantidad</th>
                                        <th class="text-end">Valor unit.</th>
                                        <th class="text-end">Precio unit.</th>
                                        <th class="text-end">IGV</th>
                                        <th class="text-end">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($items as $item): ?>
                                        <tr>
                                            <td><?= (int) $item['item'] ?></td>
                                            <td><?= e((string) ($item['codigo'] ?: '—')) ?></td>
                                            <td><?= e((string) $item['descripcion']) ?></td>
                                            <td><?= e((string) ($item['unidad'] ?: '—')) ?></td>
                                            <td class="text-end"><?= e(number_format((float) $item['cantidad'], 2, '.', ',')) ?></td>
                                            <td class="text-end"><?= e(number_format((float) $item['valor_unitario'], 4, '.', ',')) ?></td>
                                            <td class="text-end"><?= e(number_format((float) $item['precio_unitario'], 2, '.', ',')) ?></td>
                                            <td class="text-end"><?= e(number_format((float) $item['igv'], 2, '.', ',')) ?></td>
                                            <td class="text-end"><?= e(number_format((float) $item['total'], 2, '.', ',')) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>