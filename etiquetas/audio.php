<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_view('audio');

require_permission('etiquetas.imprimir');

$pdo = db();

$categoriaId = isset($_GET['categoria_id']) && $_GET['categoria_id'] !== '' ? (int) $_GET['categoria_id'] : null;
$estado = isset($_GET['estado']) && $_GET['estado'] !== '' ? (string) $_GET['estado'] : null;
$etiqueta = isset($_GET['etiqueta']) && $_GET['etiqueta'] !== '' ? (string) $_GET['etiqueta'] : null;
$q = trim((string) ($_GET['q'] ?? ''));

$sql = "SELECT a.id, a.codigo, a.marca, a.modelo, a.numero_serie, a.estado, a.asignado_a,
               a.etiqueta_impresa, c.nombre AS categoria
        FROM audio a
        JOIN categorias c ON c.id = a.categoria_id
        WHERE 1=1";
$params = [];

if ($categoriaId) {
    $sql .= ' AND a.categoria_id = ?';
    $params[] = $categoriaId;
}
if ($estado) {
    $sql .= ' AND a.estado = ?';
    $params[] = $estado;
}
if ($etiqueta === '1' || $etiqueta === '0') {
    $sql .= ' AND a.etiqueta_impresa = ?';
    $params[] = (int) $etiqueta;
}
if ($q !== '') {
    $sql .= ' AND (a.codigo LIKE ? OR a.marca LIKE ? OR a.modelo LIKE ? OR a.numero_serie LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}

$sql .= ' ORDER BY a.etiqueta_impresa ASC, a.codigo ASC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

$categorias = $pdo->query("SELECT id, nombre FROM categorias WHERE tipo = 'audio' ORDER BY nombre")->fetchAll();

render('etiquetas/audio', [
    'title' => 'Etiquetas de audio',
    'items' => $items,
    'categorias' => $categorias,
    'filters' => [
        'categoria_id' => $categoriaId,
        'estado' => $estado,
        'etiqueta' => $etiqueta,
        'q' => $q,
    ],
]);
