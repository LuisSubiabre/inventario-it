<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_view('insumos');
require_permission('exportar.pdf');
require_once __DIR__ . '/../includes/pdf.php';

$pdo = db();

$ids = parse_request_ids();
$categoriaId = isset($_GET['categoria_id']) && $_GET['categoria_id'] !== '' ? (int) $_GET['categoria_id'] : null;
$soloBajo = isset($_GET['bajo']) && $_GET['bajo'] === '1';
$q = trim((string) ($_GET['q'] ?? ''));

$sql = "SELECT i.*, c.nombre AS categoria
        FROM insumos i
        JOIN categorias c ON c.id = i.categoria_id
        WHERE 1=1";
$params = [];

if ($ids) {
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $sql .= " AND i.id IN ($placeholders)";
    array_push($params, ...$ids);
} else {
    if ($categoriaId) {
        $sql .= ' AND i.categoria_id = ?';
        $params[] = $categoriaId;
    }
    if ($soloBajo) {
        $sql .= ' AND i.stock <= i.stock_minimo';
    }
    if ($q !== '') {
        $sql .= ' AND (i.nombre LIKE ? OR i.marca LIKE ?)';
        $like = '%' . $q . '%';
        array_push($params, $like, $like);
    }
}

$sql .= ' ORDER BY i.nombre ASC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$insumos = $stmt->fetchAll();

$rows = '';
foreach ($insumos as $item) {
    $alerta = ((int) $item['stock'] <= (int) $item['stock_minimo']) ? 'Sí' : 'No';
    $rows .= '<tr>'
        . '<td>' . e($item['nombre']) . '</td>'
        . '<td>' . e($item['categoria']) . '</td>'
        . '<td>' . e($item['marca'] ?? '—') . '</td>'
        . '<td>' . (int) $item['stock'] . ' ' . e($item['unidad']) . '</td>'
        . '<td>' . (int) $item['stock_minimo'] . '</td>'
        . '<td>' . $alerta . '</td>'
        . '</tr>';
}

if ($rows === '') {
    $rows = '<tr><td colspan="6">No hay insumos para exportar.</td></tr>';
}

$body = '<p>Total: ' . count($insumos) . ' insumo(s)</p>
<table>
  <thead>
    <tr>
      <th>Nombre</th><th>Categoría</th><th>Marca</th>
      <th>Stock</th><th>Mínimo</th><th>Stock bajo</th>
    </tr>
  </thead>
  <tbody>' . $rows . '</tbody>
</table>';

render_pdf(pdf_layout('Listado de insumos', $body), 'insumos-' . date('Ymd-His') . '.pdf');
