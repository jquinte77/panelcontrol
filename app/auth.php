<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

function usuario_actual(): ?array
{
    if (empty($_SESSION['usuario_id'])) {
        return null;
    }

    static $usuario = false;

    if ($usuario !== false) {
        return $usuario;
    }

    $stmt = db()->prepare(
        'SELECT id, usuario, nombre, correo, activo
         FROM usuarios
         WHERE id = :id
         LIMIT 1'
    );
    $stmt->execute(['id' => (int) $_SESSION['usuario_id']]);
    $fila = $stmt->fetch();

    if (!$fila || !(int) $fila['activo']) {
        cerrar_sesion();
        $usuario = null;
        return null;
    }

    $usuario = $fila;
    return $usuario;
}

function requerir_login(): array
{
    $usuario = usuario_actual();

    if ($usuario === null) {
        redirect('login.php');
    }

    return $usuario;
}

function intentar_login(string $usuario, string $password): bool
{
    $stmt = db()->prepare(
        'SELECT *
         FROM usuarios
         WHERE usuario = :usuario
         LIMIT 1'
    );
    $stmt->execute(['usuario' => $usuario]);
    $fila = $stmt->fetch();

    if (!$fila || !(int) ($fila['activo'] ?? 0)) {
        return false;
    }

    $guardado = '';
    foreach (['password_hash', 'password', 'clave', 'contrasena'] as $campo) {
        if (isset($fila[$campo]) && is_string($fila[$campo]) && $fila[$campo] !== '') {
            $guardado = $fila[$campo];
            break;
        }
    }

    if ($guardado === '' || !password_coincide($password, $guardado)) {
        return false;
    }

    session_regenerate_id(true);

    $_SESSION['usuario_id'] = (int) $fila['id'];
    $_SESSION['usuario'] = $fila['usuario'];
    $_SESSION['nombre'] = (string) ($fila['nombre'] ?? $fila['usuario']);

    if (preg_match('/^[a-f0-9]{32}$/i', $guardado) === 1) {
        actualizar_password_usuario((int) $fila['id'], $password);
    }

    try {
        $update = db()->prepare('UPDATE usuarios SET ultimo_acceso = CURRENT_TIMESTAMP WHERE id = :id');
        $update->execute(['id' => (int) $fila['id']]);
    } catch (Throwable $e) {
        error_log('No se pudo actualizar ultimo_acceso: ' . $e->getMessage());
    }

    return true;
}

function password_coincide(string $password, string $guardado): bool
{
    if (preg_match('/^[a-f0-9]{32}$/i', $guardado) === 1) {
        return hash_equals(strtolower($guardado), md5($password));
    }

    return password_verify($password, $guardado);
}

function usuario_password_hash(int $id): ?string
{
    $stmt = db()->prepare(
        'SELECT password_hash
         FROM usuarios
         WHERE id = :id
         LIMIT 1'
    );
    $stmt->execute(['id' => $id]);
    $hash = $stmt->fetchColumn();

    return is_string($hash) && $hash !== '' ? $hash : null;
}

function actualizar_password_usuario(int $id, string $nueva): void
{
    $stmt = db()->prepare(
        'UPDATE usuarios
         SET password_hash = :password_hash
         WHERE id = :id'
    );
    $stmt->execute([
        'password_hash' => password_hash($nueva, PASSWORD_DEFAULT),
        'id' => $id,
    ]);
}

function cerrar_sesion(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => (bool) $params['secure'],
            'httponly' => (bool) $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Lax',
        ]);
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}
