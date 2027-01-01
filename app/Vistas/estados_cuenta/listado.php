<div class="card card-primary card-outline">
    <div class="card-header">
        <h3 class="card-title">Subir estado de cuenta</h3>
    </div>
    <div class="card-body">
        <form method="post" action="<?= e(url_app('estado_cuenta.php')) ?>" enctype="multipart/form-data" class="formulario-subir-estado">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div class="d-flex flex-wrap align-items-baseline column-gap-2 mb-1">
                <label class="form-label mb-0" for="archivo_pdf">PDF del banco</label>
                <span class="text-secondary">Sube el PDF original del banco. Si pide clave, escribe la del banco; no se guarda. No uses una copia impresa: esa copia pierde el texto.</span>
            </div>
            <div class="d-flex flex-column gap-2">
                <input
                    type="file"
                    class="form-control form-control-sm campo-archivo-pdf"
                    id="archivo_pdf"
                    name="archivo_pdf"
                    accept=".pdf,application/pdf"
                    required
                >
                <div class="fila-clave-subir">
                    <div class="input-group input-group-sm campo-clave-pdf">
                        <input
                            type="text"
                            class="form-control form-control-sm clave-pdf-oculta"
                            id="clave_pdf"
                            name="clave_pdf"
                            placeholder="Contraseña del PDF"
                            autocomplete="off"
                            autocapitalize="off"
                            autocorrect="off"
                            spellcheck="false"
                            inputmode="text"
                            data-lpignore="true"
                            data-1p-ignore="true"
                            data-bwignore="true"
                        >
                        <button type="button" class="btn btn-outline-secondary btn-ver-clave" title="Ver contraseña" aria-label="Ver contraseña" aria-pressed="false">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm text-nowrap btn-subir-estado" title="Subir y convertir">
                        <i class="bi bi-upload"></i> Subir
                    </button>
                </div>
            </div>
            <script>
            document.querySelectorAll('.btn-ver-clave').forEach(function (boton) {
                if (boton.dataset.listo === '1') {
                    return;
                }
                boton.dataset.listo = '1';
                boton.addEventListener('click', function () {
                    const campo = boton.parentElement?.querySelector('.clave-pdf-oculta, .clave-pdf-visible');
                    const icono = boton.querySelector('i');
                    if (!campo) {
                        return;
                    }
                    const visible = campo.classList.toggle('clave-pdf-visible');
                    campo.classList.toggle('clave-pdf-oculta', !visible);
                    boton.setAttribute('aria-pressed', visible ? 'true' : 'false');
                    boton.title = visible ? 'Ocultar contraseña' : 'Ver contraseña';
                    if (icono) {
                        icono.className = visible ? 'bi bi-eye-slash' : 'bi bi-eye';
                    }
                });
            });
            </script>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Estados de cuenta</h3>
        <div class="card-tools">
            <span class="cantidad-registros"><?= e(texto_cantidad_registros(count($estados))) ?></span>
        </div>
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-sm table-hover table-striped align-middle mb-0 tabla-estados-cuenta">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Archivo</th>
                    <th class="text-end">Páginas</th>
                    <th class="text-end">Líneas</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($estados === []): ?>
                    <tr>
                        <td colspan="5" class="text-center text-secondary py-2">Todavía no hay estados de cuenta cargados.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($estados as $estado): ?>
                        <tr>
                            <td><?= e(formato_fecha((string) $estado['created_at'], true)) ?></td>
                            <td><?= e((string) $estado['archivo_original']) ?></td>
                            <td class="text-end"><?= (int) $estado['paginas'] ?></td>
                            <td class="text-end"><?= (int) $estado['total_lineas'] ?></td>
                            <td class="text-end text-nowrap acciones-registro">
                                <div class="dropdown d-inline-block">
                                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" title="Acciones">
                                        <i class="bi bi-three-dots-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li>
                                            <a class="dropdown-item" href="<?= e(url_app('estado_cuenta_ver.php?id=' . (int) $estado['id'])) ?>">
                                                <i class="bi bi-list-ul me-2"></i>Ver líneas
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item" href="<?= e(url_app('estado_cuenta_archivo.php?id=' . (int) $estado['id'])) ?>" target="_blank" rel="noopener">
                                                <i class="bi bi-file-earmark-pdf me-2"></i>Ver PDF
                                            </a>
                                        </li>
                                        <li>
                                            <button
                                                type="button"
                                                class="dropdown-item text-danger"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalEliminarEstado"
                                                data-id="<?= (int) $estado['id'] ?>"
                                                data-nombre="<?= e((string) $estado['archivo_original']) ?>"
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

<div class="modal fade" id="modalEliminarEstado" tabindex="-1" aria-labelledby="modalEliminarEstadoTitulo" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?= e(url_app('estado_cuenta_eliminar.php')) ?>" class="modal-content">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="id" id="eliminarEstadoId" value="">
            <div class="modal-header">
                <h5 class="modal-title" id="modalEliminarEstadoTitulo">Eliminar estado de cuenta</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                Se eliminarán el PDF y todas sus líneas. <span id="eliminarEstadoNombre"></span>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-danger btn-sm">Eliminar</button>
            </div>
        </form>
    </div>
</div>
<script>
document.getElementById('modalEliminarEstado')?.addEventListener('show.bs.modal', function (evento) {
    const boton = evento.relatedTarget;
    document.getElementById('eliminarEstadoId').value = boton?.getAttribute('data-id') || '';
    document.getElementById('eliminarEstadoNombre').textContent = boton?.getAttribute('data-nombre') || '';
});
</script>
