<div class="formulario-alta">
<div class="card card-primary card-outline">
    <div class="card-header">
        <h3 class="card-title">PDF generado desde el XML</h3>
        <div class="card-tools">
            <a href="<?= e(url_app('factura_ver.php?id=' . (int) $factura['id'])) ?>" class="btn btn-outline-secondary btn-sm">Volver</a>
        </div>
    </div>
    <div class="card-body">
        <p class="mb-2 small">
            Se leyó el XML del ZIP y se generó el PDF de
            <strong><?= e((string) $factura['serie_numero']) ?></strong>
            para <?= e(rtrim((string) $factura['cliente_razon_social'], '.')) ?>.
        </p>
        <a class="btn btn-outline-primary btn-sm" href="<?= e(url_app('factura_pdf_archivo.php?id=' . (int) $factura['id'])) ?>" target="_blank" rel="noopener">
            <i class="bi bi-file-earmark-pdf"></i> Ver PDF
        </a>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Enlace cifrado de descarga</h3>
    </div>
    <div class="card-body">
        <p class="mb-2 small">El cliente abre este enlace y descarga su PDF. Los datos del enlace viajan cifrados y vencen en <?= (int) FACTURA_PDF_DIAS_ENLACE ?> días.</p>
        <input type="text" class="form-control form-control-sm mb-2" id="enlacePdfFactura" value="<?= e($enlace) ?>" readonly>
        <div class="d-flex justify-content-end gap-2">
            <button type="button" class="btn btn-outline-primary btn-sm" id="copiarEnlacePdfFactura">Copiar</button>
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
        <p class="mb-2 small">Se envía con la sesión de WhatsApp que ya tienes abierta. No se abre otra ventana de WhatsApp Web.</p>
        <label class="form-label" for="telefonoWhatsapp">Teléfono del cliente</label>
        <div class="input-group input-group-sm grupo-whatsapp">
            <input
                type="text"
                class="form-control form-control-sm campo-telefono-whatsapp"
                id="telefonoWhatsapp"
                maxlength="20"
                inputmode="tel"
                placeholder="999888777"
                value="<?= e($telefono) ?>"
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
        <form method="post" action="<?= e(url_app('factura_pdf_enlace.php?id=' . (int) $factura['id'])) ?>" class="formulario-espera">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="id" value="<?= (int) $factura['id'] ?>">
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
    document.getElementById('copiarEnlacePdfFactura')?.addEventListener('click', async function () {
        const campo = document.getElementById('enlacePdfFactura');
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
        const enlace = document.getElementById('enlacePdfFactura');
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

        const texto = 'Hola, descarga el PDF de tu factura ' + <?= json_encode((string) $factura['serie_numero'], JSON_UNESCAPED_UNICODE) ?> + ' de Sayge Perú:\n' + enlace.value;
        const urlApp = 'whatsapp://send?phone=' + numero + '&text=' + encodeURIComponent(texto);

        const abrirApp = document.createElement('a');
        abrirApp.href = urlApp;
        abrirApp.style.display = 'none';
        document.body.appendChild(abrirApp);
        abrirApp.click();
        abrirApp.remove();

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(texto).catch(function () {});
        }

        if (aviso) {
            aviso.textContent = 'Se usó la sesión de WhatsApp ya abierta. Si el chat no aparece, pega el mensaje copiado.';
            aviso.className = 'form-text text-success d-block';
        }
    });
</script>
