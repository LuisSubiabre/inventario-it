<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pdo = db();

$equiposPorEstado = $pdo->query(
    "SELECT estado, COUNT(*) AS total FROM equipos GROUP BY estado"
)->fetchAll();

$totalesEstado = [
    'disponible' => 0,
    'asignado' => 0,
    'reparacion' => 0,
    'baja' => 0,
];

foreach ($equiposPorEstado as $row) {
    $totalesEstado[$row['estado']] = (int) $row['total'];
}

$totalEquipos = array_sum($totalesEstado);
$totalInsumos = (int) $pdo->query('SELECT COUNT(*) FROM insumos')->fetchColumn();

$stockBajo = $pdo->query(
    "SELECT i.*, c.nombre AS categoria
     FROM insumos i
     JOIN categorias c ON c.id = i.categoria_id
     WHERE i.stock <= i.stock_minimo
     ORDER BY i.stock ASC, i.nombre ASC
     LIMIT 10"
)->fetchAll();

$ultimosEquipos = $pdo->query(
    "SELECT m.*, e.codigo, e.marca, e.modelo
     FROM movimientos_equipo m
     JOIN equipos e ON e.id = m.equipo_id
     ORDER BY m.created_at DESC
     LIMIT 8"
)->fetchAll();

$ultimosInsumos = $pdo->query(
    "SELECT m.*, i.nombre
     FROM movimientos_insumo m
     JOIN insumos i ON i.id = m.insumo_id
     ORDER BY m.created_at DESC
     LIMIT 8"
)->fetchAll();

render('dashboard', [
    'title' => 'Inicio',
    'totalEquipos' => $totalEquipos,
    'totalesEstado' => $totalesEstado,
    'totalInsumos' => $totalInsumos,
    'stockBajo' => $stockBajo,
    'ultimosEquipos' => $ultimosEquipos,
    'ultimosInsumos' => $ultimosInsumos,
]);
