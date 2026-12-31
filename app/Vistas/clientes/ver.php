<div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Datos del cliente</h3>
                            <div class="card-tools">
                                <a href="<?= e(url_app('plan_form.php?cliente_id=' . (int) $cliente['id'])) ?>" class="btn btn-outline-primary btn-sm" title="Plan de cobro">
                                    <i class="bi bi-plus-lg"></i> Plan
                                </a>
                                <a href="<?= e(url_app('cliente_form.php?id=' . (int) $cliente['id'])) ?>" class="btn btn-primary btn-sm">
                                    <i class="bi bi-pencil"></i> Editar
                                </a>
                            </div>
                        </div>
                        <div class="card-body">
                            <dl class="row mb-0 small ficha-datos">
                                <dt class="col-sm-3">RUC</dt>
                                <dd class="col-sm-9"><?= e($cliente['ruc']) ?></dd>
                                <dt class="col-sm-3">Razón social</dt>
                                <dd class="col-sm-9"><?= e($cliente['razon_social']) ?></dd>
                                <dt class="col-sm-3">Teléfono</dt>
                                <dd class="col-sm-9"><?= e($cliente['telefono'] ?: '—') ?></dd>
                                <dt class="col-sm-3">Correo</dt>
                                <dd class="col-sm-9"><?= e($cliente['correo'] ?: '—') ?></dd>
                                <dt class="col-sm-3">Registrado</dt>
                                <dd class="col-sm-9"><?= e(formato_fecha((string) $cliente['created_at'], true)) ?></dd>
                                <dt class="col-sm-3">Actualizado</dt>
                                <dd class="col-sm-9"><?= e(formato_fecha((string) $cliente['updated_at'], true)) ?></dd>
                            </dl>
                        </div>
                        <div class="card-footer d-flex gap-2">
                            <a href="<?= e(url_app('clientes.php')) ?>" class="btn btn-outline-secondary btn-sm" title="Volver al listado">Volver</a>
                            <a href="<?= e(url_app('plan_form.php?cliente_id=' . (int) $cliente['id'])) ?>" class="btn btn-outline-primary btn-sm" title="Nuevo plan">Nuevo</a>
                            <button
                                type="button"
                                class="btn btn-outline-danger btn-sm"
                                data-bs-toggle="modal"
                                data-bs-target="#modalEliminar"
                            >
                                <i class="bi bi-trash"></i> Eliminar
                            </button>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Planes de cobro</h3>
                            <div class="card-tools">
                                <span class="cantidad-registros"><?= e(texto_cantidad_registros(count($planesCliente))) ?></span>
                            </div>
                        </div>
                        <div class="card-body table-responsive p-0">
                            <table class="table table-sm table-hover table-striped align-middle mb-0 tabla-planes">
                                <thead>
                                    <tr>
                                        <th>Concepto</th>
                                        <th>Monto</th>
                                        <th>Periodicidad</th>
                                        <th>Vence</th>
                                        <th>Inicio</th>
                                        <th>Aviso</th>
                                        <th>Estado</th>
                                        <th class="text-end">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($planesCliente === []): ?>
                                        <tr>
                                            <td colspan="8" class="text-center text-secondary py-2">Este cliente aún no tiene un plan de cobro.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($planesCliente as $planCliente): ?>
                                            <tr>
                                                <td><?= e($planCliente['concepto']) ?></td>
                                                <td><?= e(plan_formato_monto((string) $planCliente['monto'], (string) $planCliente['moneda'])) ?></td>
                                                <td><?= e(plan_etiqueta_periodicidad((string) $planCliente['periodicidad'])) ?></td>
                                                <td>Día <?= (int) $planCliente['dia_vencimiento'] ?></td>
                                                <td><?= e(formato_fecha((string) $planCliente['fecha_inicio'])) ?></td>
                                                <td><?= (int) $planCliente['dias_aviso'] ?> días</td>
                                                <td>
                                                    <span class="badge <?= e(plan_clase_estado((string) $planCliente['estado'])) ?>">
                                                        <?= e(plan_etiqueta_estado((string) $planCliente['estado'])) ?>
                                                    </span>
                                                </td>
                                                <td class="text-end text-nowrap">
                                                    <a class="btn btn-outline-secondary btn-sm" href="<?= e(url_app('plan_ver.php?id=' . (int) $planCliente['id'])) ?>" title="Ver">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                    <a class="btn btn-outline-primary btn-sm" href="<?= e(url_app('plan_form.php?id=' . (int) $planCliente['id'])) ?>" title="Editar">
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

                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Cobros</h3>
                            <div class="card-tools">
                                <span class="cantidad-registros"><?= e(texto_cantidad_registros(count($cobrosCliente))) ?></span>
                            </div>
                        </div>
                        <div class="card-body table-responsive p-0">
                            <table class="table table-sm table-hover table-striped align-middle mb-0 tabla-cobros">
                                <thead>
                                    <tr>
                                        <th>Concepto</th>
                                        <th>Periodo</th>
                                        <th>Monto</th>
                                        <th>Saldo</th>
                                        <th>Vence</th>
                                        <th>Estado</th>
                                        <th class="text-end">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($cobrosCliente === []): ?>
                                        <tr>
                                            <td colspan="7" class="text-center text-secondary py-2">Este cliente aún no tiene cobros generados.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($cobrosCliente as $cobroCliente): ?>
                                            <tr>
                                                <td><?= e($cobroCliente['concepto']) ?></td>
                                                <td><?= e($cobroCliente['periodo_etiqueta']) ?></td>
                                                <td><?= e(plan_formato_monto((string) $cobroCliente['monto'], (string) $cobroCliente['moneda'])) ?></td>
                                                <td><?= e(plan_formato_monto((string) cobro_saldo($cobroCliente), (string) $cobroCliente['moneda'])) ?></td>
                                                <td><?= e(formato_fecha((string) $cobroCliente['fecha_vencimiento'])) ?></td>
                                                <td>
                                                    <span class="badge <?= e(cobro_clase_estado((string) $cobroCliente['estado'])) ?>">
                                                        <?= e(cobro_etiqueta_estado((string) $cobroCliente['estado'])) ?>
                                                    </span>
                                                </td>
                                                <td class="text-end text-nowrap">
                                                    <a class="btn btn-outline-secondary btn-sm" href="<?= e(url_app('cobro_ver.php?id=' . (int) $cobroCliente['id'])) ?>" title="Ver">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                    <button
                                                        type="button"
                                                        class="btn btn-outline-danger btn-sm"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#modalEliminarCobro"
                                                        data-id="<?= (int) $cobroCliente['id'] ?>"
                                                        data-nombre="<?= e($cliente['razon_social'] . ' · ' . $cobroCliente['concepto'] . ' · ' . $cobroCliente['periodo_etiqueta']) ?>"
                                                        data-pagos="<?= (float) $cobroCliente['monto_pagado'] > 0 ? '1' : '0' ?>"
                                                        title="Eliminar"
                                                    >
                                                        <i class="bi bi-trash"></i> Eliminar
                                                    </button>
                                                </td>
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
                                        <input type="hidden" name="id" id="eliminarCobroId" value="">
                                        <input type="hidden" name="volver" value="cliente_ver.php">
                                        <input type="hidden" name="volver_id" value="<?= (int) $cliente['id'] ?>">
                                        <p class="mb-2">¿Eliminar el cobro <strong id="eliminarCobroNombre"></strong>? Si fue emitido por error, ese periodo no se volverá a generar.</p>
                                        <p class="mb-0 text-danger d-none" id="eliminarCobroPagos">Este cobro tiene pagos registrados. También se eliminarán esos pagos y sus comprobantes.</p>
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
                        document.getElementById('modalEliminarCobro')?.addEventListener('show.bs.modal', function (event) {
                            const boton = event.relatedTarget;
                            document.getElementById('eliminarCobroId').value = boton?.getAttribute('data-id') || '';
                            document.getElementById('eliminarCobroNombre').textContent = boton?.getAttribute('data-nombre') || '';
                            document.getElementById('eliminarCobroPagos')?.classList.toggle('d-none', boton?.getAttribute('data-pagos') !== '1');
                        });
                    </script>

                    <div class="modal fade" id="modalEliminar" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <form method="post" action="<?= e(url_app('cliente_eliminar.php')) ?>">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Eliminar cliente</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                                    </div>
                                    <div class="modal-body">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="id" value="<?= (int) $cliente['id'] ?>">
                                        <p class="mb-0">¿Eliminar a <strong><?= e($cliente['razon_social']) ?></strong>?</p>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                                        <button type="submit" class="btn btn-danger btn-sm">Eliminar</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>