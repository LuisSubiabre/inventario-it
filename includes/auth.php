<?php

declare(strict_types=1);

function available_permissions(): array
{
    return [
        'equipos.crear' => 'Crear equipos',
        'equipos.editar' => 'Editar equipos',
        'equipos.eliminar' => 'Eliminar equipos',
        'equipos.devolver' => 'Registrar devoluciones',
        'audio.crear' => 'Crear ítems de audio',
        'audio.editar' => 'Editar ítems de audio',
        'audio.eliminar' => 'Eliminar ítems de audio',
        'audio.devolver' => 'Registrar devoluciones de audio',
        'insumos.crear' => 'Crear insumos',
        'insumos.editar' => 'Editar insumos',
        'insumos.eliminar' => 'Eliminar insumos',
        'insumos.ajustar' => 'Ajustar stock de insumos',
        'categorias.gestionar' => 'Gestionar categorías',
        'ubicaciones.gestionar' => 'Gestionar ubicaciones',
        'etiquetas.imprimir' => 'Imprimir etiquetas',
        'exportar.pdf' => 'Exportar a PDF',
        'gimnasio.materiales' => 'Gestionar materiales de gimnasio',
        'gimnasio.prestar' => 'Registrar préstamos de gimnasio',
        'gimnasio.editar' => 'Editar / corregir préstamos de gimnasio',
        'gimnasio.devolver' => 'Registrar devoluciones de gimnasio',
        'gimnasio.eliminar' => 'Eliminar préstamos de gimnasio',
    ];
}

function permission_groups(): array
{
    return [
        'Equipos' => ['equipos.crear', 'equipos.editar', 'equipos.eliminar', 'equipos.devolver'],
        'Audio' => ['audio.crear', 'audio.editar', 'audio.eliminar', 'audio.devolver'],
        'Insumos' => ['insumos.crear', 'insumos.editar', 'insumos.eliminar', 'insumos.ajustar'],
        'Gimnasio' => ['gimnasio.materiales', 'gimnasio.prestar', 'gimnasio.editar', 'gimnasio.devolver', 'gimnasio.eliminar'],
        'Catálogos' => ['categorias.gestionar', 'ubicaciones.gestionar'],
        'Otros' => ['etiquetas.imprimir', 'exportar.pdf'],
    ];
}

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
        'rol' => (string) ($_SESSION['user_rol'] ?? 'usuario'),
        'permisos' => $_SESSION['user_permisos'] ?? [],
    ];
}

function user_role(): string
{
    return current_user()['rol'] ?? 'usuario';
}

function is_admin(): bool
{
    return user_role() === 'admin';
}

function user_permissions(): array
{
    if (is_admin()) {
        return array_keys(available_permissions());
    }

    $perms = $_SESSION['user_permisos'] ?? [];
    return is_array($perms) ? $perms : [];
}

function can(string $permission): bool
{
    if (!is_logged_in()) {
        return false;
    }

    if (is_admin()) {
        return true;
    }

    return in_array($permission, user_permissions(), true);
}

function can_any(array $permissions): bool
{
    foreach ($permissions as $permission) {
        if (can($permission)) {
            return true;
        }
    }

    return false;
}

/** Compatibilidad: tiene alguna acción de escritura (no solo exportar). */
function can_write(): bool
{
    return can_any([
        'equipos.crear',
        'equipos.editar',
        'equipos.eliminar',
        'equipos.devolver',
        'audio.crear',
        'audio.editar',
        'audio.eliminar',
        'audio.devolver',
        'insumos.crear',
        'insumos.editar',
        'insumos.eliminar',
        'insumos.ajustar',
        'categorias.gestionar',
        'ubicaciones.gestionar',
        'etiquetas.imprimir',
    ]);
}

function decode_permisos(mixed $raw): array
{
    if (is_array($raw)) {
        return array_values(array_intersect(array_keys(available_permissions()), $raw));
    }

    if (!is_string($raw) || $raw === '') {
        return [];
    }

    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        return [];
    }

    return array_values(array_intersect(array_keys(available_permissions()), $decoded));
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

function require_permission(string $permission): void
{
    require_login();

    if (can($permission)) {
        return;
    }

    flash_set('error', 'No tienes permiso para realizar esta acción.');
    redirect('/');
}

function require_admin(): void
{
    require_login();

    if (is_admin()) {
        return;
    }

    flash_set('error', 'Solo un administrador puede gestionar usuarios.');
    redirect('/');
}

/** @deprecated Usa require_permission() */
function require_write(): void
{
    require_login();

    if (can_write()) {
        return;
    }

    flash_set('error', 'No tienes permiso para modificar datos.');
    redirect('/');
}

function attempt_login(string $usuario, string $password): bool
{
    // SELECT *: así el login sigue funcionando aunque falte aplicar la migración 010 (columna tema)
    $stmt = db()->prepare('SELECT * FROM usuarios WHERE usuario = ? LIMIT 1');
    $stmt->execute([$usuario]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        return false;
    }

    $rol = $user['rol'] ?? 'usuario';
    // Compatibilidad si aún existe 'visor' en datos viejos
    if ($rol === 'visor') {
        $rol = 'usuario';
        $permisos = ['exportar.pdf'];
    } else {
        $permisos = $rol === 'admin' ? [] : decode_permisos($user['permisos'] ?? null);
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['user_nombre'] = $user['nombre'];
    $_SESSION['user_usuario'] = $user['usuario'];
    $_SESSION['user_rol'] = $rol;
    $_SESSION['user_permisos'] = $permisos;

    $tema = $user['tema'] ?? null;
    if (tema_valido($tema)) {
        $_SESSION['user_tema'] = $tema;
    } else {
        unset($_SESSION['user_tema']);
    }
    tema_recordar_en_equipo(tema_valido($tema) ? $tema : TEMA_PREDETERMINADO);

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

function role_label(string $rol): string
{
    return match ($rol) {
        'admin' => 'Administrador',
        'usuario' => 'Usuario',
        'visor' => 'Solo lectura',
        default => $rol,
    };
}

function count_admins(): int
{
    return (int) db()->query("SELECT COUNT(*) FROM usuarios WHERE rol = 'admin'")->fetchColumn();
}
