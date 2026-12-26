<!doctype html>
<html lang="es">
<head>
    <title>Descargar PDF | Sayge Perú</title>
    <?php require dirname(__DIR__) . '/layout/head.php'; ?>
</head>
<body class="login-page bg-body-secondary vista-compacta">
    <main class="alta-box">
        <div class="login-logo">
            <a href="<?= e(url_app('factura_pdf.php')) ?>"><b>Sayge</b> Perú</a>
        </div>
        <div class="card">
            <div class="card-body login-card-body">
                <?php if (!empty($errores['formulario'])): ?>
                    <p class="login-box-msg"><?= e($errores['formulario']) ?></p>
                <?php elseif (!empty($pdfListo) && is_array($factura)): ?>
                    <p class="login-box-msg mb-2">Tu comprobante está listo para descargar.</p>
                    <p class="mb-1"><strong><?= e(factura_tipo_nombre((string) $factura['tipo_documento'])) ?></strong> <?= e((string) $factura['serie_numero']) ?></p>
                    <p class="mb-1"><?= e((string) $factura['cliente_razon_social']) ?></p>
                    <p class="mb-3 small text-secondary"><?= e(formato_fecha((string) $factura['fecha_emision'])) ?> · <?= e(factura_monto($factura['total'], (string) $factura['moneda'])) ?></p>
                    <a class="btn btn-primary btn-sm w-100" href="<?= e(url_app('factura_pdf.php?d=' . rawurlencode($token) . '&descargar=1')) ?>">
                        <i class="bi bi-download"></i> Descargar PDF
                    </a>
                <?php else: ?>
                    <p class="login-box-msg">El enlace del PDF no es válido o ya venció.</p>
                <?php endif; ?>
            </div>
        </div>
    </main>
</body>
</html>
