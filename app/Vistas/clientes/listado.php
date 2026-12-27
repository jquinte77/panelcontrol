<div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Clientes</h3>
                            <div class="card-tools d-flex align-items-center gap-2">
                                <span class="cantidad-registros" id="cantidadClientes"><?= e(texto_cantidad_registros(count($clientes))) ?></span>
                                <a href="<?= e(url_app('cliente_alta.php')) ?>" class="btn btn-outline-primary btn-sm" title="Enlace de alta">
                                    <i class="bi bi-link-45deg"></i> Alta
                                </a>
                                <a href="<?= e(url_app('cliente_contacto.php')) ?>" class="btn btn-outline-primary btn-sm" title="Enlace de contacto">
                                    <i class="bi bi-telephone"></i> Contacto
                                </a>
                                <a href="<?= e(url_app('cliente_form.php')) ?>" class="btn btn-primary btn-sm" title="Nuevo cliente">
                                    <i class="bi bi-plus-lg"></i> Nuevo
                                </a>
                            </div>
                        </div>
                        <div class="card-body border-bottom">
                            <form class="row g-2 align-items-center formulario-listado-ajax" method="post" action="<?= e(url_app('clientes.php')) ?>" data-listado="clientes">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <div class="col">
                                    <label class="visually-hidden" for="q">Buscar</label>
                                    <input
                                        type="search"
                                        class="form-control form-control-sm"
                                        id="q"
                                        name="q"
                                        value="<?= e($busqueda) ?>"
                                        placeholder="Buscar por RUC, razón social, teléfono o correo"
                                    >
                                </div>
                                <div class="col-auto">
                                    <div class="d-flex gap-2 filtro-acciones">
                                        <button type="submit" name="filtrar" value="1" class="btn btn-outline-primary btn-sm">Buscar</button>
                                        <div class="<?= $busqueda !== '' ? '' : 'd-none' ?>" id="limpiarClientesCaja">
                                            <button type="submit" name="limpiar" value="1" class="btn btn-outline-secondary btn-sm" formnovalidate>Limpiar</button>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                        <div class="card-body table-responsive p-0">
                            <table class="table table-sm table-hover table-striped align-middle mb-0 tabla-clientes">
                                <thead>
                                    <tr>
                                        <th>RUC</th>
                                        <th>Razón social</th>
                                        <th>Teléfono</th>
                                        <th>Correo</th>
                                        <th class="text-end">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody id="cuerpoClientes">
                                    <?php if ($clientes === []): ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-secondary py-2">
                                                <?= $busqueda === '' ? 'Aún no hay clientes registrados.' : 'No hay clientes que coincidan con la búsqueda.' ?>
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($clientes as $cliente): ?>
                                            <tr>
                                                <td><?= e($cliente['ruc']) ?></td>
                                                <td><?= e($cliente['razon_social']) ?></td>
                                                <td><?= e($cliente['telefono'] ?: '—') ?></td>
                                                <td><?= e($cliente['correo'] ?: '—') ?></td>
                                                <td class="text-end text-nowrap">
                                                    <a class="btn btn-outline-secondary btn-sm" href="<?= e(url_app('cliente_ver.php?id=' . (int) $cliente['id'])) ?>" title="Ver">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                    <a class="btn btn-outline-primary btn-sm" href="<?= e(url_app('cliente_form.php?id=' . (int) $cliente['id'])) ?>" title="Editar">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                    <button
                                                        type="button"
                                                        class="btn btn-outline-danger btn-sm"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#modalEliminar"
                                                        data-id="<?= (int) $cliente['id'] ?>"
                                                        data-nombre="<?= e($cliente['razon_social']) ?>"
                                                        title="Eliminar"
                                                    >
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="modal fade" id="modalEliminar" tabindex="-1" aria-labelledby="modalEliminarTitulo" aria-hidden="true">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <form method="post" action="<?= e(url_app('cliente_eliminar.php')) ?>">
                                    <div class="modal-header">
                                        <h5 class="modal-title" id="modalEliminarTitulo">Eliminar cliente</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                                    </div>
                                    <div class="modal-body">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="id" id="eliminarId" value="">
                                        <p class="mb-0">¿Eliminar a <strong id="eliminarNombre"></strong>? Esta acción no se puede deshacer.</p>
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
                        document.getElementById('modalEliminar')?.addEventListener('show.bs.modal', function (event) {
                            const boton = event.relatedTarget;
                            document.getElementById('eliminarId').value = boton?.getAttribute('data-id') || '';
                            document.getElementById('eliminarNombre').textContent = boton?.getAttribute('data-nombre') || '';
                        });
                    </script>