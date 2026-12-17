<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_view('gimnasio');
require_permission('exportar.pdf');
require_once __DIR__ . '/../includes/pdf.php';

$pdo = db();
ensure_gimnasio_prestamo_datetime($pdo);
$incluirNotas = export_include_notas();

$desde = trim((string) ($_GET['desde'] ?? ''));
$hasta = trim((string) ($_GET['hasta'] ?? ''));
$estado = trim((string) ($_GET['estado'] ?? ''));
$q = trim((string) ($_GET['q'] ?? ''));

if ($desde !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde)) {
    flash_set('error', 'Fecha «desde» inválida.');
    redirect('/gimnasio');
}
if ($hasta !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta)) {
    flash_set('error', 'Fecha «hasta» inválida.');
    redirect('/gimnasio');
}

if ($desde === '' && $hasta === '') {
    // Por defecto: mes actual (Punta Arenas)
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

$sql = 'SELECT p.*
        FROM gimnasio_prestamos p
        WHERE p.eliminado_at IS NULL
          AND DATE(p.fecha_prestamo) BETWEEN ? AND ?';
$params = [$desde, $hasta];

if (in_array($estado, ['activo', 'parcial', 'devuelto'], true)) {
    $sql .= ' AND p.estado = ?';
    $params[] = $estado;
}

if ($q !== '') {
    $sql .= ' AND (p.funcionario_nombre LIKE ? OR p.funcionario_rut LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like);
}

$sql .= ' ORDER BY p.fecha_prestamo ASC, p.id ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$prestamos = $stmt->fetchAll();

$itemsStmt = $pdo->prepare(
    'SELECT i.cantidad, i.cantidad_devuelta, m.nombre AS material, m.unidad
     FROM gimnasio_prestamo_items i
     JOIN gimnasio_materiales m ON m.id = i.material_id
     WHERE i.prestamo_id = ?
     ORDER BY m.nombre ASC'
);

$rows = '';
$detalleHtml = '';
$totalesMaterial = [];

foreach ($prestamos as $p) {
    $itemsStmt->execute([(int) $p['id']]);
    $items = $itemsStmt->fetchAll();

    $pendientes = 0;
    $lineas = [];
    foreach ($items as $item) {
        $prestado = (int) $item['cantidad'];
        $devuelto = (int) $item['cantidad_devuelta'];
        $pendiente = $prestado - $devuelto;
        $pendientes += $pendiente;
        $lineas[] = e($item['material']) . ' ' . $prestado . ' (dev. ' . $devuelto . ')';

        $nombre = (string) $item['material'];
        if (!isset($totalesMaterial[$nombre])) {
            $totalesMaterial[$nombre] = ['prestado' => 0, 'devuelto' => 0, 'unidad' => $item['unidad']];
        }
        $totalesMaterial[$nombre]['prestado'] += $prestado;
        $totalesMaterial[$nombre]['devuelto'] += $devuelto;
    }

    $rows .= '<tr>'
        . '<td>' . e(format_datetime($p['fecha_prestamo'])) . '</td>'
        . '<td>' . e($p['funcionario_nombre']) . '</td>'
        . '<td>' . e($p['funcionario_rut'] ?? '—') . '</td>'
        . '<td>' . e(gimnasio_estado_label($p['estado'])) . '</td>'
        . '<td>' . e(implode('; ', $lineas) ?: '—') . '</td>'
        . '<td>' . $pendientes . '</td>';
    if ($incluirNotas) {
        $rows .= '<td>' . e($p['notas'] ?? '—') . '</td>';
    }
    $rows .= '</tr>';

    $detalleItems = '';
    foreach ($items as $item) {
        $detalleItems .= '<tr>'
            . '<td>' . e($item['material']) . '</td>'
            . '<td>' . (int) $item['cantidad'] . '</td>'
            . '<td>' . (int) $item['cantidad_devuelta'] . '</td>'
            . '<td>' . ((int) $item['cantidad'] - (int) $item['cantidad_devuelta']) . '</td>'
            . '</tr>';
    }
    if ($detalleItems === '') {
        $detalleItems = '<tr><td colspan="4">Sin ítems</td></tr>';
    }

    $detalleHtml .= '
    <div class="section" style="page-break-inside:avoid;">
      <h2 style="font-size:13px;margin:14px 0 6px;">#' . (int) $p['id'] . ' · ' . e($p['funcionario_nombre']) . '</h2>
      <div class="meta" style="margin-bottom:6px;">'
        . e(format_datetime($p['fecha_prestamo']))
        . ' · ' . e(gimnasio_estado_label($p['estado']))
        . ' · RUT ' . e($p['funcionario_rut'] ?? '—')
        . ($incluirNotas ? ' · Notas: ' . e($p['notas'] ?? '—') : '')
        . '</div>
      <table>
        <thead><tr><th>Material</th><th>Prestado</th><th>Devuelto</th><th>Pendiente</th></tr></thead>
        <tbody>' . $detalleItems . '</tbody>
      </table>
    </div>';
}

if ($rows === '') {
    $rows = '<tr><td colspan="' . ($incluirNotas ? 7 : 6) . '">No hay préstamos en el período seleccionado.</td></tr>';
}

$totalesRows = '';
ksort($totalesMaterial);
foreach ($totalesMaterial as $nombre => $t) {
    $totalesRows .= '<tr>'
        . '<td>' . e($nombre) . '</td>'
        . '<td>' . (int) $t['prestado'] . ' ' . e((string) $t['unidad']) . '</td>'
        . '<td>' . (int) $t['devuelto'] . '</td>'
        . '<td>' . ((int) $t['prestado'] - (int) $t['devuelto']) . '</td>'
        . '</tr>';
}
if ($totalesRows === '') {
    $totalesRows = '<tr><td colspan="4">Sin movimientos de material.</td></tr>';
}

$periodo = format_date($desde) . ' — ' . format_date($hasta);
$filtroEstado = in_array($estado, ['activo', 'parcial', 'devuelto'], true)
    ? gimnasio_estado_label($estado)
    : 'Todos';

$body = '
<p><strong>Período:</strong> ' . e($periodo) . ' (Punta Arenas)<br>
<strong>Estado:</strong> ' . e($filtroEstado) . '<br>
<strong>Total préstamos:</strong> ' . count($prestamos)
    . ($incluirNotas ? '<br><strong>Notas:</strong> incluidas' : '')
    . '</p>

<table>
  <thead>
    <tr>
      <th>Fecha y hora</th>
      <th>Funcionario</th>
      <th>RUT</th>
      <th>Estado</th>
      <th>Materiales</th>
      <th>Pend.</th>
      ' . ($incluirNotas ? '<th>Notas</th>' : '') . '
    </tr>
  </thead>
  <tbody>' . $rows . '</tbody>
</table>

<div class="section">
  <h2 style="font-size:14px;margin:0 0 8px;">Totales por material</h2>
  <table>
    <thead>
      <tr><th>Material</th><th>Prestado</th><th>Devuelto</th><th>Pendiente</th></tr>
    </thead>
    <tbody>' . $totalesRows . '</tbody>
  </table>
</div>

' . ($prestamos ? '<div class="section"><h2 style="font-size:14px;margin:16px 0 0;">Detalle por préstamo</h2>' . $detalleHtml . '</div>' : '');

render_pdf(
    pdf_layout('Reporte de préstamos — Gimnasio', $body),
    'gimnasio-reporte-' . $desde . '_' . $hasta . '.pdf'
);
