<div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Datos del cobro</h3>
                        </div>
                        <div class="card-body">
                            <dl class="row mb-0 small ficha-datos">
                                <dt class="col-sm-3">Cliente</dt>
                                <dd class="col-sm-9">
                                    <a href="<?= e(url_app('cliente_ver.php?id=' . (int) $cobro['cliente_id'])) ?>"><?= e($cobro['razon_social']) ?></a>
                                    <span class="text-secondary"> · <?= e($cobro['ruc']) ?></span>
                                </dd>
                                <dt class="col-sm-3">Correo</dt>
                                <dd class="col-sm-9"><?= e($cobro['correo'] ?: 'Sin correo') ?></dd>
                                <dt class="col-sm-3">Concepto</dt>
                                <dd class="col-sm-9"><?= e($cobro['concepto']) ?></dd>
                                <dt class="col-sm-3">Periodo</dt>
                                <dd class="col-sm-9"><?= e($cobro['periodo_etiqueta']) ?></dd>
                                <dt class="col-sm-3">Monto</dt>
                                <dd class="col-sm-9"><?= e(plan_formato_monto((string) $cobro['monto'], (string) $cobro['moneda'])) ?></dd>
                                <dt class="col-sm-3">Pagado</dt>
                                <dd class="col-sm-9"><?= e(plan_formato_monto((string) $cobro['monto_pagado'], (string) $cobro['moneda'])) ?></dd>
                                <dt class="col-sm-3">Saldo</dt>
                                <dd class="col-sm-9"><?= e(plan_formato_monto((string) $saldo, (string) $cobro['moneda'])) ?></dd>
                                <dt class="col-sm-3">Fecha de aviso</dt>
                                <dd class="col-sm-9"><?= e(formato_fecha((string) $cobro['fecha_aviso'])) ?></dd>
                                <dt class="col-sm-3">Vencimiento</dt>
                                <dd class="col-sm-9"><?= e(formato_fecha((string) $cobro['fecha_vencimiento'])) ?></dd>
                                <dt class="col-sm-3">Estado</dt>
                                <dd class="col-sm-9">
                                    <span class="badge <?= e(cobro_clase_estado((string) $cobro['estado'])) ?>">
                                        <?= e(cobro_etiqueta_estado((string) $cobro['estado'])) ?>
                                    </span>
                                </dd>
                                <dt class="col-sm-3">Solicitud enviada</dt>
                                <dd class="col-sm-9"><?= e($cobro['fecha_solicitud'] ? formato_fecha((string) $cobro['fecha_solicitud'], true) : 'Todavía no') ?></dd>
                                <dt class="col-sm-3">Destinatario</dt>
                                <dd class="col-sm-9"><?= e($cobro['destinatario_aviso'] ?: '—') ?></dd>
                                <dt class="col-sm-3">Asunto</dt>
                                <dd class="col-sm-9"><?= e($cobro['asunto_aviso'] ?: '—') ?></dd>
                                <?php if (!empty($cobro['ultimo_error_aviso'])): ?>
                                    <dt class="col-sm-3">Aviso pendiente</dt>
                                    <dd class="col-sm-9"><?= e((string) $cobro['ultimo_error_aviso']) ?></dd>
                                <?php endif; ?>
                            </dl>
                        </div>
                        <div class="card-footer d-flex flex-wrap gap-2">
                            <a href="<?= e(url_app('pagos.php')) ?>" class="btn btn-outline-secondary btn-sm" title="Volver al listado">Volver</a>
                            <?php if ($cobro['estado'] !== 'pagado'): ?>
                                <form method="post" action="<?= e(url_app('cobro_ver.php?id=' . (int) $cobro['id'])) ?>" class="formulario-espera">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $cobro['id'] ?>">
                                    <input type="hidden" name="accion" value="aviso">
                                    <input type="hidden" name="tipo" value="<?= $cobro['fecha_solicitud'] ? ($cobro['fecha_vencimiento'] < date('Y-m-d') ? 'mora' : 'recordatorio') : 'solicitud' ?>">
                                    <button type="submit" class="btn btn-outline-primary btn-sm" title="Enviar aviso">
                                        <i class="bi bi-envelope"></i> Aviso
                                    </button>
                                </form>
                            <?php endif; ?>
                            <button
                                type="button"
                                class="btn btn-outline-danger btn-sm"
                                data-bs-toggle="modal"
                                data-bs-target="#modalEliminarCobro"
                                title="Eliminar"
                            >
                                <i class="bi bi-trash"></i> Eliminar
                            </button>
                        </div>
                    </div>

                    <?php if ($saldo > 0): ?>
                    <div class="card card-primary card-outline">
                        <div class="card-header">
                            <h3 class="card-title">Registrar pago</h3>
                        </div>
                        <div class="card-body">
                            <?php if (isset($errores['formulario'])): ?>
                                <div class="alert alert-danger py-1"><?= e($errores['formulario']) ?></div>
                            <?php endif; ?>
                            <form method="post" action="<?= e(url_app('cobro_ver.php?id=' . (int) $cobro['id'])) ?>" enctype="multipart/form-data" class="formulario-espera formulario-cobro-pago" novalidate>
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="id" value="<?= (int) $cobro['id'] ?>">
                                <input type="hidden" name="accion" value="pago">
                                <div class="row g-2">
                                    <div class="col-6 col-md-3">
                                        <label class="form-label" for="fecha_pago">Fecha</label>
                                        <input type="text" class="form-control form-control-sm campo-fecha<?= isset($errores['fecha_pago']) ? ' is-invalid' : '' ?>" id="fecha_pago" name="fecha_pago" value="<?= e(formato_fecha((string) $pago['fecha_pago'])) ?>" placeholder="dd/mm/yyyy" maxlength="10" autocomplete="off" required>
                                        <?php if (isset($errores['fecha_pago'])): ?>
                                            <div class="invalid-feedback"><?= e($errores['fecha_pago']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <label class="form-label" for="monto">Monto</label>
                                        <input type="text" class="form-control form-control-sm campo-monto campo-decimal<?= isset($errores['monto']) ? ' is-invalid' : '' ?>" id="monto" name="monto" value="<?= e($pago['monto']) ?>" inputmode="decimal" autocomplete="off" required>
                                        <?php if (isset($errores['monto'])): ?>
                                            <div class="invalid-feedback"><?= e($errores['monto']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <label class="form-label" for="medio_pago">Medio de pago</label>
                                        <select class="form-select form-select-sm<?= isset($errores['medio_pago']) ? ' is-invalid' : '' ?>" id="medio_pago" name="medio_pago" required>
                                            <?php foreach (cobro_medios_pago() as $codigo => $etiqueta): ?>
                                                <option value="<?= e($codigo) ?>" <?= $pago['medio_pago'] === $codigo ? 'selected' : '' ?>><?= e($etiqueta) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <?php if (isset($errores['medio_pago'])): ?>
                                            <div class="invalid-feedback"><?= e($errores['medio_pago']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <label class="form-label" for="factura_id">Factura emitida</label>
                                        <select class="form-select form-select-sm<?= isset($errores['factura_id']) ? ' is-invalid' : '' ?>" id="factura_id" name="factura_id">
                                            <option value="">Sin factura todavía</option>
                                            <?php foreach ($facturas as $factura): ?>
                                                <option value="<?= (int) $factura['id'] ?>" <?= (string) $factura['id'] === (string) $pago['factura_id'] ? 'selected' : '' ?>>
                                                    <?= e($factura['serie_numero'] . ' · ' . formato_fecha((string) $factura['fecha_emision'])) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <?php if (isset($errores['factura_id'])): ?>
                                            <div class="invalid-feedback"><?= e($errores['factura_id']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label" for="comprobante">Comprobante JPG o PNG</label>
                                        <input type="file" class="form-control form-control-sm campo-comprobante<?= isset($errores['comprobante']) ? ' is-invalid' : '' ?>" id="comprobante" name="comprobante" accept=".jpg,.jpeg,.png,image/jpeg,image/png" required>
                                        <?php if (isset($errores['comprobante'])): ?>
                                            <div class="invalid-feedback d-block"><?= e($errores['comprobante']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label" for="nota">Nota</label>
                                        <input type="text" class="form-control form-control-sm<?= isset($errores['nota']) ? ' is-invalid' : '' ?>" id="nota" name="nota" value="<?= e($pago['nota']) ?>" maxlength="255">
                                        <?php if (isset($errores['nota'])): ?>
                                            <div class="invalid-feedback"><?= e($errores['nota']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="d-flex gap-2 mt-2">
                                    <button type="submit" class="btn btn-primary btn-sm" title="Guardar pago">Guardar</button>
                                </div>
                            </form>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Pagos registrados</h3>
                            <div class="card-tools">
                                <span class="cantidad-registros"><?= e(texto_cantidad_registros(count($pagos))) ?></span>
                            </div>
                        </div>
                        <div class="card-body table-responsive p-0">
                            <table class="table table-sm table-striped align-middle mb-0 tabla-cobros">
                                <thead>
                                    <tr>
                                        <th>Fecha</th>
                                        <th>Monto</th>
                                        <th>Medio</th>
                                        <th>Factura</th>
                                        <th>Comprobante</th>
                                        <th>Nota</th>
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
                                                <td><?= e(plan_formato_monto((string) $pagoFila['monto'], (string) $cobro['moneda'])) ?></td>
                                                <td><?= e(cobro_etiqueta_medio((string) $pagoFila['medio_pago'])) ?></td>
                                                <td>
                                                    <?php if (!empty($pagoFila['factura_id'])): ?>
                                                        <a href="<?= e(url_app('factura_ver.php?id=' . (int) $pagoFila['factura_id'])) ?>"><?= e((string) $pagoFila['serie_numero']) ?></a>
                                                    <?php else: ?>
                                                        —
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if (!empty($pagoFila['archivo'])): ?>
                                                        <a class="btn btn-outline-primary btn-sm" href="<?= e(url_app('cobro_pago_archivo.php?id=' . (int) $pagoFila['id'])) ?>" target="_blank" rel="noopener" title="Ver comprobante">
                                                            <i class="bi bi-paperclip"></i>
                                                        </a>
                                                    <?php else: ?>
                                                        —
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= e($pagoFila['nota'] ?: '—') ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Constancias del cliente</h3>
                            <div class="card-tools">
                                <span class="cantidad-registros"><?= e(texto_cantidad_registros(count($constancias))) ?></span>
                            </div>
                        </div>
                        <div class="card-body table-responsive p-0">
                            <table class="table table-sm table-striped align-middle mb-0 tabla-cobros">
                                <thead>
                                    <tr>
                                        <th>Fecha</th>
                                        <th>Monto</th>
                                        <th>Medio</th>
                                        <th>Archivo</th>
                                        <th>Estado</th>
                                        <th>Nota</th>
                                        <th class="text-end">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($constancias === []): ?>
                                        <tr>
                                            <td colspan="7" class="text-center text-secondary py-2">El cliente todavía no envió una constancia.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($constancias as $constanciaFila): ?>
                                            <tr>
                                                <td><?= e(formato_fecha((string) $constanciaFila['fecha_pago'])) ?></td>
                                                <td><?= e(plan_formato_monto((string) $constanciaFila['monto'], (string) $cobro['moneda'])) ?></td>
                                                <td><?= e(cobro_etiqueta_medio((string) $constanciaFila['medio_pago'])) ?></td>
                                                <td>
                                                    <a class="btn btn-outline-primary btn-sm" href="<?= e(url_app('constancia_archivo.php?id=' . (int) $constanciaFila['id'])) ?>" target="_blank" rel="noopener" title="Ver constancia">
                                                        <i class="bi bi-paperclip"></i>
                                                    </a>
                                                </td>
                                                <td><?= e(constancia_etiqueta_estado((string) $constanciaFila['estado'])) ?></td>
                                                <td><?= e($constanciaFila['nota'] ?: '—') ?></td>
                                                <td class="text-end text-nowrap">
                                                    <?php if ($constanciaFila['estado'] === 'pendiente'): ?>
                                                        <form method="post" action="<?= e(url_app('cobro_ver.php?id=' . (int) $cobro['id'])) ?>" class="d-inline" onsubmit="return confirm('¿Validas este pago? El cobro se actualizará con esta constancia.');">
                                                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                                            <input type="hidden" name="id" value="<?= (int) $cobro['id'] ?>">
                                                            <input type="hidden" name="accion" value="validar_constancia">
                                                            <input type="hidden" name="constancia_id" value="<?= (int) $constanciaFila['id'] ?>">
                                                            <button type="submit" class="btn btn-outline-success btn-sm" title="Validar pago">
                                                                <i class="bi bi-check-lg"></i>
                                                            </button>
                                                        </form>
                                                        <form method="post" action="<?= e(url_app('cobro_ver.php?id=' . (int) $cobro['id'])) ?>" class="d-inline" onsubmit="return confirm('¿Rechazas esta constancia? El cobro seguirá pendiente.');">
                                                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                                            <input type="hidden" name="id" value="<?= (int) $cobro['id'] ?>">
                                                            <input type="hidden" name="accion" value="rechazar_constancia">
                                                            <input type="hidden" name="constancia_id" value="<?= (int) $constanciaFila['id'] ?>">
                                                            <button type="submit" class="btn btn-outline-danger btn-sm" title="Rechazar constancia">
                                                                <i class="bi bi-x-lg"></i>
                                                            </button>
                                                        </form>
                                                    <?php else: ?>
                                                        —
                                                    <?php endif; ?>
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
                            <h3 class="card-title">Avisos por correo</h3>
                            <div class="card-tools">
                                <span class="cantidad-registros"><?= e(texto_cantidad_registros(count($avisos))) ?></span>
                            </div>
                        </div>
                        <div class="card-body table-responsive p-0">
                            <table class="table table-sm table-striped align-middle mb-0 tabla-cobros">
                                <thead>
                                    <tr>
                                        <th>Fecha</th>
                                        <th>Tipo</th>
                                        <th>Destinatario</th>
                                        <th>Asunto</th>
                                        <th>Resultado</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($avisos === []): ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-secondary py-2">Todavía no se envió un aviso. El proceso automático lo hará en la fecha de aviso.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($avisos as $aviso): ?>
                                            <tr>
                                                <td><?= e(formato_fecha((string) $aviso['created_at'], true)) ?></td>
                                                <td><?= e(cobro_tipos_aviso()[$aviso['tipo']] ?? $aviso['tipo']) ?></td>
                                                <td><?= e($aviso['destinatario'] ?: '—') ?></td>
                                                <td><?= e((string) $aviso['asunto']) ?></td>
                                                <td><?= e((string) $aviso['resultado']) ?><?= $aviso['detalle'] ? ' · ' . e((string) $aviso['detalle']) : '' ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="modal fade" id="modalEliminarCobro" tabindex="-1" aria-labelledby="modalEliminarCobroTitulo" aria-hidden="true">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <form method="post" action="<?= e(url_app('cobro_eliminar.php')) ?>">
                                    <div class="modal-header">
                                        <h5 class="modal-title" id="modalEliminarCobroTitulo">Eliminar cobro</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                                    </div>
                                    <div class="modal-body">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="id" value="<?= (int) $cobro['id'] ?>">
                                        <input type="hidden" name="volver" value="cobro_ver.php">
                                        <p class="mb-2">¿Eliminar el cobro <strong><?= e($cobro['razon_social'] . ' · ' . $cobro['concepto'] . ' · ' . $cobro['periodo_etiqueta']) ?></strong>? Si fue emitido por error, ese periodo no se volverá a generar.</p>
                                        <?php if ((float) $cobro['monto_pagado'] > 0): ?>
                                            <p class="mb-0 text-danger">Este cobro tiene pagos registrados. También se eliminarán esos pagos y sus comprobantes.</p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                                        <button type="submit" class="btn btn-danger btn-sm">Eliminar</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>