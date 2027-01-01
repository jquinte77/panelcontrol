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
                            <form class="row g-2 align-items-end formulario-listado-ajax" method="post" action="<?= e(url_app('pagos.php')) ?>" data-listado="cobros">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="orden" id="ordenCobros" value="<?= e($orden ?? 'vence') ?>">
                                <input type="hidden" name="dir" id="dirCobros" value="<?= e($dir ?? 'asc') ?>">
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
                                        <div class="<?= ($busqueda !== '' || ($estadosFiltro ?? []) !== [] || (int) $anio !== (int) date('Y') || (int) $mes !== (int) date('n')) ? '' : 'd-none' ?>" id="limpiarCobrosCaja">
                                            <button type="submit" name="limpiar" value="1" class="btn btn-outline-secondary btn-sm" formnovalidate>Limpiar</button>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                        <div class="card-body table-responsive p-0">
                            <table class="table table-sm table-hover table-striped align-middle mb-0 tabla-cobros tabla-cobros-listado tabla-orden">
                                <thead>
                                    <tr>
                                        <?php
                                        $columnasOrden = [
                                            'cliente' => 'Cliente',
                                            'concepto' => 'Concepto',
                                            'periodo' => 'Periodo',
                                            'monto' => 'Monto',
                                            'saldo' => 'Saldo',
                                            'aviso' => 'Aviso',
                                            'vence' => 'Vence',
                                            'estado' => 'Estado',
                                        ];
                                        $ordenActual = $orden ?? 'vence';
                                        $dirActual = $dir ?? 'asc';
                                        foreach ($columnasOrden as $clave => $etiqueta):
                                            $activa = $ordenActual === $clave;
                                            $aria = $activa ? ($dirActual === 'desc' ? 'descending' : 'ascending') : 'none';
                                            $icono = !$activa ? 'bi-arrow-down-up' : ($dirActual === 'desc' ? 'bi-sort-down' : 'bi-sort-up');
                                        ?>
                                            <th aria-sort="<?= e($aria) ?>">
                                                <button type="button" class="btn-ordenar<?= $activa ? ' activo' : '' ?>" data-orden="<?= e($clave) ?>" title="Ordenar por <?= e($etiqueta) ?>">
                                                    <?= e($etiqueta) ?>
                                                    <i class="bi <?= e($icono) ?>" aria-hidden="true"></i>
                                                </button>
                                            </th>
                                        <?php endforeach; ?>
                                        <th class="text-end">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody id="cuerpoCobros">
                                    <?php if ($cobros === []): ?>
                                        <tr>
                                            <td colspan="9" class="text-center text-secondary py-2">
                                                <?= ($busqueda === '' && ($estadosFiltro ?? []) === []) ? 'No hay cobros del mes y año seleccionados.' : 'No hay cobros que coincidan con la búsqueda.' ?>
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
                                                    <button
                                                        type="button"
                                                        class="btn btn-outline-danger btn-sm"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#modalEliminarCobro"
                                                        data-id="<?= (int) $cobro['id'] ?>"
                                                        data-nombre="<?= e($cobro['razon_social'] . ' · ' . $cobro['concepto'] . ' · ' . $cobro['periodo_etiqueta']) ?>"
                                                        data-pagos="<?= (float) $cobro['monto_pagado'] > 0 ? '1' : '0' ?>"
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