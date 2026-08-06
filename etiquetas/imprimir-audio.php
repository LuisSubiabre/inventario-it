<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_permission('etiquetas.imprimir');

$pdo = db();
$ids = parse_request_ids();

if (isset($_GET['id'])) {
    $id = (int) $_GET['id'];
    if ($id > 0) {
        $ids[] = $id;
    }
    $ids = array_values(array_unique($ids));
}

if (!$ids) {
    flash_set('error', 'Selecciona al menos un ítem de audio para imprimir etiquetas.');
    redirect('/etiquetas/audio');
}

$placeholders = implode(',', array_fill(0, count($ids), '?'));
$stmt = $pdo->prepare(
    "SELECT a.id, a.codigo, a.marca, a.modelo, a.numero_serie, c.nombre AS categoria
     FROM audio a
     JOIN categorias c ON c.id = a.categoria_id
     WHERE a.id IN ($placeholders)
     ORDER BY a.codigo ASC"
);
$stmt->execute($ids);
$items = $stmt->fetchAll();

if (!$items) {
    flash_set('error', 'No se encontraron ítems de audio para imprimir.');
    redirect('/etiquetas/audio');
}

$config = require __DIR__ . '/../includes/config.php';

render('etiquetas/imprimir-audio', [
    'title' => 'Imprimir etiquetas de audio',
    'layout' => 'print',
    'items' => $items,
    'appName' => $config['app_name'],
    'orgName' => $config['org_name'] ?? 'Liceo Experimental UMAG',
]);
