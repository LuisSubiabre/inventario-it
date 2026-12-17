<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_view('equipos');

require_permission('etiquetas.imprimir');

$pdo = db();

$categoriaId = isset($_GET['categoria_id']) && $_GET['categoria_id'] !== '' ? (int) $_GET['categoria_id'] : null;
$estado = isset($_GET['estado']) && $_GET['estado'] !== '' ? (string) $_GET['estado'] : null;
$etiqueta = isset($_GET['etiqueta']) && $_GET['etiqueta'] !== '' ? (string) $_GET['etiqueta'] : null;
$q = trim((string) ($_GET['q'] ?? ''));

$sql = "SELECT e.id, e.codigo, e.marca, e.modelo, e.numero_serie, e.estado, e.asignado_a,
               e.etiqueta_impresa, c.nombre AS categoria
        FROM equipos e
        JOIN categorias c ON c.id = e.categoria_id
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
if ($etiqueta === '1' || $etiqueta === '0') {
    $sql .= ' AND e.etiqueta_impresa = ?';
    $params[] = (int) $etiqueta;
}
if ($q !== '') {
    $sql .= ' AND (e.codigo LIKE ? OR e.marca LIKE ? OR e.modelo LIKE ? OR e.numero_serie LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}

$sql .= ' ORDER BY e.etiqueta_impresa ASC, e.codigo ASC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$equipos = $stmt->fetchAll();

$categorias = $pdo->query("SELECT id, nombre FROM categorias WHERE tipo = 'equipo' ORDER BY nombre")->fetchAll();

render('etiquetas/index', [
    'title' => 'Etiquetas de inventario',
    'equipos' => $equipos,
    'categorias' => $categorias,
    'filters' => [
        'categoria_id' => $categoriaId,
        'estado' => $estado,
        'etiqueta' => $etiqueta,
        'q' => $q,
    ],
]);
