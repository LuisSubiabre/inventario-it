<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_view('insumos');

$pdo = db();

$categoriaId = isset($_GET['categoria_id']) && $_GET['categoria_id'] !== '' ? (int) $_GET['categoria_id'] : null;
$soloBajo = isset($_GET['bajo']) && $_GET['bajo'] === '1';
$q = trim((string) ($_GET['q'] ?? ''));

$sql = "SELECT i.*, c.nombre AS categoria
        FROM insumos i
        JOIN categorias c ON c.id = i.categoria_id
        WHERE 1=1";
$params = [];

if ($categoriaId) {
    $sql .= ' AND i.categoria_id = ?';
    $params[] = $categoriaId;
}
if ($soloBajo) {
    $sql .= ' AND i.stock <= i.stock_minimo';
}
if ($q !== '') {
    $sql .= ' AND (i.nombre LIKE ? OR i.marca LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like);
}

$sql .= ' ORDER BY i.nombre ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$insumos = $stmt->fetchAll();

$categorias = $pdo->query("SELECT id, nombre FROM categorias WHERE tipo = 'insumo' ORDER BY nombre")->fetchAll();

render('insumos/index', [
    'title' => 'Insumos',
    'insumos' => $insumos,
    'categorias' => $categorias,
    'filters' => [
        'categoria_id' => $categoriaId,
        'bajo' => $soloBajo,
        'q' => $q,
    ],
]);
