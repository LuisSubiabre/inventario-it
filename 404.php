<?php

declare(strict_types=1);

/* Página para rutas inexistentes. Apache la usa vía "ErrorDocument 404" en .htaccess. */

require_once __DIR__ . '/includes/bootstrap.php';

http_response_code(404);

// Con ErrorDocument, la ruta pedida viene en REDIRECT_URL
$rutaPedida = (string) ($_SERVER['REDIRECT_URL'] ?? parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/');

render('errores/404', [
    'title' => 'Página no encontrada',
    'layout' => is_logged_in() ? 'base' : 'auth',
    'rutaPedida' => $rutaPedida,
]);
