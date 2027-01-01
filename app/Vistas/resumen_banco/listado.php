<div class="card card-primary card-outline">
    <div class="card-header">
        <h3 class="card-title">Subir resumen</h3>
    </div>
    <div class="card-body">
        <form method="post" action="<?= e(url_app('resumen_banco.php')) ?>" enctype="multipart/form-data" class="formulario-subir-estado">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div class="d-flex flex-wrap align-items-baseline column-gap-2 mb-1">
                <label class="form-label mb-0" for="archivo_pdf">PDF del resumen</label>
                <span class="text-secondary">Sube el resumen de operaciones del banco. Cada movimiento se guarda en las tablas del resumen, separado del estado de cuenta.</span>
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
        <h3 class="card-title">Resúmenes</h3>
        <div class="card-tools">
            <span class="cantidad-registros"><?= e(texto_cantidad_registros(count($resumenes))) ?></span>
        </div>
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-sm table-hover table-striped align-middle mb-0 tabla-resumenes-banco">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Archivo</th>
                    <th>Desde</th>
                    <th>Hasta</th>
                    <th class="text-end">Operaciones</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($resumenes === []): ?>
                    <tr>
                        <td colspan="6" class="text-center text-secondary py-2">Todavía no hay resúmenes cargados.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($resumenes as $resumen): ?>
                        <tr>
                            <td><?= e(formato_fecha((string) $resumen['created_at'], true)) ?></td>
                            <td><?= e((string) $resumen['archivo_original']) ?></td>
                            <td><?= e(!empty($resumen['fecha_desde']) ? formato_fecha((string) $resumen['fecha_desde']) : '') ?></td>
                            <td><?= e(!empty($resumen['fecha_hasta']) ? formato_fecha((string) $resumen['fecha_hasta']) : '') ?></td>
                            <td class="text-end"><?= (int) $resumen['total_operaciones'] ?></td>
                            <td class="text-end text-nowrap acciones-registro">
                                <div class="dropdown d-inline-block">
                                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" title="Acciones">
                                        <i class="bi bi-three-dots-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li>
                                            <a class="dropdown-item" href="<?= e(url_app('resumen_banco_ver.php?id=' . (int) $resumen['id'])) ?>">
                                                <i class="bi bi-list-ul me-2"></i>Ver operaciones
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item" href="<?= e(url_app('resumen_banco_archivo.php?id=' . (int) $resumen['id'])) ?>" target="_blank" rel="noopener">
                                                <i class="bi bi-file-earmark-pdf me-2"></i>Ver PDF
                                            </a>
                                        </li>
                                        <li>
                                            <button
                                                type="button"
                                                class="dropdown-item text-danger"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalEliminarResumen"
                                                data-id="<?= (int) $resumen['id'] ?>"
                                                data-nombre="<?= e((string) $resumen['archivo_original']) ?>"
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

<div class="modal fade" id="modalEliminarResumen" tabindex="-1" aria-labelledby="modalEliminarResumenTitulo" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?= e(url_app('resumen_banco_eliminar.php')) ?>" class="modal-content">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="id" id="eliminarResumenId" value="">
            <div class="modal-header">
                <h5 class="modal-title" id="modalEliminarResumenTitulo">Eliminar resumen</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                Se eliminarán el PDF y todas sus operaciones. <span id="eliminarResumenNombre"></span>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-danger btn-sm">Eliminar</button>
            </div>
        </form>
    </div>
</div>
<script>
document.getElementById('modalEliminarResumen')?.addEventListener('show.bs.modal', function (evento) {
    const boton = evento.relatedTarget;
    document.getElementById('eliminarResumenId').value = boton?.getAttribute('data-id') || '';
    document.getElementById('eliminarResumenNombre').textContent = boton?.getAttribute('data-nombre') || '';
});
</script>
