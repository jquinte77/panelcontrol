<!doctype html>
<html lang="es">
<head>
    <title>Constancia de pago | Sayge Perú</title>
    <?php require dirname(__DIR__) . '/layout/head.php'; ?>
</head>
<body class="login-page bg-body-secondary vista-compacta">
    <main class="alta-box">
        <div class="login-logo">
            <a href="<?= e(url_app('constancia_pago.php')) ?>"><b>Sayge</b> Perú</a>
        </div>
        <div class="card">
            <div class="card-body login-card-body">
                <?php if ($enviado): ?>
                    <p class="login-box-msg mb-2">Tu constancia quedó registrada. El pago se confirmará después de la revisión.</p>
                <?php elseif ($cliente === null): ?>
                    <p class="login-box-msg"><?= isset($errores['formulario']) && $errores['formulario'] === 'El enlace de pago no es válido.' ? 'El enlace de pago no es válido.' : 'Ingresa tu RUC para enviar la constancia de pago.' ?></p>

                    <?php if (isset($errores['formulario'])): ?>
                        <div class="alert alert-danger py-1" role="alert"><?= e($errores['formulario']) ?></div>
                    <?php endif; ?>

                    <form method="post" action="<?= e(url_app('constancia_pago.php')) ?>" class="formulario-cliente formulario-espera" autocomplete="off" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="accion" value="buscar">
                        <div class="alta-trampa" aria-hidden="true">
                            <label for="sitio_web">Sitio web</label>
                            <input type="text" id="sitio_web" name="sitio_web" tabindex="-1" autocomplete="off">
                        </div>
                        <div class="mb-2">
                            <label class="form-label" for="ruc">RUC</label>
                            <input type="text" class="form-control form-control-sm campo-ruc<?= isset($errores['ruc']) ? ' is-invalid' : '' ?>" id="ruc" name="ruc" maxlength="11" inputmode="numeric" required autofocus>
                            <?php if (isset($errores['ruc'])): ?>
                                <div class="invalid-feedback d-block"><?= e($errores['ruc']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-sm">Continuar</button>
                        </div>
                    </form>
                <?php elseif ($cobros === []): ?>
                    <p class="login-box-msg mb-2"><?= e($cliente['razon_social']) ?></p>
                    <p class="mb-2 small">No tienes cobros pendientes para enviar una constancia.</p>
                    <form method="post" action="<?= e(url_app('constancia_pago.php')) ?>">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="accion" value="cambiar">
                        <button type="submit" class="btn btn-outline-secondary btn-sm" title="Usar otro RUC">Otro RUC</button>
                    </form>
                <?php else: ?>
                    <p class="login-box-msg"><?= e($cliente['razon_social']) ?></p>
                    <p class="mb-2 small text-secondary">Adjunta el archivo o pega la captura de tu pago.</p>

                    <?php if (isset($errores['formulario'])): ?>
                        <div class="alert alert-danger py-1" role="alert"><?= e($errores['formulario']) ?></div>
                    <?php endif; ?>

                    <form method="post" action="<?= e(url_app($token !== '' ? 'constancia_pago.php?t=' . rawurlencode($token) : 'constancia_pago.php')) ?>" enctype="multipart/form-data" class="formulario-constancia formulario-espera" autocomplete="off" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="accion" value="enviar">
                        <?php if ($token !== ''): ?>
                            <input type="hidden" name="t" value="<?= e($token) ?>">
                        <?php endif; ?>
                        <div class="alta-trampa" aria-hidden="true">
                            <label for="sitio_web">Sitio web</label>
                            <input type="text" id="sitio_web" name="sitio_web" tabindex="-1" autocomplete="off">
                        </div>
                        <?php if (!empty($identificado) && isset($cobros[0])): ?>
                            <input type="hidden" name="cobro_id" value="<?= (int) $cobros[0]['id'] ?>">
                            <p class="mb-2 small"><?= e($cobros[0]['concepto'] . ' · ' . $cobros[0]['periodo_etiqueta'] . ' · saldo ' . plan_formato_monto((string) cobro_saldo($cobros[0]), (string) $cobros[0]['moneda'])) ?></p>
                        <?php else: ?>
                        <div class="mb-2">
                            <label class="form-label" for="cobro_id">Cobro</label>
                            <select class="form-select form-select-sm<?= isset($errores['cobro_id']) ? ' is-invalid' : '' ?>" id="cobro_id" name="cobro_id" required>
                                <option value="">Selecciona el cobro</option>
                                <?php foreach ($cobros as $cobro): ?>
                                    <option value="<?= (int) $cobro['id'] ?>" data-saldo="<?= e(number_format(cobro_saldo($cobro), 2, '.', '')) ?>" <?= (string) $cobro['id'] === (string) $constancia['cobro_id'] ? 'selected' : '' ?>>
                                        <?= e($cobro['concepto'] . ' · ' . $cobro['periodo_etiqueta'] . ' · saldo ' . plan_formato_monto((string) cobro_saldo($cobro), (string) $cobro['moneda'])) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errores['cobro_id'])): ?>
                                <div class="invalid-feedback d-block"><?= e($errores['cobro_id']) ?></div>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label" for="fecha_pago">Fecha</label>
                                <input type="text" class="form-control form-control-sm campo-fecha<?= isset($errores['fecha_pago']) ? ' is-invalid' : '' ?>" id="fecha_pago" name="fecha_pago" value="<?= e(formato_fecha((string) $constancia['fecha_pago'])) ?>" placeholder="dd/mm/yyyy" maxlength="10" autocomplete="off" required>
                                <?php if (isset($errores['fecha_pago'])): ?>
                                    <div class="invalid-feedback"><?= e($errores['fecha_pago']) ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="col-6">
                                <label class="form-label" for="monto">Monto</label>
                                <input type="text" class="form-control form-control-sm campo-decimal<?= isset($errores['monto']) ? ' is-invalid' : '' ?>" id="monto" name="monto" value="<?= e((string) $constancia['monto']) ?>" inputmode="decimal" autocomplete="off" required>
                                <?php if (isset($errores['monto'])): ?>
                                    <div class="invalid-feedback"><?= e($errores['monto']) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label" for="medio_pago">Medio de pago</label>
                                <select class="form-select form-select-sm<?= isset($errores['medio_pago']) ? ' is-invalid' : '' ?>" id="medio_pago" name="medio_pago" required>
                                    <?php foreach (cobro_medios_pago() as $codigo => $etiqueta): ?>
                                        <option value="<?= e($codigo) ?>" <?= $constancia['medio_pago'] === $codigo ? 'selected' : '' ?>><?= e($etiqueta) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (isset($errores['medio_pago'])): ?>
                                    <div class="invalid-feedback"><?= e($errores['medio_pago']) ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="col-6">
                                <label class="form-label" for="nota">Nota</label>
                                <input type="text" class="form-control form-control-sm<?= isset($errores['nota']) ? ' is-invalid' : '' ?>" id="nota" name="nota" maxlength="255">
                                <?php if (isset($errores['nota'])): ?>
                                    <div class="invalid-feedback"><?= e($errores['nota']) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label" for="comprobante">Constancia JPG, PNG, PDF o captura</label>
                            <input type="file" class="form-control form-control-sm<?= isset($errores['comprobante']) ? ' is-invalid' : '' ?>" id="comprobante" name="comprobante" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" required>
                            <?php if (isset($errores['comprobante'])): ?>
                                <div class="invalid-feedback d-block"><?= e($errores['comprobante']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-sm" title="Enviar constancia">Enviar</button>
                        </div>
                    </form>
                    <?php if (empty($identificado)): ?>
                    <form method="post" action="<?= e(url_app('constancia_pago.php')) ?>" class="mt-2">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="accion" value="cambiar">
                        <button type="submit" class="btn btn-outline-secondary btn-sm" title="Usar otro RUC">Otro RUC</button>
                    </form>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </main>
    <?php require dirname(__DIR__) . '/layout/scripts.php'; ?>
    <script>
        document.getElementById('cobro_id')?.addEventListener('change', function () {
            const monto = document.getElementById('monto');
            const opcion = this.options[this.selectedIndex];
            if (monto && opcion && opcion.dataset.saldo) {
                monto.value = opcion.dataset.saldo;
            }
        });
    </script>
</body>
</html>
