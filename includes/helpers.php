<?php

declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function render(string $view, array $data = []): void
{
    $config = require __DIR__ . '/config.php';
    $title = $data['title'] ?? $config['app_name'];
    $appName = $config['app_name'];
    $layout = $data['layout'] ?? 'base';
    $currentUser = current_user();

    extract($data, EXTR_SKIP);

    ob_start();
    require __DIR__ . '/../views/' . $view . '.php';
    $content = ob_get_clean();

    require __DIR__ . '/../views/layouts/' . $layout . '.php';
}

function current_path(): string
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    return rtrim($path, '/') ?: '/';
}

function nav_active(string $prefix): string
{
    $path = current_path();
    if ($prefix === '/') {
        return $path === '/' ? 'active' : '';
    }

    return str_starts_with($path, $prefix) ? 'active' : '';
}

function estado_badge_class(string $estado): string
{
    return match ($estado) {
        'disponible' => 'text-bg-success',
        'asignado' => 'text-bg-primary',
        'reparacion' => 'text-bg-warning',
        'baja' => 'text-bg-danger',
        default => 'text-bg-secondary',
    };
}

function flash_bootstrap_class(string $type): string
{
    return match ($type) {
        'success' => 'success',
        'error' => 'danger',
        'info' => 'info',
        'warning' => 'warning',
        default => 'info',
    };
}

function estado_label(string $estado): string
{
    return match ($estado) {
        'disponible' => 'Disponible',
        'asignado' => 'Asignado',
        'reparacion' => 'En reparación',
        'baja' => 'Baja',
        default => $estado,
    };
}

function movimiento_tipo_label(string $tipo): string
{
    return match ($tipo) {
        'alta' => 'Alta',
        'asignacion' => 'Asignación',
        'devolucion' => 'Devolución',
        'reparacion' => 'Reparación',
        'baja' => 'Baja',
        'cambio' => 'Cambio',
        default => $tipo,
    };
}

function motivo_devolucion_label(string $motivo): string
{
    return match ($motivo) {
        'cambio' => 'Cambio de equipo',
        'mal_estado' => 'Mal estado',
        default => $motivo,
    };
}

function format_date(?string $date): string
{
    if (!$date) {
        return '—';
    }

    $ts = strtotime($date);
    return $ts ? date('d/m/Y', $ts) : $date;
}

function post_string(string $key, string $default = ''): string
{
    return trim((string) ($_POST[$key] ?? $default));
}

function post_int(string $key, ?int $default = null): ?int
{
    if (!isset($_POST[$key]) || $_POST[$key] === '') {
        return $default;
    }

    return (int) $_POST[$key];
}
