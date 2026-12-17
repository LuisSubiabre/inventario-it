<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_view('equipos');

$pdo = db();
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$stmt = $pdo->prepare(
    "SELECT e.*, c.nombre AS categoria, u.nombre AS ubicacion
     FROM equipos e
     JOIN categorias c ON c.id = e.categoria_id
     LEFT JOIN ubicaciones u ON u.id = e.ubicacion_id
     WHERE e.id = ?"
);
$stmt->execute([$id]);
$equipo = $stmt->fetch();

if (!$equipo) {
    flash_set('error', 'Equipo no encontrado.');
    redirect('/equipos');
}

$movStmt = $pdo->prepare(
    'SELECT * FROM movimientos_equipo
     WHERE equipo_id = ?
     ORDER BY COALESCE(fecha, DATE(created_at)) DESC, created_at DESC'
);
$movStmt->execute([$id]);
$movimientos = $movStmt->fetchAll();

render('equipos/ver', [
    'title' => 'Equipo ' . $equipo['codigo'],
    'equipo' => $equipo,
    'movimientos' => $movimientos,
    'sensibles' => sensibles_vista($pdo, 'equipo', (int) $equipo['id']),
]);
