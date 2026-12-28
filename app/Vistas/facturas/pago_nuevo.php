<div class="card card-primary card-outline">
    <div class="card-header">
        <h3 class="card-title"><?= !empty($pagoExistente) ? 'Editar pago' : 'Registrar pago' ?></h3>
        <div class="card-tools">
            <a href="<?= e(url_app('factura_pagos.php')) ?>" class="btn btn-outline-secondary btn-sm">Volver</a>
        </div>
    </div>
    <div class="card-body">
        <?php if (isset($errores['formulario'])): ?>
            <div class="alert alert-danger py-1"><?= e($errores['formulario']) ?></div>
        <?php endif; ?>

        <p class="mb-2 small text-secondary"><?= !empty($pagoExistente) ? 'Actualiza los datos del pago. La factura se relaciona después.' : 'Guarda el comprobante ahora. La factura se relaciona después.' ?></p>

        <form method="post" action="<?= e(url_app(!empty($pagoExistente) ? 'factura_pago_nuevo.php?id=' . (int) $pagoExistente['id'] : 'factura_pago_nuevo.php')) ?>" enctype="multipart/form-data" class="formulario-pago-factura formulario-pago-nuevo formulario-espera" id="formularioPagoFactura" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <?php if (!empty($pagoExistente)): ?>
                <input type="hidden" name="id" value="<?= (int) $pagoExistente['id'] ?>">
            <?php endif; ?>
            <div class="row g-2">
                <div class="col-6 col-md-auto grupo-fecha-pago">
                    <label class="form-label" for="fecha_pago">Fecha de pago</label>
                    <input type="text" class="form-control form-control-sm campo-fecha<?= isset($errores['fecha_pago']) ? ' is-invalid' : '' ?>" id="fecha_pago" name="fecha_pago" value="<?= e(formato_fecha((string) $pago['fecha_pago'])) ?>" placeholder="dd/mm/yyyy" maxlength="10" autocomplete="off" required>
                    <?php if (isset($errores['fecha_pago'])): ?>
                        <div class="invalid-feedback"><?= e($errores['fecha_pago']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="col-6 col-md-auto grupo-monto-pago">
                    <label class="form-label" for="monto">Monto</label>
                    <input type="text" class="form-control form-control-sm campo-monto campo-decimal<?= isset($errores['monto']) ? ' is-invalid' : '' ?>" id="monto" name="monto" value="<?= e((string) $pago['monto']) ?>" inputmode="decimal" autocomplete="off" required>
                    <?php if (isset($errores['monto'])): ?>
                        <div class="invalid-feedback"><?= e($errores['monto']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="col-6 col-md-auto">
                    <label class="form-label" for="medio_pago">Medio de pago</label>
                    <select class="form-select form-select-sm combo-medio<?= isset($errores['medio_pago']) ? ' is-invalid' : '' ?>" id="medio_pago" name="medio_pago" required>
                        <?php foreach (cobro_medios_pago() as $codigo => $etiqueta): ?>
                            <option value="<?= e($codigo) ?>" <?= $pago['medio_pago'] === $codigo ? 'selected' : '' ?>><?= e($etiqueta) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errores['medio_pago'])): ?>
                        <div class="invalid-feedback"><?= e($errores['medio_pago']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="col-6">
                    <label class="form-label" for="nota">Nota</label>
                    <input type="text" class="form-control form-control-sm<?= isset($errores['nota']) ? ' is-invalid' : '' ?>" id="nota" name="nota" value="<?= e((string) $pago['nota']) ?>" maxlength="255">
                    <?php if (isset($errores['nota'])): ?>
                        <div class="invalid-feedback"><?= e($errores['nota']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="col-12">
                    <label class="form-label" for="comprobante">Comprobante JPG, PNG o PDF</label>
                    <input type="file" class="form-control form-control-sm campo-comprobante<?= isset($errores['comprobante']) ? ' is-invalid' : '' ?>" id="comprobante" name="comprobante" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" <?= !empty($pagoExistente) ? '' : 'required' ?>>
                    <?php if (isset($errores['comprobante'])): ?>
                        <div class="invalid-feedback d-block"><?= e($errores['comprobante']) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($pagoExistente)): ?>
                        <div class="form-text">Si no eliges otro archivo, se conserva el comprobante actual: <?= e((string) $pagoExistente['archivo_original']) ?></div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="d-flex gap-2 mt-2">
                <button type="button" class="btn btn-primary btn-sm" id="btnConfirmarPago">
                    <i class="bi bi-check-lg"></i> Guardar
                </button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="modalConfirmarPago" tabindex="-1" aria-labelledby="modalConfirmarPagoTitulo" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalConfirmarPagoTitulo">Confirmar pago</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2"><?= !empty($pagoExistente) ? '¿Confirmas la actualización del pago?' : '¿Confirmas el registro del pago? La factura se podrá relacionar después.' ?></p>
                <dl class="row mb-0 small">
                    <dt class="col-4">Fecha</dt>
                    <dd class="col-8" id="confirmarFechaPago">—</dd>
                    <dt class="col-4">Monto</dt>
                    <dd class="col-8" id="confirmarMontoPago">—</dd>
                    <dt class="col-4">Medio</dt>
                    <dd class="col-8" id="confirmarMedioPago">—</dd>
                    <dt class="col-4">Comprobante</dt>
                    <dd class="col-8" id="confirmarArchivoPago">—</dd>
                </dl>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary btn-sm" form="formularioPagoFactura">Confirmar</button>
            </div>
        </div>
    </div>
</div>
<script>
    (function () {
        const formulario = document.getElementById('formularioPagoFactura');
        const modal = document.getElementById('modalConfirmarPago');
        const boton = document.getElementById('btnConfirmarPago');
        const fecha = document.getElementById('fecha_pago');
        const monto = document.getElementById('monto');
        const medio = document.getElementById('medio_pago');
        const archivo = document.getElementById('comprobante');
        const nota = document.getElementById('nota');
        const archivoActual = <?= json_encode((string) ($pagoExistente['archivo_original'] ?? ''), JSON_UNESCAPED_UNICODE) ?>;
        const archivoObligatorio = archivoActual === '';

        const marcar = function (campo, mensaje) {
            if (!campo) {
                return;
            }
            campo.classList.toggle('is-invalid', mensaje !== '');
            let aviso = campo.parentElement.querySelector('.invalid-feedback');
            if (!aviso) {
                aviso = document.createElement('div');
                aviso.className = 'invalid-feedback';
                campo.insertAdjacentElement('afterend', aviso);
            }
            aviso.textContent = mensaje;
            aviso.classList.toggle('d-block', mensaje !== '');
        };

        const fechaValida = function (valor) {
            const partes = /^(\d{2})\/(\d{2})\/(\d{4})$/.exec(valor.trim());
            if (!partes) {
                return false;
            }
            const dia = Number(partes[1]);
            const mes = Number(partes[2]);
            const anio = Number(partes[3]);
            const fechaCampo = new Date(anio, mes - 1, dia);
            return fechaCampo.getFullYear() === anio && fechaCampo.getMonth() === mes - 1 && fechaCampo.getDate() === dia;
        };

        const validar = function () {
            let primero = null;
            const revisar = function (campo, mensaje) {
                marcar(campo, mensaje);
                if (mensaje !== '' && primero === null) {
                    primero = campo;
                }
            };

            revisar(fecha, fechaValida(fecha.value) ? '' : 'Ingresa una fecha de pago válida.');

            let valorMonto = monto.value.trim().replace(/\s/g, '');
            if (valorMonto.includes(',') && !valorMonto.includes('.')) {
                valorMonto = valorMonto.replace(',', '.');
            }
            revisar(monto, /^\d+(\.\d{1,2})?$/.test(valorMonto) && Number(valorMonto) > 0 ? '' : 'El monto debe ser mayor que cero.');
            revisar(medio, medio.value !== '' ? '' : 'Selecciona el medio de pago.');

            const comprobante = archivo.files?.[0];
            let mensajeArchivo = '';
            if (!comprobante) {
                mensajeArchivo = archivoObligatorio ? 'Adjunta el comprobante JPG, PNG o PDF que envió el cliente.' : '';
            } else if (!/\.(jpg|jpeg|png|pdf)$/i.test(comprobante.name)) {
                mensajeArchivo = 'El comprobante debe ser JPG, PNG o PDF.';
            } else if (comprobante.size <= 0) {
                mensajeArchivo = 'El comprobante está vacío.';
            } else if (comprobante.size > 8388608) {
                mensajeArchivo = 'El comprobante no puede superar 8 MB.';
            }
            revisar(archivo, mensajeArchivo);
            revisar(nota, nota.value.length > 255 ? 'La nota no puede superar 255 caracteres.' : '');

            if (primero) {
                primero.focus();
                return false;
            }
            return true;
        };

        boton?.addEventListener('click', function () {
            if (!validar()) {
                return;
            }
            document.getElementById('confirmarFechaPago').textContent = fecha.value;
            document.getElementById('confirmarMontoPago').textContent = monto.value;
            document.getElementById('confirmarMedioPago').textContent = medio.selectedOptions?.[0]?.textContent || '—';
            document.getElementById('confirmarArchivoPago').textContent = archivo.files?.[0]?.name || archivoActual || 'Sin archivo';
            bootstrap.Modal.getOrCreateInstance(modal).show();
        });

        formulario?.addEventListener('submit', function (evento) {
            if (!validar()) {
                evento.preventDefault();
            }
        });
    })();
</script>
