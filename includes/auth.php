<?php

declare(strict_types=1);

function available_permissions(): array
{
    return [
        'equipos.ver' => 'Ver sección Equipos',
        'equipos.crear' => 'Crear equipos',
        'equipos.editar' => 'Editar equipos',
        'equipos.eliminar' => 'Eliminar equipos',
        'equipos.devolver' => 'Registrar devoluciones',
        'audio.ver' => 'Ver sección Audio',
        'audio.crear' => 'Crear ítems de audio',
        'audio.editar' => 'Editar ítems de audio',
        'audio.eliminar' => 'Eliminar ítems de audio',
        'audio.devolver' => 'Registrar devoluciones de audio',
        'insumos.ver' => 'Ver sección Insumos',
        'insumos.crear' => 'Crear insumos',
        'insumos.editar' => 'Editar insumos',
        'insumos.eliminar' => 'Eliminar insumos',
        'insumos.ajustar' => 'Ajustar stock de insumos',
        'categorias.gestionar' => 'Gestionar categorías',
        'ubicaciones.gestionar' => 'Gestionar ubicaciones',
        'etiquetas.imprimir' => 'Imprimir etiquetas',
        'exportar.pdf' => 'Exportar a PDF',
        'gimnasio.ver' => 'Ver sección Gimnasio',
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
        'Equipos' => ['equipos.ver', 'equipos.crear', 'equipos.editar', 'equipos.eliminar', 'equipos.devolver'],
        'Audio' => ['audio.ver', 'audio.crear', 'audio.editar', 'audio.eliminar', 'audio.devolver'],
        'Insumos' => ['insumos.ver', 'insumos.crear', 'insumos.editar', 'insumos.eliminar', 'insumos.ajustar'],
        'Gimnasio' => ['gimnasio.ver', 'gimnasio.materiales', 'gimnasio.prestar', 'gimnasio.editar', 'gimnasio.devolver', 'gimnasio.eliminar'],
        'Catálogos' => ['categorias.gestionar', 'ubicaciones.gestionar'],
        'Otros' => ['etiquetas.imprimir', 'exportar.pdf'],
    ];
}

/** Secciones del inventario cuya visibilidad se asigna por usuario (permiso "<seccion>.ver"). */
function app_sections(): array
{
    return [
        'equipos' => 'Equipos',
        'audio' => 'Audio',
        'insumos' => 'Insumos',
        'gimnasio' => 'Gimnasio',
    ];
}

/**
 * ¿Puede ver la sección? Con el permiso "<seccion>.ver" o con cualquier acción
 * de esa sección (quien puede editar o prestar también necesita verla).
 */
function can_view(string $section): bool
{
    if (!is_logged_in()) {
        return false;
    }
    if (is_admin()) {
        return true;
    }

    foreach (user_permissions() as $perm) {
        if (str_starts_with($perm, $section . '.')) {
            return true;
        }
    }

    return false;
}

function require_view(string $section): void
{
    require_login();

    if (can_view($section)) {
        return;
    }

    flash_set('error', 'No tienes acceso a la sección ' . (app_sections()[$section] ?? $section) . '.');
    redirect('/');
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
        $_SESSION['redirect_after_login'] = safe_internal_path($_SERVER['REQUEST_URI'] ?? '/');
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

/** Usuario por nombre de acceso, o null. SELECT *: tolera migraciones pendientes (p. ej. columna tema). */
function find_user_by_usuario(string $usuario): ?array
{
    $stmt = db()->prepare('SELECT * FROM usuarios WHERE usuario = ? LIMIT 1');
    $stmt->execute([$usuario]);
    $user = $stmt->fetch();

    return $user ?: null;
}

/** Copia a la sesión los datos de la cuenta que deciden lo que puede hacer. */
function load_user_into_session(array $user): void
{
    $rol = $user['rol'] ?? 'usuario';
    // Compatibilidad si aún existe 'visor' en datos viejos
    if ($rol === 'visor') {
        $rol = 'usuario';
        $permisos = ['exportar.pdf'];
    } else {
        $permisos = $rol === 'admin' ? [] : decode_permisos($user['permisos'] ?? null);
    }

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
}

/**
 * Relee la cuenta de la sesión en cada petición: un cambio de rol o permisos
 * rige de inmediato, y una cuenta eliminada pierde el acceso.
 */
function refresh_session_user(): void
{
    if (!is_logged_in()) {
        return;
    }

    $stmt = db()->prepare('SELECT * FROM usuarios WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user) {
        logout_user();
        session_start();
        flash_set('info', 'Tu cuenta ya no existe. Inicia sesión con otra cuenta.');
        redirect('/login');
    }

    load_user_into_session($user);
}

const LOGIN_MAX_FALLOS_USUARIO = 5;
const LOGIN_MAX_FALLOS_IP = 20;
const LOGIN_VENTANA_MINUTOS = 15;

function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}

/**
 * ¿Hay demasiados intentos fallidos recientes para este usuario o esta IP?
 * Si falta la tabla (migración 014 sin aplicar) no bloquea, para no impedir el acceso.
 */
function login_bloqueado(string $usuario): bool
{
    try {
        $stmt = db()->prepare(
            'SELECT
                SUM(usuario = ?) AS por_usuario,
                SUM(ip = ?) AS por_ip
             FROM login_intentos
             WHERE created_at > NOW() - INTERVAL ' . LOGIN_VENTANA_MINUTOS . ' MINUTE'
        );
        $stmt->execute([$usuario, client_ip()]);
        $row = $stmt->fetch() ?: [];

        return (int) ($row['por_usuario'] ?? 0) >= LOGIN_MAX_FALLOS_USUARIO
            || (int) ($row['por_ip'] ?? 0) >= LOGIN_MAX_FALLOS_IP;
    } catch (PDOException $e) {
        error_log('login_bloqueado: ' . $e->getMessage());
        return false;
    }
}

function login_registrar_fallo(string $usuario): void
{
    try {
        $pdo = db();
        $pdo->prepare('INSERT INTO login_intentos (usuario, ip) VALUES (?, ?)')
            ->execute([mb_substr($usuario, 0, 50), client_ip()]);
        $pdo->exec('DELETE FROM login_intentos WHERE created_at < NOW() - INTERVAL 1 DAY');
    } catch (PDOException $e) {
        error_log('login_registrar_fallo: ' . $e->getMessage());
    }
}

function login_limpiar_fallos(string $usuario): void
{
    try {
        db()->prepare('DELETE FROM login_intentos WHERE usuario = ?')->execute([$usuario]);
    } catch (PDOException $e) {
        error_log('login_limpiar_fallos: ' . $e->getMessage());
    }
}

function attempt_login(string $usuario, string $password): bool
{
    $user = find_user_by_usuario($usuario);

    // Verificar igual cuando el usuario no existe, para no delatarlo por el tiempo de respuesta
    $hash = $user['password_hash'] ?? '$2y$10$aJRlqImK/fCVp2BZK4bz7uPK1J70tcs8INq2hDHN6nzGPX5RJBxCK';
    if (!password_verify($password, $hash) || !$user) {
        login_registrar_fallo($usuario);
        return false;
    }

    login_limpiar_fallos($usuario);

    session_regenerate_id(true);
    unset($_SESSION['csrf_token']);
    load_user_into_session($user);

    $tema = $user['tema'] ?? null;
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
