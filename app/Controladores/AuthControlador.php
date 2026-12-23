<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/auth.php';

final class AuthControlador
{
    public static function login(): void
    {
        if (usuario_actual() !== null) {
            redirect('index.php');
        }

        $error = '';
        $usuario = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $usuario = trim((string) ($_POST['usuario'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');
            $token = (string) ($_POST['csrf_token'] ?? '');

            if (!csrf_verify($token)) {
                $error = 'La sesión del formulario expiró. Inténtalo de nuevo.';
            } elseif ($usuario === '' || $password === '') {
                $error = 'Ingresa tu usuario y contraseña.';
            } else {
                try {
                    if (!intentar_login($usuario, $password)) {
                        $error = 'Usuario o contraseña incorrectos.';
                    } else {
                        redirect('index.php');
                    }
                } catch (Throwable $e) {
                    error_log('Error de login: ' . $e->getMessage());
                    $error = 'No se pudo validar el usuario. Revisa que en el hosting exista la tabla usuarios con las columnas usuario, password_hash y activo.';
                }
            }
        }

        vista('auth/login', [
            'error' => $error,
            'usuario' => $usuario,
        ]);
    }

    public static function logout(): void
    {
        cerrar_sesion();
        redirect('login.php');
    }

    public static function cambiarPassword(): void
    {
        $usuario = requerir_login();
        $errores = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $actual = (string) ($_POST['password_actual'] ?? '');
            $nueva = (string) ($_POST['password_nueva'] ?? '');
            $confirmacion = (string) ($_POST['password_confirmacion'] ?? '');
            $token = (string) ($_POST['csrf_token'] ?? '');

            if (!csrf_verify($token)) {
                $errores['formulario'] = 'La sesión del formulario expiró. Inténtalo de nuevo.';
            } else {
                if ($actual === '') {
                    $errores['password_actual'] = 'Ingresa tu contraseña actual.';
                }

                if ($nueva === '') {
                    $errores['password_nueva'] = 'Ingresa la nueva contraseña.';
                } elseif (strlen($nueva) < 8) {
                    $errores['password_nueva'] = 'La nueva contraseña debe tener al menos 8 caracteres.';
                } elseif ($nueva === $actual) {
                    $errores['password_nueva'] = 'La nueva contraseña debe ser distinta a la actual.';
                }

                if ($confirmacion === '') {
                    $errores['password_confirmacion'] = 'Confirma la nueva contraseña.';
                } elseif ($nueva !== '' && $confirmacion !== $nueva) {
                    $errores['password_confirmacion'] = 'La confirmación no coincide con la nueva contraseña.';
                }

                if ($errores === []) {
                    $hash = usuario_password_hash((int) $usuario['id']);

                    if ($hash === null || !password_verify($actual, $hash)) {
                        $errores['password_actual'] = 'La contraseña actual es incorrecta.';
                    } else {
                        actualizar_password_usuario((int) $usuario['id'], $nueva);
                        session_regenerate_id(true);
                        flash('success', 'Contraseña actualizada.');
                        redirect('index.php');
                    }
                }
            }
        }

        vista_panel('auth/cambiar_password', [
            'usuario' => $usuario,
            'errores' => $errores,
            'tituloPagina' => 'Cambiar contraseña',
            'subtituloPagina' => 'Actualiza la contraseña de tu cuenta',
        ]);
    }
}
