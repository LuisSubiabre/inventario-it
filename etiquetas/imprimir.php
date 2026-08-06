<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_permission('etiquetas.imprimir');

$pdo = db();

$ids = [];
if (isset($_GET['ids']) && is_string($_GET['ids'])) {
    foreach (explode(',', $_GET['ids']) as $raw) {
        $id = (int) trim($raw);
        if ($id > 0) {
            $ids[] = $id;
        }
    }
}

if (isset($_GET['id'])) {
    $ids[] = (int) $_GET['id'];
}

$ids = array_values(array_unique($ids));

if (!$ids) {
    flash_set('error', 'Selecciona al menos un equipo para imprimir etiquetas.');
    redirect('/etiquetas');
}

$placeholders = implode(',', array_fill(0, count($ids), '?'));
$stmt = $pdo->prepare(
    "SELECT e.id, e.codigo, e.marca, e.modelo, e.numero_serie,
            c.nombre AS categoria, u.nombre AS ubicacion
     FROM equipos e
     JOIN categorias c ON c.id = e.categoria_id
     LEFT JOIN ubicaciones u ON u.id = e.ubicacion_id
     WHERE e.id IN ($placeholders)
     ORDER BY e.codigo ASC"
);
$stmt->execute($ids);
$equipos = $stmt->fetchAll();

if (!$equipos) {
    flash_set('error', 'No se encontraron equipos para imprimir.');
    redirect('/etiquetas');
}

$config = require __DIR__ . '/../includes/config.php';

render('etiquetas/imprimir', [
    'title' => 'Imprimir etiquetas',
    'layout' => 'print',
    'equipos' => $equipos,
    'appName' => $config['app_name'],
    'orgName' => $config['org_name'] ?? 'Liceo Experimental UMAG',
]);
