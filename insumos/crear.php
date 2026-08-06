<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_permission('insumos.crear');

$pdo = db();
$categorias = $pdo->query("SELECT id, nombre FROM categorias WHERE tipo = 'insumo' ORDER BY nombre")->fetchAll();
$errors = [];

$insumo = [
    'categoria_id' => '',
    'nombre' => '',
    'marca' => '',
    'stock' => 0,
    'stock_minimo' => 0,
    'unidad' => 'unidad',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $insumo = [
        'categoria_id' => post_int('categoria_id'),
        'nombre' => post_string('nombre'),
        'marca' => post_string('marca'),
        'stock' => post_int('stock', 0) ?? 0,
        'stock_minimo' => post_int('stock_minimo', 0) ?? 0,
        'unidad' => post_string('unidad', 'unidad') ?: 'unidad',
    ];

    if (!$insumo['categoria_id']) {
        $errors[] = 'La categoría es obligatoria.';
    }
    if ($insumo['nombre'] === '') {
        $errors[] = 'El nombre es obligatorio.';
    }
    if ($insumo['stock'] < 0 || $insumo['stock_minimo'] < 0) {
        $errors[] = 'Stock y mínimo no pueden ser negativos.';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                'INSERT INTO insumos (categoria_id, nombre, marca, stock, stock_minimo, unidad)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $insumo['categoria_id'],
                $insumo['nombre'],
                $insumo['marca'] ?: null,
                $insumo['stock'],
                $insumo['stock_minimo'],
                $insumo['unidad'],
            ]);

            $insumoId = (int) $pdo->lastInsertId();

            if ($insumo['stock'] > 0) {
                $mov = $pdo->prepare(
                    'INSERT INTO movimientos_insumo (insumo_id, tipo, cantidad, detalle) VALUES (?, ?, ?, ?)'
                );
                $mov->execute([$insumoId, 'entrada', $insumo['stock'], 'Stock inicial']);
            }

            $pdo->commit();
            flash_set('success', 'Insumo creado correctamente.');
            redirect('/insumos');
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = 'No se pudo guardar el insumo.';
        }
    }
}

render('insumos/form', [
    'title' => 'Nuevo insumo',
    'insumo' => $insumo,
    'categorias' => $categorias,
    'errors' => $errors,
    'action' => '/insumos/crear',
    'isEdit' => false,
]);
