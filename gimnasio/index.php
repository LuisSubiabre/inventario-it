<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

if (!can_any(['gimnasio.materiales', 'gimnasio.prestar', 'gimnasio.devolver', 'gimnasio.eliminar'])) {
    require_permission('gimnasio.prestar');
}

$pdo = db();
ensure_gimnasio_prestamo_datetime($pdo);

$estado = isset($_GET['estado']) && $_GET['estado'] !== '' ? (string) $_GET['estado'] : '';
$q = trim((string) ($_GET['q'] ?? ''));
$desde = trim((string) ($_GET['desde'] ?? ''));
$hasta = trim((string) ($_GET['hasta'] ?? ''));

if ($desde !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde)) {
    $desde = '';
}
if ($hasta !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta)) {
    $hasta = '';
}

$sql = 'SELECT p.*,
               (SELECT COALESCE(SUM(i.cantidad - i.cantidad_devuelta), 0)
                FROM gimnasio_prestamo_items i WHERE i.prestamo_id = p.id) AS pendientes
        FROM gimnasio_prestamos p
        WHERE p.eliminado_at IS NULL';
$params = [];

if ($desde !== '') {
    $sql .= ' AND DATE(p.fecha_prestamo) >= ?';
    $params[] = $desde;
}
if ($hasta !== '') {
    $sql .= ' AND DATE(p.fecha_prestamo) <= ?';
    $params[] = $hasta;
}

if (in_array($estado, ['activo', 'parcial', 'devuelto'], true)) {
    $sql .= ' AND p.estado = ?';
    $params[] = $estado;
}

if ($q !== '') {
    $sql .= ' AND (p.funcionario_nombre LIKE ? OR p.funcionario_rut LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like);
}

$sql .= ' ORDER BY p.fecha_prestamo DESC, p.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$prestamos = $stmt->fetchAll();

$activos = (int) $pdo->query(
    "SELECT COUNT(*) FROM gimnasio_prestamos
     WHERE estado IN ('activo', 'parcial') AND eliminado_at IS NULL"
)->fetchColumn();

render('gimnasio/index', [
    'title' => 'Gimnasio',
    'prestamos' => $prestamos,
    'activos' => $activos,
    'filters' => [
        'estado' => $estado,
        'q' => $q,
        'desde' => $desde,
        'hasta' => $hasta,
    ],
]);
