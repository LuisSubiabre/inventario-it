<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_view('audio');
require_permission('exportar.pdf');
require_once __DIR__ . '/../includes/pdf.php';

$pdo = db();
$incluirNotas = export_include_notas();

$ids = parse_request_ids();
$categoriaId = isset($_GET['categoria_id']) && $_GET['categoria_id'] !== '' ? (int) $_GET['categoria_id'] : null;
$estado = isset($_GET['estado']) && $_GET['estado'] !== '' ? (string) $_GET['estado'] : null;
$ubicacionId = isset($_GET['ubicacion_id']) && $_GET['ubicacion_id'] !== '' ? (int) $_GET['ubicacion_id'] : null;
$q = trim((string) ($_GET['q'] ?? ''));

$sql = "SELECT a.*, c.nombre AS categoria, u.nombre AS ubicacion
        FROM audio a
        JOIN categorias c ON c.id = a.categoria_id
        LEFT JOIN ubicaciones u ON u.id = a.ubicacion_id
        WHERE 1=1";
$params = [];

if ($ids) {
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $sql .= " AND a.id IN ($placeholders)";
    array_push($params, ...$ids);
} else {
    if ($categoriaId) {
        $sql .= ' AND a.categoria_id = ?';
        $params[] = $categoriaId;
    }
    if ($estado) {
        $sql .= ' AND a.estado = ?';
        $params[] = $estado;
    }
    if ($ubicacionId) {
        $sql .= ' AND a.ubicacion_id = ?';
        $params[] = $ubicacionId;
    }
    if ($q !== '') {
        $sql .= ' AND (a.codigo LIKE ? OR a.marca LIKE ? OR a.modelo LIKE ? OR a.numero_serie LIKE ? OR a.asignado_a LIKE ?)';
        $like = '%' . $q . '%';
        array_push($params, $like, $like, $like, $like, $like);
    }
}

$sql .= ' ORDER BY a.codigo ASC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

$colCount = $incluirNotas ? 6 : 7;
$rows = '';
foreach ($items as $item) {
    $nombre = e(trim(($item['marca'] ?? '') . ' ' . ($item['modelo'] ?? '')) ?: '—');
    $rows .= '<tr>'
        . '<td>' . e($item['codigo']) . '</td>'
        . '<td>' . e($item['categoria']) . '</td>'
        . '<td>' . $nombre . '</td>'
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
    $rows = '<tr><td colspan="' . $colCount . '">No hay ítems de audio para exportar.</td></tr>';
}

if ($incluirNotas) {
    $headerCols = '<th>Código</th><th>Categoría</th><th>Ítem</th><th>Serie</th><th>Asignado a</th><th>Notas</th>';
} else {
    $headerCols = '<th>Código</th><th>Categoría</th><th>Ítem</th><th>Serie</th><th>Estado</th><th>Asignado a</th><th>Ubicación</th>';
}

$body = '<p>Total: ' . count($items) . ' ítem(s)'
    . ($incluirNotas ? ' · Con notas' : '')
    . '</p>
<table>
  <thead>
    <tr>' . $headerCols . '</tr>
  </thead>
  <tbody>' . $rows . '</tbody>
</table>';

render_pdf(
    pdf_layout('Listado de audio', $body, ['compact' => $incluirNotas]),
    'audio-' . date('Ymd-His') . '.pdf'
);
