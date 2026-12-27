<div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Datos del plan</h3>
                            <div class="card-tools">
                                <a href="<?= e(url_app('plan_form.php?id=' . (int) $plan['id'])) ?>" class="btn btn-primary btn-sm">
                                    <i class="bi bi-pencil"></i> Editar
                                </a>
                            </div>
                        </div>
                        <div class="card-body">
                            <dl class="row mb-0 small ficha-datos">
                                <dt class="col-sm-3">Cliente</dt>
                                <dd class="col-sm-9">
                                    <a href="<?= e(url_app('cliente_ver.php?id=' . (int) $plan['cliente_id'])) ?>"><?= e($plan['razon_social']) ?></a>
                                    <span class="text-secondary"> · <?= e($plan['ruc']) ?></span>
                                </dd>
                                <dt class="col-sm-3">Concepto</dt>
                                <dd class="col-sm-9"><?= e($plan['concepto']) ?></dd>
                                <dt class="col-sm-3">Monto</dt>
                                <dd class="col-sm-9"><?= e(plan_formato_monto((string) $plan['monto'], (string) $plan['moneda'])) ?></dd>
                                <dt class="col-sm-3">Moneda</dt>
                                <dd class="col-sm-9"><?= e($plan['moneda']) ?></dd>
                                <dt class="col-sm-3">Periodicidad</dt>
                                <dd class="col-sm-9"><?= e(plan_etiqueta_periodicidad((string) $plan['periodicidad'])) ?></dd>
                                <dt class="col-sm-3">Día de vencimiento</dt>
                                <dd class="col-sm-9"><?= (int) $plan['dia_vencimiento'] ?></dd>
                                <dt class="col-sm-3">Fecha de inicio</dt>
                                <dd class="col-sm-9"><?= e(formato_fecha((string) $plan['fecha_inicio'])) ?></dd>
                                <dt class="col-sm-3">Aviso</dt>
                                <dd class="col-sm-9"><?= (int) $plan['dias_aviso'] ?> días antes</dd>
                                <dt class="col-sm-3">Estado</dt>
                                <dd class="col-sm-9">
                                    <span class="badge <?= e(plan_clase_estado((string) $plan['estado'])) ?>">
                                        <?= e(plan_etiqueta_estado((string) $plan['estado'])) ?>
                                    </span>
                                </dd>
                                <dt class="col-sm-3">Registrado</dt>
                                <dd class="col-sm-9"><?= e(formato_fecha((string) $plan['created_at'], true)) ?></dd>
                                <dt class="col-sm-3">Actualizado</dt>
                                <dd class="col-sm-9"><?= e(formato_fecha((string) $plan['updated_at'], true)) ?></dd>
                            </dl>
                        </div>
                        <div class="card-footer d-flex gap-2">
                            <a href="<?= e(url_app('planes.php')) ?>" class="btn btn-outline-secondary btn-sm" title="Volver al listado">Volver</a>
                            <a href="<?= e(url_app('plan_form.php?cliente_id=' . (int) $plan['cliente_id'])) ?>" class="btn btn-outline-primary btn-sm" title="Otro plan de este cliente">Otro plan</a>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Cobros del plan</h3>
                            <div class="card-tools">
                                <span class="cantidad-registros"><?= e(texto_cantidad_registros(count($cobrosPlan))) ?></span>
                            </div>
                        </div>
                        <div class="card-body table-responsive p-0">
                            <table class="table table-sm table-hover table-striped align-middle mb-0 tabla-cobros">
                                <thead>
                                    <tr>
                                        <th>Periodo</th>
                                        <th>Monto</th>
                                        <th>Saldo</th>
                                        <th>Vence</th>
                                        <th>Estado</th>
                                        <th class="text-end">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($cobrosPlan === []): ?>
                                        <tr>
                                            <td colspan="6" class="text-center text-secondary py-2">Este plan aún no tiene cobros generados.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($cobrosPlan as $cobroPlan): ?>
                                            <tr>
                                                <td><?= e($cobroPlan['periodo_etiqueta']) ?></td>
                                                <td><?= e(plan_formato_monto((string) $cobroPlan['monto'], (string) $cobroPlan['moneda'])) ?></td>
                                                <td><?= e(plan_formato_monto((string) cobro_saldo($cobroPlan), (string) $cobroPlan['moneda'])) ?></td>
                                                <td><?= e(formato_fecha((string) $cobroPlan['fecha_vencimiento'])) ?></td>
                                                <td>
                                                    <span class="badge <?= e(cobro_clase_estado((string) $cobroPlan['estado'])) ?>">
                                                        <?= e(cobro_etiqueta_estado((string) $cobroPlan['estado'])) ?>
                                                    </span>
                                                </td>
                                                <td class="text-end">
                                                    <a class="btn btn-outline-secondary btn-sm" href="<?= e(url_app('cobro_ver.php?id=' . (int) $cobroPlan['id'])) ?>" title="Ver">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>