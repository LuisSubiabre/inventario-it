<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_permission('insumos.editar');

$pdo = db();
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$stmt = $pdo->prepare('SELECT * FROM insumos WHERE id = ?');
$stmt->execute([$id]);
$insumo = $stmt->fetch();

if (!$insumo) {
    flash_set('error', 'Insumo no encontrado.');
    redirect('/insumos');
}

$categorias = $pdo->query("SELECT id, nombre FROM categorias WHERE tipo = 'insumo' ORDER BY nombre")->fetchAll();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $insumo = array_merge($insumo, [
        'categoria_id' => post_int('categoria_id'),
        'nombre' => post_string('nombre'),
        'marca' => post_string('marca'),
        'stock_minimo' => post_int('stock_minimo', 0) ?? 0,
        'unidad' => post_string('unidad', 'unidad') ?: 'unidad',
    ]);

    if (!$insumo['categoria_id']) {
        $errors[] = 'La categoría es obligatoria.';
    }
    if ($insumo['nombre'] === '') {
        $errors[] = 'El nombre es obligatorio.';
    }
    if ($insumo['stock_minimo'] < 0) {
        $errors[] = 'El stock mínimo no puede ser negativo.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare(
            'UPDATE insumos
             SET categoria_id = ?, nombre = ?, marca = ?, stock_minimo = ?, unidad = ?
             WHERE id = ?'
        );
        $stmt->execute([
            $insumo['categoria_id'],
            $insumo['nombre'],
            $insumo['marca'] ?: null,
            $insumo['stock_minimo'],
            $insumo['unidad'],
            $id,
        ]);

        flash_set('success', 'Insumo actualizado. Para cambiar el stock usa Ajustar.');
        redirect('/insumos');
    }
}

render('insumos/form', [
    'title' => 'Editar insumo',
    'insumo' => $insumo,
    'categorias' => $categorias,
    'errors' => $errors,
    'action' => '/insumos/editar?id=' . $id,
    'isEdit' => true,
]);
