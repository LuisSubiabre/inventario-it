<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/backup.php';

require_admin();

try {
    download_database_backup();
} catch (Throwable $e) {
    flash_set('error', 'No se pudo generar el respaldo de la base de datos.');
    redirect('/usuarios');
}
