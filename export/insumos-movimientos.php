<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_view('insumos');
require_permission('exportar.pdf');
require_once __DIR__ . '/../includes/pdf.php';

$pdo = db();

$desde = trim((string) ($_GET['desde'] ?? ''));
$hasta = trim((string) ($_GET['hasta'] ?? ''));
$tipo = trim((string) ($_GET['tipo'] ?? ''));
$categoriaId = isset($_GET['categoria_id']) && $_GET['categoria_id'] !== '' ? (int) $_GET['categoria_id'] : null;
$q = trim((string) ($_GET['q'] ?? ''));

if ($desde !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde)) {
    flash_set('error', 'Fecha «desde» inválida.');
    redirect('/insumos');
}
if ($hasta !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta)) {
    flash_set('error', 'Fecha «hasta» inválida.');
    redirect('/insumos');
}

if ($desde === '' && $hasta === '') {
    $desde = now_app('Y-m-01');
    $hasta = now_app('Y-m-d');
} elseif ($desde === '') {
    $desde = $hasta;
} elseif ($hasta === '') {
    $hasta = $desde;
}

if ($desde > $hasta) {
    [$desde, $hasta] = [$hasta, $desde];
}

$sql = "SELECT m.*, i.nombre AS insumo, i.unidad, i.marca, c.nombre AS categoria
        FROM movimientos_insumo m
        JOIN insumos i ON i.id = m.insumo_id
        JOIN categorias c ON c.id = i.categoria_id
        WHERE DATE(m.created_at) BETWEEN ? AND ?";
$params = [$desde, $hasta];

if (in_array($tipo, ['entrada', 'salida', 'ajuste'], true)) {
    $sql .= ' AND m.tipo = ?';
    $params[] = $tipo;
}

if ($categoriaId) {
    $sql .= ' AND i.categoria_id = ?';
    $params[] = $categoriaId;
}

if ($q !== '') {
    $sql .= ' AND (i.nombre LIKE ? OR i.marca LIKE ? OR m.detalle LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}

$sql .= ' ORDER BY m.created_at ASC, m.id ASC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$movimientos = $stmt->fetchAll();

$totales = ['entrada' => 0, 'salida' => 0, 'ajuste' => 0];
$rows = '';
foreach ($movimientos as $mov) {
    $t = (string) $mov['tipo'];
    if (isset($totales[$t])) {
        $totales[$t] += (int) $mov['cantidad'];
    }
    $rows .= '<tr>'
        . '<td>' . e(format_datetime($mov['created_at'])) . '</td>'
        . '<td>' . e($mov['insumo']) . '</td>'
        . '<td>' . e($mov['categoria']) . '</td>'
        . '<td>' . e(movimiento_tipo_label($t)) . '</td>'
        . '<td>' . (int) $mov['cantidad'] . ' ' . e($mov['unidad']) . '</td>'
        . '<td>' . e($mov['detalle'] ?? '—') . '</td>'
        . '</tr>';
}

if ($rows === '') {
    $rows = '<tr><td colspan="6">No hay movimientos en el rango seleccionado.</td></tr>';
}

$desdeLabel = format_date($desde);
$hastaLabel = format_date($hasta);

$body = '<p>Periodo: ' . e($desdeLabel) . ' — ' . e($hastaLabel)
    . ' · Total: ' . count($movimientos) . ' movimiento(s)</p>
<p>Resumen: Entradas ' . $totales['entrada']
    . ' · Salidas ' . $totales['salida']
    . ' · Ajustes ' . $totales['ajuste'] . '</p>
<table>
  <thead>
    <tr>
      <th>Fecha</th><th>Insumo</th><th>Categoría</th>
      <th>Tipo</th><th>Cantidad</th><th>Detalle</th>
    </tr>
  </thead>
  <tbody>' . $rows . '</tbody>
</table>';

render_pdf(
    pdf_layout('Movimientos de insumos', $body, ['compact' => true]),
    'insumos-movimientos-' . $desde . '_' . $hasta . '.pdf'
);
