<div class="card">
    <div class="card-header">
        <h3 class="card-title"><?= e((string) $resumen['archivo_original']) ?></h3>
        <div class="card-tools">
            <span class="cantidad-registros"><?= e(texto_cantidad_registros(count($operaciones))) ?></span>
        </div>
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-sm table-hover table-striped align-middle mb-0 tabla-resumen-banco">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Descripción</th>
                    <th>Causal</th>
                    <th>Moneda</th>
                    <th class="text-end">Cargo</th>
                    <th class="text-end">Abono</th>
                    <th>Hora</th>
                    <th>Nro. operación</th>
                    <th>Cuenta</th>
                    <th>Nombre</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($operaciones === []): ?>
                    <tr>
                        <td colspan="10" class="text-center text-secondary py-2">Este PDF no tiene operaciones guardadas.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($operaciones as $operacion): ?>
                        <tr>
                            <td><?= e(!empty($operacion['fecha']) ? formato_fecha((string) $operacion['fecha']) : '') ?></td>
                            <td class="col-texto"><?= e((string) ($operacion['descripcion'] ?? '')) ?></td>
                            <td><?= e((string) ($operacion['causal'] ?? '')) ?></td>
                            <td><?= e((string) ($operacion['moneda'] ?? '')) ?></td>
                            <td class="text-end"><?= e(estado_cuenta_importe(isset($operacion['cargo']) && $operacion['cargo'] !== null ? (float) $operacion['cargo'] : null)) ?></td>
                            <td class="text-end"><?= e(estado_cuenta_importe(isset($operacion['abono']) && $operacion['abono'] !== null ? (float) $operacion['abono'] : null)) ?></td>
                            <td><?= e((string) ($operacion['hora'] ?? '')) ?></td>
                            <td><?= e((string) ($operacion['nro_operacion'] ?? '')) ?></td>
                            <td><?= e((string) ($operacion['cuenta'] ?? '')) ?></td>
                            <td class="col-texto"><?= e((string) ($operacion['nombre'] ?? '')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card-footer d-flex gap-2">
        <a href="<?= e(url_app('resumen_banco.php')) ?>" class="btn btn-outline-secondary btn-sm" title="Volver al listado">Volver</a>
        <a href="<?= e(url_app('resumen_banco_archivo.php?id=' . (int) $resumen['id'])) ?>" class="btn btn-outline-primary btn-sm" target="_blank" rel="noopener" title="Ver PDF">
            <i class="bi bi-file-earmark-pdf"></i> PDF
        </a>
        <button
            type="button"
            class="btn btn-outline-danger btn-sm btn-eliminar-texto"
            data-bs-toggle="modal"
            data-bs-target="#modalEliminarResumen"
            title="Eliminar"
        >
            <i class="bi bi-trash"></i> <span class="etiqueta-eliminar">Eliminar</span>
        </button>
    </div>
</div>

<div class="modal fade" id="modalEliminarResumen" tabindex="-1" aria-labelledby="modalEliminarResumenTitulo" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?= e(url_app('resumen_banco_eliminar.php')) ?>" class="modal-content">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="id" value="<?= (int) $resumen['id'] ?>">
            <div class="modal-header">
                <h5 class="modal-title" id="modalEliminarResumenTitulo">Eliminar resumen</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                Se eliminarán el PDF y todas sus operaciones.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-danger btn-sm">Eliminar</button>
            </div>
        </form>
    </div>
</div>
