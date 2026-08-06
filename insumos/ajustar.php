<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_permission('insumos.ajustar');

$pdo = db();
$id = isset($_GET['id']) ? (int) $_GET['id'] : post_int('id', 0);

$stmt = $pdo->prepare(
    "SELECT i.*, c.nombre AS categoria
     FROM insumos i
     JOIN categorias c ON c.id = i.categoria_id
     WHERE i.id = ?"
);
$stmt->execute([$id]);
$insumo = $stmt->fetch();

if (!$insumo) {
    flash_set('error', 'Insumo no encontrado.');
    redirect('/insumos');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tipo = post_string('tipo');
    $cantidad = post_int('cantidad', 0) ?? 0;
    $detalle = post_string('detalle');

    if (!in_array($tipo, ['entrada', 'salida', 'ajuste'], true)) {
        $errors[] = 'Tipo de movimiento inválido.';
    }
    if ($cantidad <= 0 && $tipo !== 'ajuste') {
        $errors[] = 'La cantidad debe ser mayor a 0.';
    }
    if ($tipo === 'ajuste' && $cantidad < 0) {
        $errors[] = 'El stock resultante no puede ser negativo.';
    }
    if ($tipo === 'salida' && $cantidad > (int) $insumo['stock']) {
        $errors[] = 'No hay stock suficiente para esa salida.';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $nuevoStock = (int) $insumo['stock'];
            if ($tipo === 'entrada') {
                $nuevoStock += $cantidad;
            } elseif ($tipo === 'salida') {
                $nuevoStock -= $cantidad;
            } else {
                $nuevoStock = $cantidad;
                $cantidad = abs($nuevoStock - (int) $insumo['stock']);
            }

            $upd = $pdo->prepare('UPDATE insumos SET stock = ? WHERE id = ?');
            $upd->execute([$nuevoStock, $id]);

            $mov = $pdo->prepare(
                'INSERT INTO movimientos_insumo (insumo_id, tipo, cantidad, detalle) VALUES (?, ?, ?, ?)'
            );
            $mov->execute([
                $id,
                $tipo,
                $cantidad,
                $detalle ?: ('Movimiento de ' . $tipo),
            ]);

            $pdo->commit();
            flash_set('success', 'Stock actualizado correctamente.');
            redirect('/insumos');
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = 'No se pudo ajustar el stock.';
        }
    }
}

$movStmt = $pdo->prepare(
    'SELECT * FROM movimientos_insumo WHERE insumo_id = ? ORDER BY created_at DESC LIMIT 20'
);
$movStmt->execute([$id]);
$movimientos = $movStmt->fetchAll();

render('insumos/ajustar', [
    'title' => 'Ajustar stock',
    'insumo' => $insumo,
    'movimientos' => $movimientos,
    'errors' => $errors,
]);
