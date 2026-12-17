<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (is_logged_in()) {
    redirect('/');
}

$errors = [];
$usuario = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = post_string('usuario');
    $password = (string) ($_POST['password'] ?? '');

    if ($usuario === '' || $password === '') {
        $errors[] = 'Completa usuario y contraseña.';
    } elseif (login_bloqueado($usuario)) {
        $errors[] = 'Demasiados intentos fallidos. Espera ' . LOGIN_VENTANA_MINUTOS . ' minutos e inténtalo de nuevo.';
    } elseif (!attempt_login($usuario, $password)) {
        $errors[] = 'Usuario o contraseña incorrectos.';
    } else {
        $redirect = safe_internal_path($_SESSION['redirect_after_login'] ?? '/');
        unset($_SESSION['redirect_after_login']);
        flash_set('success', 'Bienvenido.');
        redirect($redirect);
    }
}

render('auth/login', [
    'title' => 'Iniciar sesión',
    'layout' => 'auth',
    'errors' => $errors,
    'usuario' => $usuario,
]);
