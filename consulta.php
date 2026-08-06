<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pdo = db();
$config = require __DIR__ . '/includes/config.php';

$codigo = trim((string) ($_GET['c'] ?? $_GET['codigo'] ?? ''));
$codigo = rawurldecode($codigo);

$item = null;
$tipo = null;

if ($codigo !== '') {
    $stmt = $pdo->prepare(
        "SELECT e.id, e.codigo, e.marca, e.modelo, e.numero_serie, e.estado, e.asignado_a, e.notas,
                c.nombre AS categoria, u.nombre AS ubicacion
         FROM equipos e
         JOIN categorias c ON c.id = e.categoria_id
         LEFT JOIN ubicaciones u ON u.id = e.ubicacion_id
         WHERE e.codigo = ?
         LIMIT 1"
    );
    $stmt->execute([$codigo]);
    $item = $stmt->fetch() ?: null;
    if ($item) {
        $tipo = 'equipo';
    } else {
        $stmt = $pdo->prepare(
            "SELECT a.id, a.codigo, a.marca, a.modelo, a.numero_serie, a.estado, a.asignado_a, a.notas,
                    c.nombre AS categoria, u.nombre AS ubicacion
             FROM audio a
             JOIN categorias c ON c.id = a.categoria_id
             LEFT JOIN ubicaciones u ON u.id = a.ubicacion_id
             WHERE a.codigo = ?
             LIMIT 1"
        );
        $stmt->execute([$codigo]);
        $item = $stmt->fetch() ?: null;
        if ($item) {
            $tipo = 'audio';
        }
    }
}

render('consulta/item', [
    'title' => $item ? ('Ítem ' . $item['codigo']) : 'Consulta de inventario',
    'layout' => 'public',
    'item' => $item,
    'tipo' => $tipo,
    'codigoBuscado' => $codigo,
    'orgName' => $config['org_name'] ?? '',
    'appName' => $config['app_name'],
]);
