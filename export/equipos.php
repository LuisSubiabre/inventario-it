<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_view('equipos');
require_permission('exportar.pdf');
require_once __DIR__ . '/../includes/pdf.php';

$pdo = db();
$incluirNotas = export_include_notas();

$ids = parse_request_ids();
$categoriaId = isset($_GET['categoria_id']) && $_GET['categoria_id'] !== '' ? (int) $_GET['categoria_id'] : null;
$estado = isset($_GET['estado']) && $_GET['estado'] !== '' ? (string) $_GET['estado'] : null;
$ubicacionId = isset($_GET['ubicacion_id']) && $_GET['ubicacion_id'] !== '' ? (int) $_GET['ubicacion_id'] : null;
$q = trim((string) ($_GET['q'] ?? ''));

$sql = "SELECT e.*, c.nombre AS categoria, u.nombre AS ubicacion
        FROM equipos e
        JOIN categorias c ON c.id = e.categoria_id
        LEFT JOIN ubicaciones u ON u.id = e.ubicacion_id
        WHERE 1=1";
$params = [];

if ($ids) {
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $sql .= " AND e.id IN ($placeholders)";
    array_push($params, ...$ids);
} else {
    if ($categoriaId) {
        $sql .= ' AND e.categoria_id = ?';
        $params[] = $categoriaId;
    }
    if ($estado) {
        $sql .= ' AND e.estado = ?';
        $params[] = $estado;
    }
    if ($ubicacionId) {
        $sql .= ' AND e.ubicacion_id = ?';
        $params[] = $ubicacionId;
    }
    if ($q !== '') {
        $sql .= ' AND (e.codigo LIKE ? OR e.marca LIKE ? OR e.modelo LIKE ? OR e.numero_serie LIKE ? OR e.asignado_a LIKE ?)';
        $like = '%' . $q . '%';
        array_push($params, $like, $like, $like, $like, $like);
    }
}

$sql .= ' ORDER BY e.codigo ASC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$equipos = $stmt->fetchAll();

$colCount = $incluirNotas ? 6 : 7;
$rows = '';
foreach ($equipos as $item) {
    $equipoTxt = e(trim(($item['marca'] ?? '') . ' ' . ($item['modelo'] ?? '')) ?: '—');
    $rows .= '<tr>'
        . '<td>' . e($item['codigo']) . '</td>'
        . '<td>' . e($item['categoria']) . '</td>'
        . '<td>' . $equipoTxt . '</td>'
        . '<td>' . e($item['numero_serie'] ?? '—') . '</td>';
    if (!$incluirNotas) {
        $rows .= '<td>' . e(estado_label($item['estado'])) . '</td>';
    }
    $rows .= '<td>' . e($item['asignado_a'] ?? '—') . '</td>';
    if (!$incluirNotas) {
        $rows .= '<td>' . e($item['ubicacion'] ?? '—') . '</td>';
    }
    if ($incluirNotas) {
        $rows .= '<td>' . e($item['notas'] ?? '—') . '</td>';
    }
    $rows .= '</tr>';
}

if ($rows === '') {
    $rows = '<tr><td colspan="' . $colCount . '">No hay equipos para exportar.</td></tr>';
}

if ($incluirNotas) {
    $headerCols = '<th>Código</th><th>Categoría</th><th>Equipo</th><th>Serie</th><th>Asignado a</th><th>Notas</th>';
} else {
    $headerCols = '<th>Código</th><th>Categoría</th><th>Equipo</th><th>Serie</th><th>Estado</th><th>Asignado a</th><th>Ubicación</th>';
}

$body = '<p>Total: ' . count($equipos) . ' equipo(s)'
    . ($incluirNotas ? ' · Con notas' : '')
    . '</p>
<table>
  <thead>
    <tr>' . $headerCols . '</tr>
  </thead>
  <tbody>' . $rows . '</tbody>
</table>';

render_pdf(
    pdf_layout('Listado de equipos', $body, ['compact' => $incluirNotas]),
    'equipos-' . date('Ymd-His') . '.pdf'
);
