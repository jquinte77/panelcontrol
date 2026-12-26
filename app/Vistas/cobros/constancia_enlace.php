<div class="formulario-alta">
<div class="card card-primary card-outline">
    <div class="card-header">
        <h3 class="card-title">Enlace de constancia</h3>
    </div>
    <div class="card-body">
        <p class="mb-2 small">Envía este enlace al cliente para que registre la foto, el recorte o el PDF de su pago. El cobro se valida después, desde esta pantalla.</p>
        <input type="text" class="form-control form-control-sm mb-2" id="enlaceConstancia" value="<?= e($enlace) ?>" readonly>
        <div class="d-flex justify-content-end gap-2">
            <button type="button" class="btn btn-outline-primary btn-sm" id="copiarEnlaceConstancia">Copiar</button>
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
        <form method="post" action="<?= e(url_app('cliente_constancia.php')) ?>" class="formulario-espera">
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

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Constancias recibidas</h3>
        <div class="card-tools">
            <span class="cantidad-registros"><?= e(texto_cantidad_registros(count($constancias))) ?></span>
        </div>
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-sm table-hover table-striped align-middle mb-0 tabla-cobros">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Cliente</th>
                    <th>Cobro</th>
                    <th>Monto</th>
                    <th>Medio</th>
                    <th>Archivo</th>
                    <th>Estado</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($constancias === []): ?>
                    <tr>
                        <td colspan="8" class="text-center text-secondary py-2">Todavía no hay constancias enviadas.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($constancias as $constancia): ?>
                        <tr>
                            <td><?= e(formato_fecha((string) $constancia['fecha_pago'])) ?></td>
                            <td>
                                <a href="<?= e(url_app('cliente_ver.php?id=' . (int) $constancia['cliente_id'])) ?>"><?= e($constancia['razon_social']) ?></a>
                            </td>
                            <td>
                                <a href="<?= e(url_app('cobro_ver.php?id=' . (int) $constancia['cobro_id'])) ?>"><?= e($constancia['concepto'] . ' · ' . $constancia['periodo_etiqueta']) ?></a>
                            </td>
                            <td><?= e(plan_formato_monto((string) $constancia['monto'], (string) $constancia['moneda'])) ?></td>
                            <td><?= e(cobro_etiqueta_medio((string) $constancia['medio_pago'])) ?></td>
                            <td>
                                <a class="btn btn-outline-primary btn-sm" href="<?= e(url_app('constancia_archivo.php?id=' . (int) $constancia['id'])) ?>" target="_blank" rel="noopener" title="Ver constancia">
                                    <i class="bi bi-paperclip"></i>
                                </a>
                            </td>
                            <td><?= e(constancia_etiqueta_estado((string) $constancia['estado'])) ?></td>
                            <td class="text-end text-nowrap">
                                <?php if ($constancia['estado'] === 'pendiente'): ?>
                                    <form method="post" action="<?= e(url_app('cliente_constancia.php')) ?>" class="d-inline" onsubmit="return confirm('¿Validas este pago? El cobro se actualizará con esta constancia.');">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="accion" value="validar">
                                        <input type="hidden" name="id" value="<?= (int) $constancia['id'] ?>">
                                        <button type="submit" class="btn btn-outline-success btn-sm" title="Validar pago">
                                            <i class="bi bi-check-lg"></i>
                                        </button>
                                    </form>
                                    <form method="post" action="<?= e(url_app('cliente_constancia.php')) ?>" class="d-inline" onsubmit="return confirm('¿Rechazas esta constancia? El cobro seguirá pendiente.');">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="accion" value="rechazar">
                                        <input type="hidden" name="id" value="<?= (int) $constancia['id'] ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm" title="Rechazar constancia">
                                            <i class="bi bi-x-lg"></i>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<script>
    document.getElementById('copiarEnlaceConstancia')?.addEventListener('click', async function () {
        const campo = document.getElementById('enlaceConstancia');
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
        const enlace = document.getElementById('enlaceConstancia');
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

        const texto = 'Hola, envía tu constancia de pago en Sayge Perú:\n' + enlace.value;
        window.open('https://wa.me/' + numero + '?text=' + encodeURIComponent(texto), '_blank', 'noopener');
    });
</script>
