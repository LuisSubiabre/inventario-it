<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_permission('audio.eliminar');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/audio');
}

$pdo = db();
$id = post_int('id', 0);

$stmt = $pdo->prepare('SELECT id, codigo FROM audio WHERE id = ?');
$stmt->execute([$id]);
$item = $stmt->fetch();

if (!$item) {
    flash_set('error', 'Ítem de audio no encontrado.');
    redirect('/audio');
}

sensibles_borrar_item($pdo, 'audio', $id);

$del = $pdo->prepare('DELETE FROM audio WHERE id = ?');
$del->execute([$id]);

flash_set('success', 'Ítem ' . $item['codigo'] . ' eliminado.');
redirect('/audio');
