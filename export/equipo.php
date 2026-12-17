<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_view('equipos');
require_permission('exportar.pdf');
require_once __DIR__ . '/../includes/pdf.php';

$pdo = db();
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$incluirNotas = export_include_notas();

$stmt = $pdo->prepare(
    "SELECT e.*, c.nombre AS categoria, u.nombre AS ubicacion
     FROM equipos e
     JOIN categorias c ON c.id = e.categoria_id
     LEFT JOIN ubicaciones u ON u.id = e.ubicacion_id
     WHERE e.id = ?"
);
$stmt->execute([$id]);
$equipo = $stmt->fetch();

if (!$equipo) {
    flash_set('error', 'Equipo no encontrado.');
    redirect('/equipos');
}

$movStmt = $pdo->prepare(
    'SELECT * FROM movimientos_equipo
     WHERE equipo_id = ?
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

$titulo = 'Equipo ' . e($equipo['codigo']);
$body = '
<table>
  <tr><th>Código</th><td>' . e($equipo['codigo']) . '</td></tr>
  <tr><th>Categoría</th><td>' . e($equipo['categoria']) . '</td></tr>
  <tr><th>Marca / Modelo</th><td>' . e(trim(($equipo['marca'] ?? '') . ' ' . ($equipo['modelo'] ?? '')) ?: '—') . '</td></tr>
  <tr><th>Número de serie</th><td>' . e($equipo['numero_serie'] ?? '—') . '</td></tr>
  <tr><th>Estado</th><td>' . e(estado_label($equipo['estado'])) . '</td></tr>
  <tr><th>Asignado a</th><td>' . e($equipo['asignado_a'] ?? '—') . '</td></tr>
  <tr><th>Ubicación</th><td>' . e($equipo['ubicacion'] ?? '—') . '</td></tr>
  ' . ($incluirNotas ? '<tr><th>Notas</th><td>' . nl2br(e($equipo['notas'] ?? '—')) . '</td></tr>' : '') . '
</table>

<div class="section">
  <h2 style="font-size:14px;margin:0 0 8px;">Historial de movimientos</h2>
  <table>
    <thead>
      <tr><th>Fecha</th><th>Tipo</th><th>Motivo</th><th>Detalle</th></tr>
    </thead>
    <tbody>' . $movRows . '</tbody>
  </table>
</div>';

render_pdf(pdf_layout($titulo, $body), 'equipo-' . $equipo['codigo'] . '-' . date('Ymd') . '.pdf');
