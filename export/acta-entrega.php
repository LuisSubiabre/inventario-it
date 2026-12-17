<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_permission('exportar.pdf');
require_once __DIR__ . '/../includes/pdf.php';

$pdo = db();
$config = app_config();

$tipo = trim((string) ($_GET['tipo'] ?? 'equipo'));
if (!in_array($tipo, ['equipo', 'audio'], true)) {
    flash_set('error', 'Tipo de acta inválido.');
    redirect('/');
}

require_view($tipo === 'audio' ? 'audio' : 'equipos');

$ids = parse_request_ids();
if (!$ids) {
    flash_set('error', 'Selecciona al menos un ítem para generar el acta.');
    redirect($tipo === 'audio' ? '/audio' : '/equipos');
}

$receptorNombre = trim((string) ($_GET['nombre'] ?? ''));
$receptorRut = trim((string) ($_GET['rut'] ?? ''));

if ($receptorNombre === '' || $receptorRut === '') {
    flash_set('error', 'Indica el nombre y RUT de quien firma el acta.');
    redirect($tipo === 'audio' ? '/audio' : '/equipos');
}

$placeholders = implode(',', array_fill(0, count($ids), '?'));

if ($tipo === 'audio') {
    $sql = "SELECT a.codigo, a.marca, a.modelo, a.numero_serie, a.estado, a.asignado_a,
                   c.nombre AS categoria, u.nombre AS ubicacion
            FROM audio a
            JOIN categorias c ON c.id = a.categoria_id
            LEFT JOIN ubicaciones u ON u.id = a.ubicacion_id
            WHERE a.id IN ($placeholders)
            ORDER BY a.codigo ASC";
    $tituloTipo = 'equipos de audio';
} else {
    $sql = "SELECT e.codigo, e.marca, e.modelo, e.numero_serie, e.estado, e.asignado_a,
                   c.nombre AS categoria, u.nombre AS ubicacion
            FROM equipos e
            JOIN categorias c ON c.id = e.categoria_id
            LEFT JOIN ubicaciones u ON u.id = e.ubicacion_id
            WHERE e.id IN ($placeholders)
            ORDER BY e.codigo ASC";
    $tituloTipo = 'equipos informáticos';
}

$stmt = $pdo->prepare($sql);
$stmt->execute($ids);
$items = $stmt->fetchAll();

if (!$items) {
    flash_set('error', 'No se encontraron ítems para el acta.');
    redirect($tipo === 'audio' ? '/audio' : '/equipos');
}

$orgName = e((string) ($config['org_name'] ?? 'Liceo Experimental Umag'));
$fecha = date('d/m/Y');
$hora = date('H:i');
$entregadoPor = e((string) (current_user()['nombre'] ?? 'Responsable'));
$receptorNombreSafe = e($receptorNombre);
$receptorRutSafe = e($receptorRut);

$rows = '';
foreach ($items as $item) {
    $nombre = trim(($item['marca'] ?? '') . ' ' . ($item['modelo'] ?? ''));
    $rows .= '<tr>'
        . '<td>' . e($item['codigo']) . '</td>'
        . '<td>' . e($item['categoria']) . '</td>'
        . '<td>' . e($nombre !== '' ? $nombre : '—') . '</td>'
        . '<td>' . e($item['numero_serie'] ?? '—') . '</td>'
        . '<td>' . e($item['ubicacion'] ?? '—') . '</td>'
        . '</tr>';
}

$body = '
<style>
  .acta-header { margin-bottom: 18px; }
  .acta-org { font-size: 13px; font-weight: bold; text-transform: uppercase; }
  .acta-sub { color: #555; font-size: 11px; margin-top: 2px; }
  .acta-text { margin: 12px 0; line-height: 1.45; }
  .acta-meta { margin: 10px 0 16px; }
  .acta-meta td { border: none; padding: 3px 0; }
  .firmas { width: 100%; margin-top: 48px; }
  .firmas td { border: none; width: 50%; text-align: center; vertical-align: top; padding: 0 16px; }
  .firma-line { border-top: 1px solid #333; margin-top: 56px; padding-top: 6px; font-size: 11px; }
  .nota { margin-top: 22px; font-size: 10px; color: #666; }
</style>

<div class="acta-header">
  <div class="acta-org">' . $orgName . '</div>
  <div class="acta-sub">Acta de entrega de ' . e($tituloTipo) . '</div>
</div>

<div class="acta-text">
  Con fecha <strong>' . $fecha . '</strong> a las <strong>' . $hora . '</strong> hrs.,
  se deja constancia de la entrega de los bienes de inventario que se detallan a continuación.
</div>

<table class="acta-meta">
  <tr><td><strong>Entregado por:</strong> ' . $entregadoPor . '</td></tr>
  <tr><td><strong>Recibe (nombre):</strong> ' . $receptorNombreSafe . '</td></tr>
  <tr><td><strong>RUT:</strong> ' . $receptorRutSafe . '</td></tr>
  <tr><td><strong>Cantidad de ítems:</strong> ' . count($items) . '</td></tr>
</table>

<table>
  <thead>
    <tr>
      <th>Código</th>
      <th>Categoría</th>
      <th>Descripción</th>
      <th>Serie</th>
      <th>Ubicación</th>
    </tr>
  </thead>
  <tbody>' . $rows . '</tbody>
</table>

<div class="acta-text">
  El receptor declara haber recibido los ítems en las condiciones registradas y se compromete
  a su buen uso y custodia mientras permanezcan bajo su responsabilidad.
</div>

<table class="firmas">
  <tr>
    <td>
      <div class="firma-line">
        <strong>' . $entregadoPor . '</strong><br>
        Firma y nombre de quien entrega
      </div>
    </td>
    <td>
      <div class="firma-line">
        <strong>' . $receptorNombreSafe . '</strong><br>
        RUT ' . $receptorRutSafe . '<br>
        Firma de quien recibe
      </div>
    </td>
  </tr>
</table>

<div class="nota">
  Documento generado electrónicamente para firma manuscrita. No se almacena en el sistema.
</div>
';

render_pdf(
    pdf_layout('Acta de entrega', $body),
    'acta-entrega-' . date('Ymd-His') . '.pdf'
);
