<div class="row dashboard-resumen">
                        <div class="col-6 col-lg-3">
                            <div class="small-box text-bg-primary">
                                <div class="inner">
                                    <h3><?= $totalClientes ?></h3>
                                    <p>Clientes registrados</p>
                                </div>
                                <i class="small-box-icon bi bi-people"></i>
                                <a href="<?= e(url_app('clientes.php')) ?>" class="small-box-footer link-light link-underline-opacity-0 link-underline-opacity-50-hover">
                                    Ver listado <i class="bi bi-link-45deg"></i>
                                </a>
                            </div>
                        </div>
                        <div class="col-6 col-lg-3">
                            <div class="small-box text-bg-success">
                                <div class="inner">
                                    <h3><?= $totalFacturas ?></h3>
                                    <p>Facturas cargadas</p>
                                </div>
                                <i class="small-box-icon bi bi-file-earmark-zip"></i>
                                <a href="<?= e(url_app('facturas.php')) ?>" class="small-box-footer link-light link-underline-opacity-0 link-underline-opacity-50-hover">
                                    Ver facturas <i class="bi bi-link-45deg"></i>
                                </a>
                            </div>
                        </div>
                        <div class="col-6 col-lg-3">
                            <div class="small-box text-bg-warning">
                                <div class="inner">
                                    <h3><?= $totalPlanesActivos ?></h3>
                                    <p>Planes de cobro activos</p>
                                </div>
                                <i class="small-box-icon bi bi-calendar2-check"></i>
                                <a href="<?= e(url_app('planes.php')) ?>" class="small-box-footer link-dark link-underline-opacity-0 link-underline-opacity-50-hover">
                                    Ver planes <i class="bi bi-link-45deg"></i>
                                </a>
                            </div>
                        </div>
                        <div class="col-6 col-lg-3">
                            <div class="small-box text-bg-danger">
                                <div class="inner">
                                    <h3><?= $totalCobrosAbiertos ?></h3>
                                    <p>Cobros abiertos</p>
                                </div>
                                <i class="small-box-icon bi bi-arrow-repeat"></i>
                                <a href="<?= e(url_app('pagos.php')) ?>" class="small-box-footer link-light link-underline-opacity-0 link-underline-opacity-50-hover">
                                    Ver cobros <i class="bi bi-link-45deg"></i>
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Bienvenido, <?= e($usuario['nombre']) ?></h3>
                        </div>
                        <div class="card-body py-2">
                            Control de clientes y seguimiento de pagos recurrentes.
                        </div>
                    </div>