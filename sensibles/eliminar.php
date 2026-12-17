<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

if (!is_admin()) {
    flash_set('error', 'Solo un administrador puede gestionar datos sensibles.');
    redirect('/');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/');
}

$pdo = db();
$id = (int) post_int('id', 0);

$stmt = $pdo->prepare('SELECT id, tipo, item_id, etiqueta FROM datos_sensibles WHERE id = ?');
$stmt->execute([$id]);
$dato = $stmt->fetch();

if (!$dato) {
    flash_set('error', 'Dato sensible no encontrado.');
    redirect('/');
}

$pdo->prepare('DELETE FROM datos_sensibles WHERE id = ?')->execute([$id]);
sensibles_registrar($pdo, $id, (string) $dato['tipo'], (int) $dato['item_id'], (string) $dato['etiqueta'], 'eliminar');

flash_set('success', 'Dato sensible «' . $dato['etiqueta'] . '» eliminado.');
redirect(sensibles_ruta_item((string) $dato['tipo'], (int) $dato['item_id']) . '#datos-sensibles');
