<?php

declare(strict_types=1);

function is_logged_in(): bool
{
    return isset($_SESSION['user_id']);
}

function current_user(): ?array
{
    if (!is_logged_in()) {
        return null;
    }

    return [
        'id' => (int) $_SESSION['user_id'],
        'nombre' => (string) ($_SESSION['user_nombre'] ?? ''),
        'usuario' => (string) ($_SESSION['user_usuario'] ?? ''),
        'rol' => (string) ($_SESSION['user_rol'] ?? 'visor'),
    ];
}

function user_role(): string
{
    return current_user()['rol'] ?? 'visor';
}

function can_write(): bool
{
    return user_role() === 'admin';
}

function is_visor(): bool
{
    return user_role() === 'visor';
}

function require_login(): void
{
    if (is_logged_in()) {
        return;
    }

    $path = current_path();
    if ($path !== '/' && $path !== '') {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? '/';
    }

    flash_set('info', 'Inicia sesión para continuar.');
    redirect('/login');
}

function require_write(): void
{
    require_login();

    if (can_write()) {
        return;
    }

    flash_set('error', 'Tu usuario solo tiene permisos de consulta.');
    redirect('/');
}

function attempt_login(string $usuario, string $password): bool
{
    $stmt = db()->prepare('SELECT id, nombre, usuario, password_hash, rol FROM usuarios WHERE usuario = ? LIMIT 1');
    $stmt->execute([$usuario]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        return false;
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['user_nombre'] = $user['nombre'];
    $_SESSION['user_usuario'] = $user['usuario'];
    $_SESSION['user_rol'] = $user['rol'] ?? 'admin';

    return true;
}

function logout_user(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool) $params['secure'],
            (bool) $params['httponly']
        );
    }

    session_destroy();
}
