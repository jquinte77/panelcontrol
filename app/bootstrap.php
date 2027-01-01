<?php

declare(strict_types=1);

date_default_timezone_set('America/Lima');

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
    return frente_publico() . '/' . ltrim($ruta, '/');
}

function ruta_asset_solicitada(): ?string
{
    $fuentes = [
        (string) ($_SERVER['PATH_INFO'] ?? ''),
        (string) ($_SERVER['ORIG_PATH_INFO'] ?? ''),
        (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?? ''),
    ];

    foreach ($fuentes as $fuente) {
        $fuente = str_replace('\\', '/', $fuente);
        if (preg_match('#(?:^|/)(assets/[A-Za-z0-9._/-]+)$#', $fuente, $coincidencias)) {
            return $coincidencias[1];
        }
    }

    return null;
}

function servir_asset(string $ruta): never
{
    $ruta = str_replace('\\', '/', $ruta);

    if (!preg_match('#^assets/[A-Za-z0-9._/-]+$#', $ruta) || str_contains($ruta, '..')) {
        http_response_code(404);
        echo 'Archivo no encontrado.';
        exit;
    }

    $base = realpath(raiz() . '/public/assets');
    $archivo = realpath(raiz() . '/public/' . $ruta);
    $baseNormal = $base === false ? '' : str_replace('\\', '/', $base);
    $archivoNormal = $archivo === false ? '' : str_replace('\\', '/', $archivo);

    if (
        $base === false
        || $archivo === false
        || !is_file($archivo)
        || ($archivoNormal !== $baseNormal && !str_starts_with($archivoNormal, $baseNormal . '/'))
    ) {
        http_response_code(404);
        echo 'Archivo no encontrado.';
        exit;
    }

    $extension = strtolower((string) pathinfo($archivo, PATHINFO_EXTENSION));
    $tipos = [
        'css' => 'text/css; charset=utf-8',
        'js' => 'application/javascript; charset=utf-8',
        'woff' => 'font/woff',
        'woff2' => 'font/woff2',
        'ttf' => 'font/ttf',
        'svg' => 'image/svg+xml',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'ico' => 'image/x-icon',
        'map' => 'application/json',
    ];

    header('Content-Type: ' . ($tipos[$extension] ?? 'application/octet-stream'));
    header('Content-Length: ' . (string) filesize($archivo));
    header('Cache-Control: public, max-age=86400');
    readfile($archivo);
    exit;
}

function frente_publico(): string
{
    return rtrim(base_publica(), '/') . '/index.php';
}

function url_absoluta(string $destino): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((string) ($_SERVER['SERVER_PORT'] ?? '') === '443')
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    $host = trim((string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));

    return ($https ? 'https://' : 'http://') . $host . url_app($destino);
}

function url_app(string $destino): string
{
    $destino = trim($destino);

    if ($destino === '' || $destino === 'index.php') {
        return frente_publico() . '/';
    }

    $partes = parse_url($destino);
    $ruta = basename((string) ($partes['path'] ?? $destino));
    $query = (string) ($partes['query'] ?? '');

    if ($ruta === '' || $ruta === 'index.php') {
        $url = frente_publico() . '/';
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

    require_once raiz() . '/app/Servicios/EsquemaServicio.php';
    esquema_normalizar();

    return $pdo;
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function es_peticion_ajax(): bool
{
    if (es_fragmento_panel()) {
        return false;
    }

    return strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
        || (string) ($_POST['ajax'] ?? $_GET['ajax'] ?? '') === '1';
}

function es_fragmento_panel(): bool
{
    return (string) ($_SERVER['HTTP_X_PANEL_FRAGMENT'] ?? '') === '1';
}

function json_respuesta(array $datos, int $codigo = 200): never
{
    http_response_code($codigo);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function formato_fecha(?string $fecha, bool $conHora = false): string
{
    $fecha = trim((string) $fecha);
    if ($fecha === '') {
        return '';
    }

    $dt = date_create_immutable($fecha);
    if ($dt === false) {
        return $fecha;
    }

    if ($conHora && preg_match('/\d{2}:\d{2}/', $fecha) === 1) {
        return $dt->format('d/m/Y H:i:s');
    }

    return $dt->format('d/m/Y');
}

function fecha_a_iso(string $fecha): string
{
    $fecha = trim($fecha);
    if ($fecha === '') {
        return '';
    }

    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) === 1) {
        return $fecha;
    }

    $dt = DateTimeImmutable::createFromFormat('d/m/Y', $fecha);
    if ($dt instanceof DateTimeImmutable && $dt->format('d/m/Y') === $fecha) {
        return $dt->format('Y-m-d');
    }

    return $fecha;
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

function texto_cantidad_registros(int $cantidad): string
{
    return $cantidad === 1 ? '1 registro' : $cantidad . ' registros';
}

function filtro_listado_valor(mixed $valor): string
{
    if (is_array($valor)) {
        $limpios = [];
        foreach ($valor as $item) {
            $item = trim((string) $item);
            if ($item !== '') {
                $limpios[] = $item;
            }
        }

        return implode(',', $limpios);
    }

    return trim((string) $valor);
}

function filtros_listado_tomar(string $listado, string $destino, array $campos, array $predeterminados, bool $redirigir = true): array
{
    if (!isset($_SESSION['filtros_listado']) || !is_array($_SESSION['filtros_listado'])) {
        $_SESSION['filtros_listado'] = [];
    }

    $limpiar = (string) ($_POST['limpiar'] ?? $_GET['limpiar'] ?? '');
    $filtrar = isset($_POST['filtrar']);
    $hayConsulta = isset($_GET['ruta']) || isset($_GET['limpiar']);

    foreach ($campos as $campo) {
        if (array_key_exists($campo, $_GET)) {
            $hayConsulta = true;
            break;
        }
    }

    if ($limpiar === '1') {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_verify((string) ($_POST['csrf_token'] ?? ''))) {
            if (!$redirigir) {
                json_respuesta(['ok' => false, 'mensaje' => 'La sesión del formulario expiró. Inténtalo de nuevo.'], 403);
            }
            flash('danger', 'La sesión del formulario expiró. Inténtalo de nuevo.');
            redirect($destino);
        }

        unset($_SESSION['filtros_listado'][$listado]);
        if ($redirigir) {
            redirect($destino);
        }

        return $predeterminados;
    }

    if ($filtrar || $hayConsulta) {
        if ($filtrar && !csrf_verify((string) ($_POST['csrf_token'] ?? ''))) {
            if (!$redirigir) {
                json_respuesta(['ok' => false, 'mensaje' => 'La sesión del formulario expiró. Inténtalo de nuevo.'], 403);
            }
            flash('danger', 'La sesión del formulario expiró. Inténtalo de nuevo.');
            redirect($destino);
        }

        $valores = $predeterminados;
        foreach ($campos as $campo) {
            if ($filtrar && array_key_exists($campo, $_POST)) {
                $valores[$campo] = filtro_listado_valor($_POST[$campo]);
            } elseif ($filtrar) {
                $valores[$campo] = (string) ($predeterminados[$campo] ?? '');
            } elseif (array_key_exists($campo, $_GET)) {
                $valores[$campo] = filtro_listado_valor($_GET[$campo]);
            } elseif (isset($_SESSION['filtros_listado'][$listado][$campo])) {
                $valores[$campo] = (string) $_SESSION['filtros_listado'][$listado][$campo];
            }
        }

        $_SESSION['filtros_listado'][$listado] = $valores;
        if ($redirigir) {
            redirect($destino);
        }

        return $valores;
    }

    $guardados = $_SESSION['filtros_listado'][$listado] ?? [];
    if (!is_array($guardados)) {
        $guardados = [];
    }

    $valores = $predeterminados;
    foreach ($campos as $campo) {
        if (array_key_exists($campo, $guardados)) {
            $valores[$campo] = (string) $guardados[$campo];
        }
    }

    return $valores;
}

function flash(string $tipo, string $mensaje, array $detalle = []): void
{
    $_SESSION['flash'] = [
        'tipo' => $tipo,
        'mensaje' => $mensaje,
        'detalle' => array_values($detalle),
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

    if (es_fragmento_panel()) {
        require raiz() . '/app/Vistas/layout/fragmento.php';
        require raiz() . '/app/Vistas/' . $nombre . '.php';
        require raiz() . '/app/Vistas/layout/fragmento_fin.php';
        return;
    }

    require raiz() . '/app/Vistas/layout/inicio.php';
    require raiz() . '/app/Vistas/' . $nombre . '.php';
    require raiz() . '/app/Vistas/layout/fin.php';
}

if (ruta_asset_solicitada() === null && session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
