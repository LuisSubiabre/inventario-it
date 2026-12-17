<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_view('insumos');
require_permission('exportar.pdf');
require_once __DIR__ . '/../includes/pdf.php';

$pdo = db();
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$stmt = $pdo->prepare(
    "SELECT i.*, c.nombre AS categoria
     FROM insumos i
     JOIN categorias c ON c.id = i.categoria_id
     WHERE i.id = ?"
);
$stmt->execute([$id]);
$insumo = $stmt->fetch();

if (!$insumo) {
    flash_set('error', 'Insumo no encontrado.');
    redirect('/insumos');
}

$limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 50;
if ($limit < 1) {
    $limit = 50;
}
if ($limit > 500) {
    $limit = 500;
}

$movStmt = $pdo->prepare(
    'SELECT * FROM movimientos_insumo
     WHERE insumo_id = ?
     ORDER BY created_at DESC, id DESC
     LIMIT ' . $limit
);
$movStmt->execute([$id]);
$movimientos = $movStmt->fetchAll();

$totales = ['entrada' => 0, 'salida' => 0, 'ajuste' => 0];
$movRows = '';
foreach ($movimientos as $mov) {
    $t = (string) $mov['tipo'];
    if (isset($totales[$t])) {
        $totales[$t] += (int) $mov['cantidad'];
    }
    $movRows .= '<tr>'
        . '<td>' . e(format_datetime($mov['created_at'])) . '</td>'
        . '<td>' . e(movimiento_tipo_label($t)) . '</td>'
        . '<td>' . (int) $mov['cantidad'] . ' ' . e($insumo['unidad']) . '</td>'
        . '<td>' . e($mov['detalle'] ?? '—') . '</td>'
        . '</tr>';
}

if ($movRows === '') {
    $movRows = '<tr><td colspan="4">Sin movimientos.</td></tr>';
}

$stockBajo = ((int) $insumo['stock'] <= (int) $insumo['stock_minimo']) ? 'Sí' : 'No';
$titulo = 'Insumo: ' . e($insumo['nombre']);

$body = '
<table>
  <tr><th>Nombre</th><td>' . e($insumo['nombre']) . '</td></tr>
  <tr><th>Categoría</th><td>' . e($insumo['categoria']) . '</td></tr>
  <tr><th>Marca</th><td>' . e($insumo['marca'] ?? '—') . '</td></tr>
  <tr><th>Stock actual</th><td>' . (int) $insumo['stock'] . ' ' . e($insumo['unidad']) . '</td></tr>
  <tr><th>Stock mínimo</th><td>' . (int) $insumo['stock_minimo'] . '</td></tr>
  <tr><th>Stock bajo</th><td>' . $stockBajo . '</td></tr>
</table>

<div class="section">
  <h2 style="font-size:14px;margin:0 0 8px;">Últimos movimientos</h2>
  <p>Mostrando hasta ' . count($movimientos) . ' registro(s)
    · Entradas ' . $totales['entrada']
    . ' · Salidas ' . $totales['salida']
    . ' · Ajustes ' . $totales['ajuste'] . '</p>
  <table>
    <thead>
      <tr><th>Fecha</th><th>Tipo</th><th>Cantidad</th><th>Detalle</th></tr>
    </thead>
    <tbody>' . $movRows . '</tbody>
  </table>
</div>';

$slug = preg_replace('/[^a-zA-Z0-9_-]+/', '-', (string) $insumo['nombre']) ?: 'insumo';
render_pdf(
    pdf_layout($titulo, $body, ['compact' => true]),
    'insumo-' . $slug . '-' . date('Ymd') . '.pdf'
);
