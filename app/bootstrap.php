<?php

declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function raiz(): string
{
    return dirname(__DIR__);
}

function base_publica(): string
{
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    $dir = str_replace('\\', '/', dirname($script));

    if (!str_ends_with($dir, '/public')) {
        $dir = rtrim($dir, '/') . '/public';
    }

    return $dir === '/public' ? '/public' : $dir;
}

function asset(string $ruta): string
{
    return base_publica() . '/' . ltrim($ruta, '/');
}

function frente_publico(): string
{
    return rtrim(base_publica(), '/') . '/index.php';
}

function url_app(string $destino): string
{
    $destino = trim($destino);

    if ($destino === '' || $destino === 'index.php') {
        return frente_publico();
    }

    $partes = parse_url($destino);
    $ruta = basename((string) ($partes['path'] ?? $destino));
    $query = (string) ($partes['query'] ?? '');

    if ($ruta === '' || $ruta === 'index.php') {
        $url = frente_publico();
    } else {
        $url = frente_publico() . '/' . $ruta;
    }

    if ($query !== '') {
        $url .= '?' . $query;
    }

    return $url;
}

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $config = require raiz() . '/config/database.php';

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        $config['host'],
        $config['port'],
        $config['name'],
        $config['charset']
    );

    $pdo = new PDO($dsn, $config['user'], $config['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $pdo;
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_verify(?string $token): bool
{
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function redirect(string $path): never
{
    if (!preg_match('#^(https?:)?//#i', $path) && !str_starts_with($path, '/')) {
        $path = url_app($path);
    }

    header('Location: ' . $path);
    exit;
}

function flash(string $tipo, string $mensaje): void
{
    $_SESSION['flash'] = [
        'tipo' => $tipo,
        'mensaje' => $mensaje,
    ];
}

function flash_tomar(): ?array
{
    if (empty($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    return $flash;
}

function vista(string $nombre, array $datos = []): void
{
    extract($datos, EXTR_SKIP);
    require raiz() . '/app/Vistas/' . $nombre . '.php';
}

function vista_panel(string $nombre, array $datos = []): void
{
    extract($datos, EXTR_SKIP);
    require raiz() . '/app/Vistas/layout/inicio.php';
    require raiz() . '/app/Vistas/' . $nombre . '.php';
    require raiz() . '/app/Vistas/layout/fin.php';
}
