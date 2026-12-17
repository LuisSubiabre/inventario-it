<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_view('audio');
require_permission('exportar.pdf');
require_once __DIR__ . '/../includes/pdf.php';

$pdo = db();
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$incluirNotas = export_include_notas();

$stmt = $pdo->prepare(
    "SELECT a.*, c.nombre AS categoria, u.nombre AS ubicacion
     FROM audio a
     JOIN categorias c ON c.id = a.categoria_id
     LEFT JOIN ubicaciones u ON u.id = a.ubicacion_id
     WHERE a.id = ?"
);
$stmt->execute([$id]);
$item = $stmt->fetch();

if (!$item) {
    flash_set('error', 'Ítem de audio no encontrado.');
    redirect('/audio');
}

$movStmt = $pdo->prepare(
    'SELECT * FROM movimientos_audio
     WHERE audio_id = ?
     ORDER BY COALESCE(fecha, DATE(created_at)) DESC, created_at DESC'
);
$movStmt->execute([$id]);
$movimientos = $movStmt->fetchAll();

$movRows = '';
foreach ($movimientos as $mov) {
    $fecha = !empty($mov['fecha'])
        ? format_date($mov['fecha'])
        : date('d/m/Y H:i', strtotime($mov['created_at']));
    $motivo = !empty($mov['motivo']) ? motivo_devolucion_label($mov['motivo']) : '—';
    $movRows .= '<tr>'
        . '<td>' . e($fecha) . '</td>'
        . '<td>' . e(movimiento_tipo_label($mov['tipo'])) . '</td>'
        . '<td>' . e($motivo) . '</td>'
        . '<td>' . e($mov['detalle'] ?? '') . '</td>'
        . '</tr>';
}

if ($movRows === '') {
    $movRows = '<tr><td colspan="4">Sin movimientos.</td></tr>';
}

$titulo = 'Audio ' . e($item['codigo']);
$body = '
<table>
  <tr><th>Código</th><td>' . e($item['codigo']) . '</td></tr>
  <tr><th>Categoría</th><td>' . e($item['categoria']) . '</td></tr>
  <tr><th>Marca / Modelo</th><td>' . e(trim(($item['marca'] ?? '') . ' ' . ($item['modelo'] ?? '')) ?: '—') . '</td></tr>
  <tr><th>Número de serie</th><td>' . e($item['numero_serie'] ?? '—') . '</td></tr>
  <tr><th>Estado</th><td>' . e(estado_label($item['estado'])) . '</td></tr>
  <tr><th>Asignado a</th><td>' . e($item['asignado_a'] ?? '—') . '</td></tr>
  <tr><th>Ubicación</th><td>' . e($item['ubicacion'] ?? '—') . '</td></tr>
  ' . ($incluirNotas ? '<tr><th>Notas</th><td>' . nl2br(e($item['notas'] ?? '—')) . '</td></tr>' : '') . '
</table>
<h2>Historial</h2>
<table>
  <thead><tr><th>Fecha</th><th>Tipo</th><th>Motivo</th><th>Detalle</th></tr></thead>
  <tbody>' . $movRows . '</tbody>
</table>';

render_pdf(pdf_layout($titulo, $body), 'audio-' . preg_replace('/[^A-Za-z0-9_-]/', '', $item['codigo']) . '.pdf');
