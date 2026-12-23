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
            } elseif (!intentar_login($usuario, $password)) {
                $error = 'Usuario o contraseña incorrectos.';
            } else {
                redirect('index.php');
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
}
