<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_view('equipos');

$pdo = db();

$categoriaId = isset($_GET['categoria_id']) && $_GET['categoria_id'] !== '' ? (int) $_GET['categoria_id'] : null;
$estado = isset($_GET['estado']) && $_GET['estado'] !== '' ? (string) $_GET['estado'] : null;
$ubicacionId = isset($_GET['ubicacion_id']) && $_GET['ubicacion_id'] !== '' ? (int) $_GET['ubicacion_id'] : null;
$etiqueta = isset($_GET['etiqueta']) && $_GET['etiqueta'] !== '' ? (string) $_GET['etiqueta'] : null;
$q = trim((string) ($_GET['q'] ?? ''));

$sql = "SELECT e.*, c.nombre AS categoria, u.nombre AS ubicacion
        FROM equipos e
        JOIN categorias c ON c.id = e.categoria_id
        LEFT JOIN ubicaciones u ON u.id = e.ubicacion_id
        WHERE 1=1";
$params = [];

if ($categoriaId) {
    $sql .= ' AND e.categoria_id = ?';
    $params[] = $categoriaId;
}
if ($estado) {
    $sql .= ' AND e.estado = ?';
    $params[] = $estado;
}
if ($ubicacionId) {
    $sql .= ' AND e.ubicacion_id = ?';
    $params[] = $ubicacionId;
}
if ($etiqueta === '1' || $etiqueta === '0') {
    $sql .= ' AND e.etiqueta_impresa = ?';
    $params[] = (int) $etiqueta;
}
if ($q !== '') {
    $sql .= ' AND (e.codigo LIKE ? OR e.marca LIKE ? OR e.modelo LIKE ? OR e.numero_serie LIKE ? OR e.asignado_a LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like, $like);
}

$sql .= ' ORDER BY e.codigo ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$equipos = $stmt->fetchAll();

$categorias = $pdo->query("SELECT id, nombre FROM categorias WHERE tipo = 'equipo' ORDER BY nombre")->fetchAll();
$ubicaciones = $pdo->query('SELECT id, nombre FROM ubicaciones ORDER BY nombre')->fetchAll();

render('equipos/index', [
    'title' => 'Equipos',
    'equipos' => $equipos,
    'categorias' => $categorias,
    'ubicaciones' => $ubicaciones,
    'filters' => [
        'categoria_id' => $categoriaId,
        'estado' => $estado,
        'ubicacion_id' => $ubicacionId,
        'etiqueta' => $etiqueta,
        'q' => $q,
    ],
]);
