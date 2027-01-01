<div class="card">
    <div class="card-header">
        <h3 class="card-title"><?= e((string) $estado['archivo_original']) ?></h3>
        <div class="card-tools">
            <span class="cantidad-registros"><?= e(texto_cantidad_registros(count($lineas))) ?></span>
        </div>
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-sm table-hover table-striped align-middle mb-0 tabla-estado-cuenta">
            <thead>
                <tr>
                    <th class="col-pagina">Pág.</th>
                    <th>Fecha proc.</th>
                    <th class="col-fecha-valor">Fecha valor</th>
                    <th>Descripción</th>
                    <th class="text-end">Importe</th>
                    <th class="text-end">Cargo</th>
                    <th class="text-end">Abono</th>
                    <th class="text-end">Saldo</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($lineas === []): ?>
                    <tr>
                        <td colspan="8" class="text-center text-secondary py-2">Este PDF no tiene líneas guardadas.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($lineas as $linea): ?>
                        <tr>
                            <td class="col-pagina"><?= (int) $linea['pagina'] ?></td>
                            <td><?= e(!empty($linea['fecha']) ? formato_fecha((string) $linea['fecha']) : '') ?></td>
                            <td class="col-fecha-valor"><?= e(!empty($linea['fecha_valor']) ? formato_fecha((string) $linea['fecha_valor']) : '') ?></td>
                            <?php
                            $descripcionVisible = trim((string) ($linea['descripcion'] ?? ''));
                            $tieneColumnas = $descripcionVisible !== ''
                                || !empty($linea['fecha'])
                                || $linea['monto'] !== null
                                || ($linea['cargo'] ?? null) !== null
                                || ($linea['abono'] ?? null) !== null
                                || $linea['saldo'] !== null;
                            ?>
                            <td class="col-texto"><?= e($tieneColumnas ? $descripcionVisible : (string) $linea['texto']) ?></td>
                            <td class="text-end"><?= e(estado_cuenta_importe($linea['monto'] !== null ? (float) $linea['monto'] : null)) ?></td>
                            <td class="text-end"><?= e(estado_cuenta_importe(isset($linea['cargo']) && $linea['cargo'] !== null ? (float) $linea['cargo'] : null)) ?></td>
                            <td class="text-end"><?= e(estado_cuenta_importe(isset($linea['abono']) && $linea['abono'] !== null ? (float) $linea['abono'] : null)) ?></td>
                            <td class="text-end"><?= e(estado_cuenta_importe($linea['saldo'] !== null ? (float) $linea['saldo'] : null)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card-footer d-flex gap-2">
        <a href="<?= e(url_app('estado_cuenta.php')) ?>" class="btn btn-outline-secondary btn-sm" title="Volver al listado">Volver</a>
        <a href="<?= e(url_app('estado_cuenta_archivo.php?id=' . (int) $estado['id'])) ?>" class="btn btn-outline-primary btn-sm" target="_blank" rel="noopener" title="Ver PDF">
            <i class="bi bi-file-earmark-pdf"></i> PDF
        </a>
        <button
            type="button"
            class="btn btn-outline-danger btn-sm btn-eliminar-texto"
            data-bs-toggle="modal"
            data-bs-target="#modalEliminarEstado"
            title="Eliminar"
        >
            <i class="bi bi-trash"></i> <span class="etiqueta-eliminar">Eliminar</span>
        </button>
    </div>
</div>

<div class="modal fade" id="modalEliminarEstado" tabindex="-1" aria-labelledby="modalEliminarEstadoTitulo" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?= e(url_app('estado_cuenta_eliminar.php')) ?>" class="modal-content">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="id" value="<?= (int) $estado['id'] ?>">
            <div class="modal-header">
                <h5 class="modal-title" id="modalEliminarEstadoTitulo">Eliminar estado de cuenta</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                Se eliminarán el PDF y todas sus líneas.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-danger btn-sm">Eliminar</button>
            </div>
        </form>
    </div>
</div>
