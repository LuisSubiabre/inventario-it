<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

if (!can_any(['gimnasio.materiales', 'gimnasio.prestar', 'gimnasio.devolver', 'gimnasio.eliminar'])) {
    require_permission('gimnasio.prestar');
}

$pdo = db();
ensure_gimnasio_prestamo_datetime($pdo);
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$errors = [];

$stmt = $pdo->prepare('SELECT * FROM gimnasio_prestamos WHERE id = ?');
$stmt->execute([$id]);
$prestamo = $stmt->fetch();

if (!$prestamo) {
    flash_set('error', 'Préstamo no encontrado.');
    redirect('/gimnasio');
}

if (!empty($prestamo['eliminado_at'])) {
    flash_set('info', 'Este préstamo fue eliminado y solo queda en el historial de auditoría.');
    redirect('/gimnasio');
}

$itemsStmt = $pdo->prepare(
    'SELECT i.*, m.nombre AS material, m.unidad
     FROM gimnasio_prestamo_items i
     JOIN gimnasio_materiales m ON m.id = i.material_id
     WHERE i.prestamo_id = ?
     ORDER BY m.nombre ASC'
);
$itemsStmt->execute([$id]);
$items = $itemsStmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_permission('gimnasio.devolver');

    if (($prestamo['estado'] ?? '') === 'devuelto') {
        flash_set('info', 'Este préstamo ya está completamente devuelto.');
        redirect('/gimnasio/ver?id=' . $id);
    }

    $devolverRaw = $_POST['devolver'] ?? [];
    if (!is_array($devolverRaw)) {
        $devolverRaw = [];
    }
    $comentario = post_string('comentario');

    $movimientos = [];
    foreach ($items as $item) {
        $itemId = (int) $item['id'];
        $pendiente = (int) $item['cantidad'] - (int) $item['cantidad_devuelta'];
        if ($pendiente <= 0) {
            continue;
        }

        $qty = isset($devolverRaw[$itemId]) ? (int) $devolverRaw[$itemId] : 0;
        if ($qty < 0) {
            $errors[] = 'Cantidad inválida para «' . $item['material'] . '».';
            continue;
        }
        if ($qty > $pendiente) {
            $errors[] = 'No puedes devolver más de lo pendiente de «' . $item['material'] . '» (' . $pendiente . ').';
            continue;
        }
        if ($qty > 0) {
            $movimientos[] = [
                'item' => $item,
                'cantidad' => $qty,
            ];
        }
    }

    if (!$errors && !$movimientos) {
        $errors[] = 'Indica al menos una cantidad a devolver (o marca Devolver todo).';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $updItem = $pdo->prepare(
                'UPDATE gimnasio_prestamo_items
                 SET cantidad_devuelta = cantidad_devuelta + ?
                 WHERE id = ? AND cantidad_devuelta + ? <= cantidad'
            );
            $updStock = $pdo->prepare(
                'UPDATE gimnasio_materiales SET stock = stock + ? WHERE id = ?'
            );

            foreach ($movimientos as $mov) {
                $itemId = (int) $mov['item']['id'];
                $mid = (int) $mov['item']['material_id'];
                $qty = (int) $mov['cantidad'];
                $updItem->execute([$qty, $itemId, $qty]);
                if ($updItem->rowCount() !== 1) {
                    throw new RuntimeException('No se pudo actualizar «' . $mov['item']['material'] . '».');
                }
                $updStock->execute([$qty, $mid]);
            }

            $check = $pdo->prepare(
                'SELECT
                    SUM(cantidad - cantidad_devuelta) AS pendientes,
                    SUM(cantidad_devuelta) AS devueltos
                 FROM gimnasio_prestamo_items
                 WHERE prestamo_id = ?'
            );
            $check->execute([$id]);
            $totales = $check->fetch() ?: ['pendientes' => 0, 'devueltos' => 0];
            $pendientes = (int) $totales['pendientes'];
            $devueltos = (int) $totales['devueltos'];

            $nuevoEstado = 'activo';
            if ($pendientes === 0) {
                $nuevoEstado = 'devuelto';
            } elseif ($devueltos > 0) {
                $nuevoEstado = 'parcial';
            }

            $updPrestamo = $pdo->prepare('UPDATE gimnasio_prestamos SET estado = ? WHERE id = ?');
            $updPrestamo->execute([$nuevoEstado, $id]);

            $lineasDev = [];
            foreach ($movimientos as $mov) {
                $lineasDev[] = $mov['item']['material'] . ': ' . (int) $mov['cantidad'];
            }
            $detalleAud = ($nuevoEstado === 'devuelto' ? 'Devolución completa' : 'Devolución parcial')
                . ' · ' . implode(', ', $lineasDev);
            if ($comentario !== '') {
                $detalleAud .= ' · Comentario: ' . $comentario;
            }
            gimnasio_registrar_auditoria($pdo, 'devolucion', $id, $detalleAud);

            $pdo->commit();
            flash_set('success', $nuevoEstado === 'devuelto'
                ? 'Devolución completa registrada.'
                : 'Devolución parcial registrada.');
            redirect('/gimnasio/ver?id=' . $id);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = $e->getMessage() !== '' ? $e->getMessage() : 'No se pudo registrar la devolución.';
        }
    }

    // Recargar ítems tras error
    $itemsStmt->execute([$id]);
    $items = $itemsStmt->fetchAll();
}

$historial = [];
try {
    $histStmt = $pdo->prepare(
        'SELECT * FROM gimnasio_auditoria
         WHERE prestamo_id = ?
         ORDER BY created_at DESC, id DESC'
    );
    $histStmt->execute([$id]);
    $historial = $histStmt->fetchAll();
} catch (Throwable $e) {
    $historial = [];
}

render('gimnasio/ver', [
    'title' => 'Préstamo #' . $id,
    'prestamo' => $prestamo,
    'items' => $items,
    'historial' => $historial,
    'errors' => $errors,
    'comentario' => $comentario ?? '',
]);
