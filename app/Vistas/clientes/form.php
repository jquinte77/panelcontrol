<div class="card card-primary card-outline">
                        <div class="card-header">
                            <h3 class="card-title"><?= e($tituloPagina) ?></h3>
                        </div>
                        <div class="card-body">
                            <?php if (isset($errores['formulario'])): ?>
                                <div class="alert alert-danger py-1"><?= e($errores['formulario']) ?></div>
                            <?php endif; ?>
                            <?php require dirname(__DIR__) . '/clientes/formulario.php'; ?>
                        </div>
                    </div>
                    <script src="<?= e(asset('assets/js/consulta_ruc.js')) ?>"></script>