<div class="formulario-alta">
<div class="card card-primary card-outline">
    <div class="card-header">
        <h3 class="card-title">Enlace de actualización</h3>
    </div>
    <div class="card-body">
        <p class="mb-2 small">Envía este enlace al cliente para que actualice su teléfono y correo.</p>
        <input type="text" class="form-control form-control-sm mb-2" id="enlaceContacto" value="<?= e($enlace) ?>" readonly>
        <div class="d-flex justify-content-end gap-2">
            <button type="button" class="btn btn-outline-primary btn-sm" id="copiarEnlaceContacto">Copiar</button>
            <a class="btn btn-outline-secondary btn-sm" href="<?= e($enlace) ?>" target="_blank" rel="noopener">Abrir</a>
        </div>
        <div id="copiaEnlaceAviso" class="form-text"></div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Enviar enlace por WhatsApp</h3>
    </div>
    <div class="card-body">
        <label class="form-label" for="telefonoWhatsapp">Teléfono del cliente</label>
        <div class="input-group input-group-sm grupo-whatsapp">
            <input
                type="text"
                class="form-control form-control-sm campo-telefono-whatsapp"
                id="telefonoWhatsapp"
                maxlength="20"
                inputmode="tel"
                placeholder="999888777"
            >
            <button type="button" class="btn btn-success btn-sm" id="enviarEnlaceWhatsapp">
                <i class="bi bi-whatsapp"></i> Enviar por WhatsApp
            </button>
        </div>
        <div id="whatsappAviso" class="invalid-feedback"></div>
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
        <form method="post" action="<?= e(url_app('cliente_contacto.php')) ?>" class="formulario-espera">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <label class="form-label" for="correo">Correo del cliente</label>
            <input
                type="email"
                class="form-control form-control-sm campo-correo-alta<?= isset($errores['correo']) ? ' is-invalid' : '' ?>"
                id="correo"
                name="correo"
                value="<?= e($correo) ?>"
                maxlength="255"
                required
            >
            <div class="d-flex justify-content-end mt-2">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="bi bi-envelope"></i> Enviar enlace
                </button>
            </div>
            <?php if (isset($errores['correo'])): ?>
                <div class="invalid-feedback d-block"><?= e($errores['correo']) ?></div>
            <?php endif; ?>
        </form>
    </div>
</div>
</div>
<script>
    document.getElementById('copiarEnlaceContacto')?.addEventListener('click', async function () {
        const campo = document.getElementById('enlaceContacto');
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

    document.getElementById('enviarEnlaceWhatsapp')?.addEventListener('click', function () {
        const campo = document.getElementById('telefonoWhatsapp');
        const aviso = document.getElementById('whatsappAviso');
        const enlace = document.getElementById('enlaceContacto');
        if (!campo || !enlace) {
            return;
        }

        let numero = campo.value.replace(/\D/g, '');
        if (numero.length === 9) {
            numero = '51' + numero;
        }

        if (!/^51\d{9}$/.test(numero) && !/^\d{10,15}$/.test(numero)) {
            campo.classList.add('is-invalid');
            if (aviso) {
                aviso.textContent = 'Ingresa un teléfono válido.';
                aviso.classList.add('d-block');
            }
            campo.focus();
            return;
        }

        campo.classList.remove('is-invalid');
        if (aviso) {
            aviso.textContent = '';
            aviso.classList.remove('d-block');
        }

        const texto = 'Hola, actualiza tu teléfono y correo en Sayge Perú:\n' + enlace.value;
        window.open('https://wa.me/' + numero + '?text=' + encodeURIComponent(texto), '_blank', 'noopener');
    });
</script>
