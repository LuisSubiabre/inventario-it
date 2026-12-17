<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_view('gimnasio');
require_permission('exportar.pdf');
require_once __DIR__ . '/../includes/pdf.php';

$pdo = db();
ensure_gimnasio_prestamo_datetime($pdo);
$incluirNotas = export_include_notas();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$stmt = $pdo->prepare('SELECT * FROM gimnasio_prestamos WHERE id = ?');
$stmt->execute([$id]);
$prestamo = $stmt->fetch();

if (!$prestamo || !empty($prestamo['eliminado_at'])) {
    flash_set('error', 'Préstamo no encontrado o eliminado.');
    redirect('/gimnasio');
}

$itemsStmt = $pdo->prepare(
    'SELECT i.*, m.nombre AS material, m.unidad
     FROM gimnasio_prestamo_items i
     JOIN gimnasio_materiales m ON m.id = i.material_id
     WHERE i.prestamo_id = ?
     ORDER BY m.nombre ASC'
);
$itemsStmt->execute([$id]);
$items = $itemsStmt->fetchAll();

$rows = '';
$totalPrestado = 0;
$totalDevuelto = 0;
$totalPendiente = 0;

foreach ($items as $item) {
    $prestado = (int) $item['cantidad'];
    $devuelto = (int) $item['cantidad_devuelta'];
    $pendiente = $prestado - $devuelto;
    $totalPrestado += $prestado;
    $totalDevuelto += $devuelto;
    $totalPendiente += $pendiente;

    $rows .= '<tr>'
        . '<td>' . e($item['material']) . '</td>'
        . '<td>' . $prestado . ' ' . e($item['unidad']) . '</td>'
        . '<td>' . $devuelto . '</td>'
        . '<td>' . $pendiente . '</td>'
        . '</tr>';
}

if ($rows === '') {
    $rows = '<tr><td colspan="4">Sin materiales en este préstamo.</td></tr>';
}

$histRows = '';
try {
    $histStmt = $pdo->prepare(
        "SELECT * FROM gimnasio_auditoria
         WHERE prestamo_id = ? AND accion = 'devolucion'
         ORDER BY created_at DESC, id DESC"
    );
    $histStmt->execute([$id]);
    foreach ($histStmt->fetchAll() as $ev) {
        $histRows .= '<tr>'
            . '<td>' . e(format_datetime($ev['created_at'] ?? null)) . '</td>'
            . '<td>' . e($ev['detalle'] ?? '—') . '</td>'
            . '<td>' . e($ev['usuario_nombre'] ?? '—') . '</td>'
            . '</tr>';
    }
} catch (Throwable $e) {
    $histRows = '';
}

$histSection = '';
if ($histRows !== '') {
    $histSection = '
<div class="section">
  <h2 style="font-size:14px;margin:0 0 8px;">Devoluciones / comentarios</h2>
  <table>
    <thead><tr><th>Fecha</th><th>Detalle</th><th>Usuario</th></tr></thead>
    <tbody>' . $histRows . '</tbody>
  </table>
</div>';
}

$titulo = 'Préstamo de gimnasio #' . (int) $prestamo['id'];
$body = '
<table>
  <tr><th style="width:180px">Funcionario</th><td>' . e($prestamo['funcionario_nombre']) . '</td></tr>
  <tr><th>RUT</th><td>' . e($prestamo['funcionario_rut'] ?? '—') . '</td></tr>
  <tr><th>Fecha y hora</th><td>' . e(format_datetime($prestamo['fecha_prestamo'])) . ' (Punta Arenas)</td></tr>
  <tr><th>Estado</th><td>' . e(gimnasio_estado_label($prestamo['estado'])) . '</td></tr>
  ' . ($incluirNotas ? '<tr><th>Notas</th><td>' . nl2br(e($prestamo['notas'] ?? '—')) . '</td></tr>' : '') . '
</table>

<div class="section">
  <p>Resumen: ' . $totalPrestado . ' prestado(s) · ' . $totalDevuelto . ' devuelto(s) · ' . $totalPendiente . ' pendiente(s)</p>
  <table>
    <thead>
      <tr>
        <th>Material</th>
        <th>Prestado</th>
        <th>Devuelto</th>
        <th>Pendiente</th>
      </tr>
    </thead>
    <tbody>' . $rows . '</tbody>
  </table>
</div>
' . $histSection . '
<div class="section" style="margin-top:36px;">
  <table style="width:100%;border:none;">
    <tr>
      <td style="border:none;width:50%;padding:0 16px;text-align:center;">
        <div style="border-top:1px solid #333;margin-top:48px;padding-top:6px;font-size:11px;">
          Entrega / responsable
        </div>
      </td>
      <td style="border:none;width:50%;padding:0 16px;text-align:center;">
        <div style="border-top:1px solid #333;margin-top:48px;padding-top:6px;font-size:11px;">
          ' . e($prestamo['funcionario_nombre']) . '<br>Recibe / firma
        </div>
      </td>
    </tr>
  </table>
</div>
';

render_pdf(
    pdf_layout($titulo, $body),
    'gimnasio-prestamo-' . $id . '-' . date('Ymd-His') . '.pdf'
);
