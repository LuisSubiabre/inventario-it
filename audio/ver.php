<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_view('audio');

$pdo = db();
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$stmt = $pdo->prepare(
    "SELECT e.*, c.nombre AS categoria, u.nombre AS ubicacion
     FROM audio e
     JOIN categorias c ON c.id = e.categoria_id
     LEFT JOIN ubicaciones u ON u.id = e.ubicacion_id
     WHERE e.id = ?"
);
$stmt->execute([$id]);
$item = $stmt->fetch();

if (!$item) {
    flash_set('error', 'Ítem de audio no encontrado.');
    redirect('/audio');
}

$movStmt = $pdo->prepare(
    'SELECT * FROM movimientos_audio
     WHERE audio_id = ?
     ORDER BY COALESCE(fecha, DATE(created_at)) DESC, created_at DESC'
);
$movStmt->execute([$id]);
$movimientos = $movStmt->fetchAll();

render('audio/ver', [
    'title' => 'Ítem ' . $item['codigo'],
    'item' => $item,
    'movimientos' => $movimientos,
    'sensibles' => sensibles_vista($pdo, 'audio', (int) $item['id']),
]);
