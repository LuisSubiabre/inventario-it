<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_permission('insumos.eliminar');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/insumos');
}

$pdo = db();
$id = post_int('id', 0);

$stmt = $pdo->prepare('SELECT id, nombre FROM insumos WHERE id = ?');
$stmt->execute([$id]);
$insumo = $stmt->fetch();

if (!$insumo) {
    flash_set('error', 'Insumo no encontrado.');
    redirect('/insumos');
}

$del = $pdo->prepare('DELETE FROM insumos WHERE id = ?');
$del->execute([$id]);

flash_set('success', 'Insumo eliminado.');
redirect('/insumos');
