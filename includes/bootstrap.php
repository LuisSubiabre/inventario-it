<?php

declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/flash.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/temas.php';

$publicScripts = ['login.php', 'consulta.php', '404.php'];
$script = basename($_SERVER['SCRIPT_NAME'] ?? '');

if (!in_array($script, $publicScripts, true)) {
    require_login();
}
