<div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Aviso automático por correo</h3>
                            <div class="card-tools">
                                <form method="post" action="<?= e(url_app('proceso_cobros.php')) ?>" class="d-inline">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <button type="submit" class="btn btn-outline-primary btn-sm" title="Ejecutar ahora">Ejecutar</button>
                                </form>
                            </div>
                        </div>
                        <div class="card-body">
                            <p class="mb-0 text-secondary">
                                El cron genera el periodo y envía el aviso. También corre al abrir el panel o con Ejecutar ahora.
                                <?php if ($ultimoProceso !== null): ?>
                                    Última ejecución: <?= e(formato_fecha((string) $ultimoProceso['created_at'], true)) ?>
                                    (<?= e((string) $ultimoProceso['origen']) ?>).
                                    <?= e((string) $ultimoProceso['detalle']) ?>
                                <?php else: ?>
                                    Todavía no hay una ejecución registrada.
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Cobros</h3>
                            <div class="card-tools d-flex align-items-center gap-2">
                                <span class="cantidad-registros" id="cantidadCobros"><?= e(texto_cantidad_registros(count($cobros))) ?></span>
                                <a href="<?= e(url_app('cliente_constancia.php')) ?>" class="btn btn-outline-primary btn-sm" title="Enlace de constancia">
                                    <i class="bi bi-receipt"></i> Constancia
                                </a>
                            </div>
                        </div>
                        <div class="card-body border-bottom">
                            <form class="row g-2 align-items-center formulario-listado-ajax" method="post" action="<?= e(url_app('pagos.php')) ?>" data-listado="cobros">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <div class="col-12 col-md">
                                    <label class="visually-hidden" for="q">Buscar</label>
                                    <input
                                        type="search"
                                        class="form-control form-control-sm"
                                        id="q"
                                        name="q"
                                        value="<?= e($busqueda) ?>"
                                        placeholder="Buscar por RUC, razón social, concepto o periodo"
                                    >
                                </div>
                                <div class="col-6 col-md-4 col-lg-3">
                                    <label class="visually-hidden" for="estadoBoton">Estado</label>
                                    <div class="dropdown filtro-estados">
                                        <button
                                            class="btn btn-outline-secondary btn-sm dropdown-toggle w-100 text-start filtro-estados-boton"
                                            type="button"
                                            id="estadoBoton"
                                            data-bs-toggle="dropdown"
                                            data-bs-auto-close="outside"
                                            aria-expanded="false"
                                        ><?= e(cobro_etiqueta_filtro_estados($estadosFiltro ?? [])) ?></button>
                                        <div class="dropdown-menu p-2 filtro-estados-menu" aria-labelledby="estadoBoton">
                                            <?php foreach (cobro_estados() as $codigo => $etiqueta): ?>
                                                <label class="dropdown-item d-flex align-items-center gap-2 mb-0">
                                                    <input
                                                        class="form-check-input mt-0"
                                                        type="checkbox"
                                                        name="estado[]"
                                                        value="<?= e($codigo) ?>"
                                                        <?= in_array($codigo, $estadosFiltro ?? [], true) ? 'checked' : '' ?>
                                                    >
                                                    <span><?= e($etiqueta) ?></span>
                                                </label>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-6 col-md-auto">
                                    <div class="d-flex gap-2 filtro-acciones">
                                        <button type="submit" name="filtrar" value="1" class="btn btn-outline-primary btn-sm">Buscar</button>
                                        <div class="<?= ($busqueda !== '' || ($estadosFiltro ?? []) !== []) ? '' : 'd-none' ?>" id="limpiarCobrosCaja">
                                            <button type="submit" name="limpiar" value="1" class="btn btn-outline-secondary btn-sm" formnovalidate>Limpiar</button>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                        <div class="card-body table-responsive p-0">
                            <table class="table table-sm table-hover table-striped align-middle mb-0 tabla-cobros">
                                <thead>
                                    <tr>
                                        <th>Cliente</th>
                                        <th>Concepto</th>
                                        <th>Periodo</th>
                                        <th>Monto</th>
                                        <th>Saldo</th>
                                        <th>Aviso</th>
                                        <th>Vence</th>
                                        <th>Estado</th>
                                        <th class="text-end">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody id="cuerpoCobros">
                                    <?php if ($cobros === []): ?>
                                        <tr>
                                            <td colspan="9" class="text-center text-secondary py-2">
                                                <?= ($busqueda === '' && ($estadosFiltro ?? []) === []) ? 'Aún no hay cobros generados.' : 'No hay cobros que coincidan con la búsqueda.' ?>
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($cobros as $cobro): ?>
                                            <tr>
                                                <td>
                                                    <a href="<?= e(url_app('cliente_ver.php?id=' . (int) $cobro['cliente_id'])) ?>"><?= e($cobro['razon_social']) ?></a>
                                                </td>
                                                <td><?= e($cobro['concepto']) ?></td>
                                                <td><?= e($cobro['periodo_etiqueta']) ?></td>
                                                <td><?= e(plan_formato_monto((string) $cobro['monto'], (string) $cobro['moneda'])) ?></td>
                                                <td><?= e(plan_formato_monto((string) cobro_saldo($cobro), (string) $cobro['moneda'])) ?></td>
                                                <td><?= e(formato_fecha((string) $cobro['fecha_aviso'])) ?></td>
                                                <td><?= e(formato_fecha((string) $cobro['fecha_vencimiento'])) ?></td>
                                                <td>
                                                    <span class="badge <?= e(cobro_clase_estado((string) $cobro['estado'])) ?>">
                                                        <?= e(cobro_etiqueta_estado((string) $cobro['estado'])) ?>
                                                    </span>
                                                </td>
                                                <td class="text-end text-nowrap">
                                                    <a class="btn btn-outline-secondary btn-sm" href="<?= e(url_app('cobro_ver.php?id=' . (int) $cobro['id'])) ?>" title="Ver">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                    <?php if ($cobro['estado'] !== 'pagado'): ?>
                                                        <form method="post" action="<?= e(url_app('cobro_ver.php?id=' . (int) $cobro['id'])) ?>" class="d-inline formulario-espera">
                                                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                                            <input type="hidden" name="id" value="<?= (int) $cobro['id'] ?>">
                                                            <input type="hidden" name="accion" value="aviso">
                                                            <input type="hidden" name="tipo" value="<?= $cobro['fecha_solicitud'] ? ($cobro['fecha_vencimiento'] < date('Y-m-d') ? 'mora' : 'recordatorio') : 'solicitud' ?>">
                                                            <button type="submit" class="btn btn-outline-primary btn-sm" title="Enviar aviso">
                                                                <i class="bi bi-envelope"></i>
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>