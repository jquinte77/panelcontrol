<div class="card card-primary card-outline">
    <div class="card-header">
        <h3 class="card-title">Enlace de alta</h3>
    </div>
    <div class="card-body">
        <p class="mb-2 small">Envía este enlace al cliente para que complete su registro.</p>
        <div class="input-group input-group-sm mb-2">
            <input type="text" class="form-control form-control-sm" id="enlaceAlta" value="<?= e($enlace) ?>" readonly>
            <button type="button" class="btn btn-outline-primary btn-sm" id="copiarEnlaceAlta">Copiar</button>
            <a class="btn btn-outline-secondary btn-sm" href="<?= e($enlace) ?>" target="_blank" rel="noopener">Abrir</a>
        </div>
        <div id="copiaEnlaceAviso" class="form-text"></div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Enviar enlace por correo</h3>
    </div>
    <div class="card-body">
        <?php if (isset($errores['formulario'])): ?>
            <div class="alert alert-danger py-1"><?= e($errores['formulario']) ?></div>
        <?php endif; ?>
        <form method="post" action="<?= e(url_app('cliente_alta.php')) ?>" class="formulario-espera">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div class="row g-2 align-items-end">
                <div class="col-md-6">
                    <label class="form-label" for="correo">Correo del cliente</label>
                    <input
                        type="email"
                        class="form-control form-control-sm<?= isset($errores['correo']) ? ' is-invalid' : '' ?>"
                        id="correo"
                        name="correo"
                        value="<?= e($correo) ?>"
                        maxlength="255"
                        required
                    >
                    <?php if (isset($errores['correo'])): ?>
                        <div class="invalid-feedback"><?= e($errores['correo']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-envelope"></i> Enviar enlace
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
<script>
    document.getElementById('copiarEnlaceAlta')?.addEventListener('click', async function () {
        const campo = document.getElementById('enlaceAlta');
        const aviso = document.getElementById('copiaEnlaceAviso');
        if (!campo) {
            return;
        }

        try {
            await navigator.clipboard.writeText(campo.value);
            if (aviso) {
                aviso.textContent = 'Enlace copiado.';
                aviso.className = 'form-text text-success';
            }
        } catch {
            campo.select();
            if (aviso) {
                aviso.textContent = 'Copia el enlace seleccionado.';
                aviso.className = 'form-text text-secondary';
            }
        }
    });
</script>
