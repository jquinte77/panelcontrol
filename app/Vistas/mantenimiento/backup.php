<div class="card card-primary card-outline">
    <div class="card-header">
        <h3 class="card-title"><?= e($infoBackup['titulo']) ?></h3>
    </div>
    <div class="card-body">
        <p class="mb-2 small"><?= e($infoBackup['descripcion']) ?></p>
        <p class="mb-2 small">
            Los archivos se guardan en
            <code><?= e($infoBackup['ruta_relativa']) ?></code>
            y desde aquí puedes descargarlos.
        </p>
        <form method="post" action="<?= e(url_app($rutaFormulario)) ?>" class="formulario-espera">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="accion" value="crear">
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="bi bi-download"></i> Crear backup
            </button>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Backups guardados</h3>
        <div class="card-tools">
            <span class="cantidad-registros"><?= e(texto_cantidad_registros(count($backups))) ?></span>
        </div>
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-sm table-hover table-striped align-middle mb-0">
            <thead>
                <tr>
                    <th>Archivo</th>
                    <th>Ruta</th>
                    <th>Fecha</th>
                    <th>Tamaño</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($backups === []): ?>
                    <tr>
                        <td colspan="5" class="text-center text-secondary py-2"><?= e($infoBackup['vacio']) ?></td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($backups as $backup): ?>
                        <tr>
                            <td><?= e($backup['nombre']) ?></td>
                            <td><code><?= e($backup['ruta_relativa']) ?></code></td>
                            <td><?= e(formato_fecha($backup['fecha'], true)) ?></td>
                            <td><?= e($backup['tamano_texto']) ?></td>
                            <td class="text-end text-nowrap">
                                <a
                                    href="<?= e(url_app('backup_descargar.php?tipo=' . rawurlencode($tipoBackup) . '&archivo=' . rawurlencode($backup['nombre']))) ?>"
                                    class="btn btn-outline-primary btn-sm"
                                    download="<?= e($backup['nombre']) ?>"
                                    title="Descargar backup"
                                >
                                    <i class="bi bi-download"></i>
                                </a>
                                <form
                                    method="post"
                                    action="<?= e(url_app($rutaFormulario)) ?>"
                                    class="d-inline"
                                    onsubmit="return confirm('¿Eliminas este backup?');"
                                >
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="accion" value="eliminar">
                                    <input type="hidden" name="archivo" value="<?= e($backup['nombre']) ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm" title="Eliminar backup">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
