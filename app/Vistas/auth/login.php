<!doctype html>
<html lang="es">
<head>
    <title>Iniciar sesión | Panel de control</title>
    <?php require dirname(__DIR__) . '/layout/head.php'; ?>
</head>
<body class="login-page bg-body-secondary vista-compacta">
    <main class="login-box">
        <div class="login-logo">
            <a href="<?= e(url_app('login.php')) ?>"><b>Sayge</b> Perú</a>
        </div>
        <div class="card">
            <div class="card-body login-card-body">
                <p class="login-box-msg">Ingresa para administrar clientes y pagos recurrentes</p>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger py-1" role="alert"><?= e($error) ?></div>
                <?php endif; ?>

                <form id="formLogin" method="post" action="<?= e(url_app('login.php')) ?>" autocomplete="on">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                    <div class="input-group input-group-sm mb-2">
                        <input
                            id="usuario"
                            type="text"
                            name="usuario"
                            class="form-control form-control-sm"
                            placeholder="Usuario"
                            value="<?= e($usuario) ?>"
                            maxlength="50"
                            autocomplete="username"
                            required
                            autofocus
                        >
                        <div class="input-group-text">
                            <span class="bi bi-person"></span>
                        </div>
                    </div>

                    <div class="input-group input-group-sm mb-2">
                        <input
                            id="password"
                            type="password"
                            name="password"
                            class="form-control form-control-sm"
                            placeholder="Contraseña"
                            autocomplete="current-password"
                            required
                        >
                        <div class="input-group-text">
                            <span class="bi bi-lock-fill"></span>
                        </div>
                    </div>

                    <div class="form-check mb-1">
                        <input class="form-check-input" type="checkbox" id="mostrarPassword">
                        <label class="form-check-label" for="mostrarPassword">Mostrar contraseña</label>
                    </div>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" id="recordarPassword">
                        <label class="form-check-label" for="recordarPassword">Recordar contraseña</label>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary btn-sm">Entrar</button>
                    </div>
                </form>
            </div>
        </div>
    </main>
    <?php require dirname(__DIR__) . '/layout/scripts.php'; ?>
    <script src="<?= e(asset('assets/js/login.js')) ?>"></script>
</body>
</html>
