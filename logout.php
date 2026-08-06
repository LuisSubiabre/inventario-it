<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

logout_user();

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

flash_set('success', 'Sesión cerrada correctamente.');
redirect('/login');
