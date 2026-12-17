<?php

declare(strict_types=1);

/**
 * API JSON de solo lectura (sin sesión). Rutas en docs/API.md.
 * .htaccess envía /api/... aquí con ?ruta=...
 */

date_default_timezone_set('America/Punta_Arenas');

require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/api.php';

set_exception_handler(static function (Throwable $e): void {
    error_log('API: ' . $e->getMessage());
    api_error(500, 'Error interno.');
});

api_cors();

$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($metodo === 'OPTIONS') {
    http_response_code(204);
    exit;
}
if ($metodo !== 'GET') {
    header('Allow: GET, OPTIONS');
    api_error(405, 'La API es de solo lectura: usa GET.');
}

$ruta = trim((string) ($_GET['ruta'] ?? ''), '/');
$partes = $ruta === '' ? [] : explode('/', $ruta);

const API_ESTADOS = ['disponible', 'asignado', 'reparacion', 'baja'];

if ($partes === [] || $partes === ['v1']) {
    api_send(200, [
        'nombre' => (app_config()['app_name'] ?? 'Inventario') . ' API',
        'version' => 'v1',
        'autenticacion' => 'Authorization: Bearer <token>',
        'endpoints' => [
            'GET /api/v1/audio',
            'GET /api/v1/audio/{id|codigo}',
            'GET /api/v1/audio/resumen',
            'GET /api/v1/categorias',
            'GET /api/v1/ubicaciones',
        ],
        'estados' => array_map(static fn ($e) => ['valor' => $e, 'label' => estado_label($e)], API_ESTADOS),
    ]);
}

if ($partes[0] !== 'v1') {
    api_error(404, 'Versión de API desconocida. Usa /api/v1/.');
}

$pdo = db();
api_autenticar($pdo, 'audio.leer');

$recurso = $partes[1] ?? '';
$ref = $partes[2] ?? null;

if (count($partes) > 3) {
    api_error(404, 'Ruta no encontrada.');
}

$selectAudio = "SELECT a.id, a.codigo, a.marca, a.modelo, a.numero_serie, a.estado, a.asignado_a,
                       a.categoria_id, a.ubicacion_id, a.etiqueta_impresa, a.created_at, a.updated_at,
                       c.nombre AS categoria, u.nombre AS ubicacion
                FROM audio a
                JOIN categorias c ON c.id = a.categoria_id
                LEFT JOIN ubicaciones u ON u.id = a.ubicacion_id";

// GET /api/v1/audio
if ($recurso === 'audio' && $ref === null) {
    $where = [];
    $params = [];

    if (($v = api_get_int('categoria_id')) !== null) {
        $where[] = 'a.categoria_id = ?';
        $params[] = $v;
    }
    if (($v = api_get_int('ubicacion_id')) !== null) {
        $where[] = 'a.ubicacion_id = ?';
        $params[] = $v;
    }
    $estado = trim((string) ($_GET['estado'] ?? ''));
    if ($estado !== '') {
        if (!in_array($estado, API_ESTADOS, true)) {
            api_error(422, 'Estado inválido. Valores: ' . implode(', ', API_ESTADOS) . '.');
        }
        $where[] = 'a.estado = ?';
        $params[] = $estado;
    }
    $q = trim((string) ($_GET['q'] ?? ''));
    if ($q !== '') {
        $where[] = '(a.codigo LIKE ? OR a.marca LIKE ? OR a.modelo LIKE ? OR a.numero_serie LIKE ? OR a.asignado_a LIKE ?)';
        $like = '%' . addcslashes($q, '%_\\') . '%';
        array_push($params, $like, $like, $like, $like, $like);
    }
    $desde = trim((string) ($_GET['actualizado_desde'] ?? ''));
    if ($desde !== '') {
        try {
            $fecha = (new DateTimeImmutable($desde, app_timezone()))->setTimezone(app_timezone());
        } catch (Exception) {
            api_error(422, 'actualizado_desde debe ser una fecha (por ejemplo 2026-12-01 o 2026-12-01T10:00:00-03:00).');
        }
        $where[] = 'a.updated_at >= ?';
        $params[] = $fecha->format('Y-m-d H:i:s');
    }

    $pagina = max(1, api_get_int('pagina') ?? 1);
    $porPagina = min(200, max(1, api_get_int('por_pagina') ?? 50));
    $sqlWhere = $where ? ' WHERE ' . implode(' AND ', $where) : '';

    $count = $pdo->prepare('SELECT COUNT(*) FROM audio a' . $sqlWhere);
    $count->execute($params);
    $total = (int) $count->fetchColumn();

    $stmt = $pdo->prepare($selectAudio . $sqlWhere . ' ORDER BY a.codigo ASC LIMIT ' . $porPagina . ' OFFSET ' . (($pagina - 1) * $porPagina));
    $stmt->execute($params);

    api_send(200, [
        'data' => array_map('api_audio_formato', $stmt->fetchAll()),
        'meta' => [
            'total' => $total,
            'pagina' => $pagina,
            'por_pagina' => $porPagina,
            'paginas' => (int) ceil($total / $porPagina),
        ],
    ]);
}

// GET /api/v1/audio/resumen
if ($recurso === 'audio' && $ref === 'resumen') {
    $porEstado = array_fill_keys(API_ESTADOS, 0);
    foreach ($pdo->query('SELECT estado, COUNT(*) n FROM audio GROUP BY estado') as $fila) {
        $porEstado[$fila['estado']] = (int) $fila['n'];
    }
    $porCategoria = $pdo->query(
        "SELECT c.id, c.nombre, COUNT(a.id) AS total
         FROM categorias c LEFT JOIN audio a ON a.categoria_id = c.id
         WHERE c.tipo = 'audio' GROUP BY c.id, c.nombre ORDER BY c.nombre"
    )->fetchAll();

    api_send(200, ['data' => [
        'total' => array_sum($porEstado),
        'por_estado' => $porEstado,
        'por_categoria' => array_map(static fn ($c) => ['id' => (int) $c['id'], 'nombre' => $c['nombre'], 'total' => (int) $c['total']], $porCategoria),
    ]]);
}

// GET /api/v1/audio/{id|codigo}
if ($recurso === 'audio' && $ref !== null) {
    $porId = ctype_digit($ref);
    $stmt = $pdo->prepare($selectAudio . ($porId ? ' WHERE a.id = ?' : ' WHERE a.codigo = ?') . ' LIMIT 1');
    $stmt->execute([$porId ? (int) $ref : $ref]);
    $item = $stmt->fetch();
    if (!$item) {
        api_error(404, 'Ítem de audio no encontrado.');
    }

    $mov = $pdo->prepare(
        'SELECT tipo, detalle, motivo, fecha, created_at FROM movimientos_audio
         WHERE audio_id = ? ORDER BY COALESCE(fecha, DATE(created_at)) DESC, created_at DESC'
    );
    $mov->execute([$item['id']]);

    $data = api_audio_formato($item);
    $data['movimientos'] = array_map(static fn ($m) => [
        'tipo' => $m['tipo'],
        'tipo_label' => movimiento_tipo_label((string) $m['tipo']),
        'detalle' => $m['detalle'],
        'motivo' => $m['motivo'],
        'motivo_label' => $m['motivo'] !== null ? motivo_devolucion_label((string) $m['motivo']) : null,
        'fecha' => $m['fecha'],
        'creado' => api_fecha($m['created_at']),
    ], $mov->fetchAll());

    api_send(200, ['data' => $data]);
}

// GET /api/v1/categorias (de audio)
if ($recurso === 'categorias' && $ref === null) {
    $filas = $pdo->query(
        "SELECT c.id, c.nombre, c.codigo_prefijo, COUNT(a.id) AS total
         FROM categorias c LEFT JOIN audio a ON a.categoria_id = c.id
         WHERE c.tipo = 'audio' GROUP BY c.id, c.nombre, c.codigo_prefijo ORDER BY c.nombre"
    )->fetchAll();
    api_send(200, ['data' => array_map(static fn ($c) => [
        'id' => (int) $c['id'],
        'nombre' => $c['nombre'],
        'prefijo' => $c['codigo_prefijo'],
        'total_audio' => (int) $c['total'],
    ], $filas)]);
}

// GET /api/v1/ubicaciones
if ($recurso === 'ubicaciones' && $ref === null) {
    $filas = $pdo->query(
        'SELECT u.id, u.nombre, COUNT(a.id) AS total
         FROM ubicaciones u LEFT JOIN audio a ON a.ubicacion_id = u.id
         GROUP BY u.id, u.nombre ORDER BY u.nombre'
    )->fetchAll();
    api_send(200, ['data' => array_map(static fn ($u) => [
        'id' => (int) $u['id'],
        'nombre' => $u['nombre'],
        'total_audio' => (int) $u['total'],
    ], $filas)]);
}

api_error(404, 'Ruta no encontrada.');
