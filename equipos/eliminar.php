<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_permission('equipos.eliminar');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/equipos');
}

$pdo = db();
$id = post_int('id', 0);

$stmt = $pdo->prepare('SELECT id, codigo FROM equipos WHERE id = ?');
$stmt->execute([$id]);
$equipo = $stmt->fetch();

if (!$equipo) {
    flash_set('error', 'Equipo no encontrado.');
    redirect('/equipos');
}

sensibles_borrar_item($pdo, 'equipo', $id);

$del = $pdo->prepare('DELETE FROM equipos WHERE id = ?');
$del->execute([$id]);

flash_set('success', 'Equipo ' . $equipo['codigo'] . ' eliminado.');
redirect('/equipos');
