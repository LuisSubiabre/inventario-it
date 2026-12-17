<?php

declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

date_default_timezone_set('America/Punta_Arenas');

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/flash.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/sensibles.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/temas.php';

$publicScripts = ['login.php', 'consulta.php', '404.php'];
$script = basename($_SERVER['SCRIPT_NAME'] ?? '');

// Rol y permisos al día en cada petición (si un admin los cambia, rigen de inmediato)
refresh_session_user();

if (!in_array($script, $publicScripts, true)) {
    require_login();
}

csrf_enforce();
