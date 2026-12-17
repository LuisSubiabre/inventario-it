<?php

declare(strict_types=1);

/**
 * Protección CSRF: cada sesión tiene un token que todo POST debe enviar,
 * en el campo _csrf (formularios) o en la cabecera X-CSRF-Token (fetch).
 * bootstrap.php rechaza los POST sin token válido.
 */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/** Campo oculto para incluir dentro de cada <form method="post">. */
function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    $sent = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $expected = $_SESSION['csrf_token'] ?? '';

    return is_string($sent) && is_string($expected) && $expected !== '' && hash_equals($expected, $sent);
}

/** Corta la petición POST si el token no coincide. */
function csrf_enforce(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || csrf_valid()) {
        return;
    }

    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    if (str_contains($accept, 'application/json')) {
        http_response_code(403);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['ok' => false, 'error' => 'La sesión expiró. Recarga la página e inténtalo de nuevo.']);
        exit;
    }

    flash_set('error', 'La sesión expiró o el formulario no es válido. Inténtalo de nuevo.');
    redirect(safe_internal_path($_SERVER['REQUEST_URI'] ?? '/'));
}

/** Devuelve la ruta solo si es interna de la app (evita redirecciones abiertas). */
function safe_internal_path(mixed $path, string $fallback = '/'): string
{
    if (!is_string($path) || $path === '' || $path[0] !== '/' || str_starts_with($path, '//') || str_contains($path, '\\')) {
        return $fallback;
    }

    if (preg_match('/[\x00-\x1F\x7F]/', $path)) {
        return $fallback;
    }

    return $path;
}
