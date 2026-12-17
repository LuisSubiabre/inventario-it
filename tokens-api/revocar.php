<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/tokens-api');
}

$id = (int) post_int('id', 0);
$stmt = db()->prepare('SELECT nombre FROM api_tokens WHERE id = ? AND revoked_at IS NULL');
$stmt->execute([$id]);
$nombre = $stmt->fetchColumn();

if ($nombre === false) {
    flash_set('error', 'Token no encontrado o ya revocado.');
    redirect('/tokens-api');
}

db()->prepare('UPDATE api_tokens SET revoked_at = NOW() WHERE id = ?')->execute([$id]);

flash_set('success', 'Token «' . $nombre . '» revocado. La app que lo usaba ya no tiene acceso.');
redirect('/tokens-api');
