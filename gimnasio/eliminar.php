<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_permission('gimnasio.eliminar');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/gimnasio');
}

$pdo = db();
ensure_gimnasio_prestamo_datetime($pdo);

$id = post_int('id', 0) ?? 0;

$stmt = $pdo->prepare('SELECT * FROM gimnasio_prestamos WHERE id = ?');
$stmt->execute([$id]);
$prestamo = $stmt->fetch();

if (!$prestamo) {
    flash_set('error', 'Préstamo no encontrado.');
    redirect('/gimnasio');
}

if (!empty($prestamo['eliminado_at'])) {
    flash_set('info', 'Ese préstamo ya estaba eliminado.');
    redirect('/gimnasio');
}

$itemsStmt = $pdo->prepare(
    'SELECT i.*, m.nombre AS material
     FROM gimnasio_prestamo_items i
     JOIN gimnasio_materiales m ON m.id = i.material_id
     WHERE i.prestamo_id = ?'
);
$itemsStmt->execute([$id]);
$items = $itemsStmt->fetchAll();

$resumen = [];
foreach ($items as $item) {
    $pendiente = (int) $item['cantidad'] - (int) $item['cantidad_devuelta'];
    $resumen[] = $item['material'] . ': prestado ' . (int) $item['cantidad']
        . ', devuelto ' . (int) $item['cantidad_devuelta']
        . ', pendiente ' . $pendiente;
}

$user = current_user();
$quien = (string) ($user['nombre'] ?? 'Usuario');

try {
    $pdo->beginTransaction();

    // Devuelve al stock lo que aún estaba pendiente (el préstamo deja de existir operativamente).
    $stockStmt = $pdo->prepare(
        'UPDATE gimnasio_materiales SET stock = stock + ? WHERE id = ?'
    );
    foreach ($items as $item) {
        $pendiente = (int) $item['cantidad'] - (int) $item['cantidad_devuelta'];
        if ($pendiente > 0) {
            $stockStmt->execute([$pendiente, (int) $item['material_id']]);
        }
    }

    $upd = $pdo->prepare(
        'UPDATE gimnasio_prestamos
         SET eliminado_at = ?, eliminado_por = ?
         WHERE id = ? AND eliminado_at IS NULL'
    );
    $upd->execute([now_app('Y-m-d H:i:s'), $quien, $id]);

    if ($upd->rowCount() !== 1) {
        throw new RuntimeException('No se pudo marcar el préstamo como eliminado.');
    }

    $detalle = 'Préstamo #' . $id
        . ' a ' . $prestamo['funcionario_nombre']
        . ' (' . format_datetime($prestamo['fecha_prestamo']) . ')'
        . ' · Estado: ' . gimnasio_estado_label($prestamo['estado'])
        . ' · ' . implode(' · ', $resumen);

    gimnasio_registrar_auditoria($pdo, 'eliminacion', $id, $detalle);

    $pdo->commit();
    flash_set('success', 'Préstamo eliminado. Queda registrado en el historial de auditoría.');
    redirect('/gimnasio');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash_set('error', 'No se pudo eliminar el préstamo.');
    redirect('/gimnasio/ver?id=' . $id);
}
