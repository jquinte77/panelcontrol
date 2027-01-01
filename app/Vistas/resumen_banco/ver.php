<?php
$filtros = $filtros ?? ['anio' => 0, 'mes' => 0, 'causal' => '', 'relacion' => '', 'q' => ''];
$hayFiltro = (int) $filtros['anio'] > 0
    || (int) $filtros['mes'] > 0
    || (string) $filtros['causal'] !== ''
    || (string) $filtros['relacion'] !== ''
    || (string) $filtros['q'] !== '';
$urlVer = url_app('resumen_banco_ver.php?id=' . (int) $resumen['id']);
?>
<div class="card card-resumen-vista">
    <div class="card-header">
        <h3 class="card-title"><?= e((string) $resumen['archivo_original']) ?></h3>
        <div class="card-tools d-flex align-items-center gap-2">
            <span class="cantidad-registros"><?= e(texto_cantidad_registros(count($operaciones))) ?></span>
            <form method="post" action="<?= e(url_app('resumen_banco_relacionar.php')) ?>" class="d-inline">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="id" value="<?= (int) $resumen['id'] ?>">
                <input type="hidden" name="anio" value="<?= (int) $filtros['anio'] ?>">
                <input type="hidden" name="mes" value="<?= (int) $filtros['mes'] ?>">
                <input type="hidden" name="causal" value="<?= e((string) $filtros['causal']) ?>">
                <input type="hidden" name="relacion" value="<?= e((string) $filtros['relacion']) ?>">
                <input type="hidden" name="q" value="<?= e((string) $filtros['q']) ?>">
                <button type="submit" class="btn btn-outline-primary btn-sm" title="Relacionar coincidencias">Relacionar</button>
            </form>
        </div>
    </div>
    <div class="card-body border-bottom filtros-resumen-fijos">
        <form class="formulario-filtro-resumen" method="get" action="<?= e($urlVer) ?>">
            <input type="hidden" name="id" value="<?= (int) $resumen['id'] ?>">
            <div class="d-flex flex-wrap gap-2 align-items-end mb-2">
                <div class="filtro-periodo-campo">
                    <label class="form-label" for="anio">Año</label>
                    <select class="form-select form-select-sm filtro-anio" id="anio" name="anio">
                        <option value="0">Todos</option>
                        <?php foreach ($anios as $anioOpcion): ?>
                            <option value="<?= (int) $anioOpcion ?>" <?= (int) $anioOpcion === (int) $filtros['anio'] ? 'selected' : '' ?>>
                                <?= (int) $anioOpcion ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filtro-periodo-campo">
                    <label class="form-label" for="mes">Mes</label>
                    <select class="form-select form-select-sm filtro-mes" id="mes" name="mes">
                        <option value="0">Todos</option>
                        <?php foreach ($meses as $mesNumero => $mesNombre): ?>
                            <option value="<?= (int) $mesNumero ?>" <?= (int) $mesNumero === (int) $filtros['mes'] ? 'selected' : '' ?>>
                                <?= e($mesNombre) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filtro-periodo-campo">
                    <label class="form-label" for="causal">Causal</label>
                    <select class="form-select form-select-sm" id="causal" name="causal">
                        <option value="">Todos</option>
                        <option value="ABONO" <?= $filtros['causal'] === 'ABONO' ? 'selected' : '' ?>>Abono</option>
                        <option value="CARGO" <?= $filtros['causal'] === 'CARGO' ? 'selected' : '' ?>>Cargo</option>
                    </select>
                </div>
                <div class="filtro-periodo-campo">
                    <label class="form-label" for="relacion">Relación</label>
                    <select class="form-select form-select-sm" id="relacion" name="relacion">
                        <option value="">Todas</option>
                        <option value="si" <?= $filtros['relacion'] === 'si' ? 'selected' : '' ?>>Relacionadas</option>
                        <option value="no" <?= $filtros['relacion'] === 'no' ? 'selected' : '' ?>>Sin relación</option>
                        <option value="factura" <?= $filtros['relacion'] === 'factura' ? 'selected' : '' ?>>Factura</option>
                        <option value="cobro" <?= $filtros['relacion'] === 'cobro' ? 'selected' : '' ?>>Cobro</option>
                    </select>
                </div>
            </div>
            <div class="d-flex gap-2 align-items-center fila-buscar-resumen">
                <input
                    type="search"
                    class="form-control form-control-sm flex-grow-1"
                    id="q"
                    name="q"
                    value="<?= e((string) $filtros['q']) ?>"
                    placeholder="Buscar por descripción, nombre, operación o relación"
                >
                <button type="submit" class="btn btn-outline-primary btn-sm text-nowrap">Buscar</button>
                <?php if ($hayFiltro): ?>
                    <a href="<?= e($urlVer) ?>" class="btn btn-outline-secondary btn-sm text-nowrap">Limpiar</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
    <div class="card-body table-responsive p-0 tabla-resumen-scroll">
        <table class="table table-sm table-hover table-striped align-middle mb-0 tabla-resumen-banco">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Descripción</th>
                    <th class="text-end col-importe-unico">Importe</th>
                    <th class="text-end col-cargo">Cargo</th>
                    <th class="text-end col-abono">Abono</th>
                    <th>Causal</th>
                    <th>Moneda</th>
                    <th>Hora</th>
                    <th>Nro. operación</th>
                    <th>Cuenta</th>
                    <th>Nombre</th>
                    <th>Relación</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($operaciones === []): ?>
                    <tr>
                        <td colspan="13" class="text-center text-secondary py-2">
                            <?= $hayFiltro ? 'No hay operaciones con esos filtros.' : 'Este PDF no tiene operaciones guardadas.' ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($operaciones as $operacion): ?>
                        <?php
                        $relacionTexto = '';
                        $relacionUrl = '';
                        if (!empty($operacion['factura_id'])) {
                            $relacionTexto = 'Factura ' . (string) $operacion['factura_serie'];
                            $relacionUrl = url_app('factura_ver.php?id=' . (int) $operacion['factura_id']);
                        } elseif (!empty($operacion['cobro_id'])) {
                            $relacionTexto = 'Cobro ' . (string) ($operacion['cobro_cliente'] ?? '');
                            $relacionUrl = url_app('cobro_ver.php?id=' . (int) $operacion['cobro_id']);
                        }
                        $cargoValor = $operacion['cargo'] ?? null;
                        $abonoValor = $operacion['abono'] ?? null;
                        if ($cargoValor === null && $abonoValor === null && isset($operacion['monto']) && $operacion['monto'] !== null) {
                            $causalTexto = strtoupper((string) ($operacion['causal'] ?? ''));
                            if (str_contains($causalTexto, 'CARGO')) {
                                $cargoValor = $operacion['monto'];
                            } elseif (str_contains($causalTexto, 'ABONO')) {
                                $abonoValor = $operacion['monto'];
                            }
                        }
                        $importeValor = $abonoValor ?? $cargoValor ?? ($operacion['monto'] ?? null);
                        ?>
                        <tr>
                            <td><?= e(!empty($operacion['fecha']) ? formato_fecha((string) $operacion['fecha']) : '') ?></td>
                            <td class="col-texto"><?= e((string) ($operacion['descripcion'] ?? '')) ?></td>
                            <td class="text-end col-importe col-importe-unico"><?= e(estado_cuenta_importe($importeValor !== null ? (float) $importeValor : null)) ?></td>
                            <td class="text-end col-importe col-cargo"><?= e(estado_cuenta_importe($cargoValor !== null ? (float) $cargoValor : null)) ?></td>
                            <td class="text-end col-importe col-abono"><?= e(estado_cuenta_importe($abonoValor !== null ? (float) $abonoValor : null)) ?></td>
                            <td><?= e((string) ($operacion['causal'] ?? '')) ?></td>
                            <td><?= e((string) ($operacion['moneda'] ?? '')) ?></td>
                            <td><?= e((string) ($operacion['hora'] ?? '')) ?></td>
                            <td><?= e((string) ($operacion['nro_operacion'] ?? '')) ?></td>
                            <td><?= e((string) ($operacion['cuenta'] ?? '')) ?></td>
                            <td class="col-texto"><?= e((string) ($operacion['nombre'] ?? '')) ?></td>
                            <td class="col-texto">
                                <?php if ($relacionUrl !== ''): ?>
                                    <a href="<?= e($relacionUrl) ?>"><?= e($relacionTexto) ?></a>
                                <?php endif; ?>
                            </td>
                            <td class="text-end text-nowrap acciones-registro">
                                <div class="dropdown d-inline-block">
                                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" title="Acciones">
                                        <i class="bi bi-three-dots-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li>
                                            <button
                                                type="button"
                                                class="dropdown-item btn-relacionar-operacion"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalRelacionarOperacion"
                                                data-id="<?= (int) $operacion['id'] ?>"
                                                data-monto="<?= e((string) ($operacion['abono'] ?? $operacion['monto'] ?? '')) ?>"
                                            >
                                                <i class="bi bi-link-45deg me-2"></i>Relacionar
                                            </button>
                                        </li>
                                        <?php if ($relacionUrl !== ''): ?>
                                            <li>
                                                <form method="post" action="<?= e(url_app('resumen_banco_relacion_quitar.php')) ?>">
                                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                                    <input type="hidden" name="resumen_id" value="<?= (int) $resumen['id'] ?>">
                                                    <input type="hidden" name="operacion_id" value="<?= (int) $operacion['id'] ?>">
                                                    <input type="hidden" name="anio" value="<?= (int) $filtros['anio'] ?>">
                                                    <input type="hidden" name="mes" value="<?= (int) $filtros['mes'] ?>">
                                                    <input type="hidden" name="causal" value="<?= e((string) $filtros['causal']) ?>">
                                                    <input type="hidden" name="relacion" value="<?= e((string) $filtros['relacion']) ?>">
                                                    <input type="hidden" name="q" value="<?= e((string) $filtros['q']) ?>">
                                                    <button type="submit" class="dropdown-item text-danger">
                                                        <i class="bi bi-x-lg me-2"></i>Quitar relación
                                                    </button>
                                                </form>
                                            </li>
                                        <?php endif; ?>
                                    </ul>
                                </div>
                            </td>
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

<div class="modal fade" id="modalRelacionarOperacion" tabindex="-1" aria-labelledby="modalRelacionarOperacionTitulo" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?= e(url_app('resumen_banco_relacion_guardar.php')) ?>" class="modal-content">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="resumen_id" value="<?= (int) $resumen['id'] ?>">
            <input type="hidden" name="operacion_id" id="relacionOperacionId" value="">
            <input type="hidden" name="anio" value="<?= (int) $filtros['anio'] ?>">
            <input type="hidden" name="mes" value="<?= (int) $filtros['mes'] ?>">
            <input type="hidden" name="causal" value="<?= e((string) $filtros['causal']) ?>">
            <input type="hidden" name="relacion" value="<?= e((string) $filtros['relacion']) ?>">
            <input type="hidden" name="q" value="<?= e((string) $filtros['q']) ?>">
            <div class="modal-header">
                <h5 class="modal-title" id="modalRelacionarOperacionTitulo">Relacionar operación</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <label class="form-label" for="relacionDocumento">Factura o cobro</label>
                <select class="form-select form-select-sm" id="relacionDocumento" name="documento" required>
                    <option value="">Elige una factura o un cobro</option>
                    <?php if ($facturas !== []): ?>
                        <optgroup label="Facturas">
                            <?php foreach ($facturas as $factura): ?>
                                <option value="factura:<?= (int) $factura['id'] ?>" data-monto="<?= e(number_format((float) $factura['total'], 2, '.', '')) ?>">
                                    <?= e((string) $factura['etiqueta']) ?>
                                </option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endif; ?>
                    <?php if ($cobros !== []): ?>
                        <optgroup label="Cobros recurrentes">
                            <?php foreach ($cobros as $cobro): ?>
                                <option value="cobro:<?= (int) $cobro['id'] ?>" data-monto="<?= e(number_format((float) $cobro['monto'], 2, '.', '')) ?>">
                                    <?= e((string) $cobro['etiqueta']) ?>
                                </option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endif; ?>
                </select>
                <input type="hidden" name="tipo" id="relacionTipo" value="">
                <input type="hidden" name="documento_id" id="relacionDocumentoId" value="">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary btn-sm">Guardar</button>
            </div>
        </form>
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
<script>
document.getElementById('modalRelacionarOperacion')?.addEventListener('show.bs.modal', function (evento) {
    const boton = evento.relatedTarget;
    const monto = boton?.getAttribute('data-monto') || '';
    document.getElementById('relacionOperacionId').value = boton?.getAttribute('data-id') || '';
    const selector = document.getElementById('relacionDocumento');
    if (!selector) {
        return;
    }
    selector.value = '';
    Array.from(selector.options).forEach(function (opcion) {
        if (!opcion.value) {
            opcion.hidden = false;
            return;
        }
        opcion.hidden = monto !== '' && opcion.getAttribute('data-monto') !== monto;
    });
    const visibles = Array.from(selector.options).filter(function (opcion) {
        return opcion.value && !opcion.hidden;
    });
    if (visibles.length === 0) {
        Array.from(selector.options).forEach(function (opcion) {
            opcion.hidden = false;
        });
    }
});
document.getElementById('modalRelacionarOperacion')?.querySelector('form')?.addEventListener('submit', function () {
    const valor = document.getElementById('relacionDocumento')?.value || '';
    const partes = valor.split(':');
    document.getElementById('relacionTipo').value = partes[0] || '';
    document.getElementById('relacionDocumentoId').value = partes[1] || '';
});
</script>
