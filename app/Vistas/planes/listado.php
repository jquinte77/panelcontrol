<div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Planes de cobro</h3>
                            <div class="card-tools d-flex align-items-center gap-2">
                                <span class="cantidad-registros" id="cantidadPlanes"><?= e(texto_cantidad_registros(count($planes))) ?></span>
                                <a href="<?= e(url_app('plan_form.php')) ?>" class="btn btn-primary btn-sm" title="Nuevo plan">
                                    <i class="bi bi-plus-lg"></i> Nuevo
                                </a>
                            </div>
                        </div>
                        <div class="card-body border-bottom">
                            <form class="row g-2 align-items-center formulario-listado-ajax" method="post" action="<?= e(url_app('planes.php')) ?>" data-listado="planes">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <div class="col-12 col-md">
                                    <label class="visually-hidden" for="q">Buscar</label>
                                    <input
                                        type="search"
                                        class="form-control form-control-sm"
                                        id="q"
                                        name="q"
                                        value="<?= e($busqueda) ?>"
                                        placeholder="Buscar por RUC, razón social o concepto"
                                    >
                                </div>
                                <div class="col-6 col-md-3 col-lg-2">
                                    <label class="visually-hidden" for="estado">Estado</label>
                                    <select class="form-select form-select-sm" id="estado" name="estado">
                                        <option value="">Todos los estados</option>
                                        <?php foreach (plan_estados() as $codigo => $etiqueta): ?>
                                            <option value="<?= e($codigo) ?>" <?= $estado === $codigo ? 'selected' : '' ?>><?= e($etiqueta) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-6 col-md-auto">
                                    <div class="d-flex gap-2 filtro-acciones">
                                        <button type="submit" name="filtrar" value="1" class="btn btn-outline-primary btn-sm">Buscar</button>
                                        <div class="<?= ($busqueda !== '' || $estado !== '') ? '' : 'd-none' ?>" id="limpiarPlanesCaja">
                                            <button type="submit" name="limpiar" value="1" class="btn btn-outline-secondary btn-sm" formnovalidate>Limpiar</button>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                        <div class="card-body table-responsive p-0">
                            <table class="table table-sm table-hover table-striped align-middle mb-0 tabla-planes">
                                <thead>
                                    <tr>
                                        <th>Cliente</th>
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
                                <tbody id="cuerpoPlanes">
                                    <?php if ($planes === []): ?>
                                        <tr>
                                            <td colspan="9" class="text-center text-secondary py-2">
                                                <?= ($busqueda === '' && $estado === '') ? 'Aún no hay planes de cobro registrados.' : 'No hay planes que coincidan con la búsqueda.' ?>
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($planes as $plan): ?>
                                            <tr>
                                                <td>
                                                    <a href="<?= e(url_app('cliente_ver.php?id=' . (int) $plan['cliente_id'])) ?>"><?= e($plan['razon_social']) ?></a>
                                                </td>
                                                <td><?= e($plan['concepto']) ?></td>
                                                <td><?= e(plan_formato_monto((string) $plan['monto'], (string) $plan['moneda'])) ?></td>
                                                <td><?= e(plan_etiqueta_periodicidad((string) $plan['periodicidad'])) ?></td>
                                                <td>Día <?= (int) $plan['dia_vencimiento'] ?></td>
                                                <td><?= e(formato_fecha((string) $plan['fecha_inicio'])) ?></td>
                                                <td><?= (int) $plan['dias_aviso'] ?> días</td>
                                                <td>
                                                    <span class="badge <?= e(plan_clase_estado((string) $plan['estado'])) ?>">
                                                        <?= e(plan_etiqueta_estado((string) $plan['estado'])) ?>
                                                    </span>
                                                </td>
                                                <td class="text-end text-nowrap">
                                                    <a class="btn btn-outline-secondary btn-sm" href="<?= e(url_app('plan_ver.php?id=' . (int) $plan['id'])) ?>" title="Ver">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                    <a class="btn btn-outline-primary btn-sm" href="<?= e(url_app('plan_form.php?id=' . (int) $plan['id'])) ?>" title="Editar">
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