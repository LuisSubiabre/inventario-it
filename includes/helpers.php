<?php

declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function app_config(): array
{
    static $config = null;
    if (!is_array($config)) {
        $loaded = require __DIR__ . '/config.php';
        $config = is_array($loaded) ? $loaded : [];
    }

    return $config;
}

function render(string $view, array $data = []): void
{
    $config = app_config();
    $title = $data['title'] ?? ($config['app_name'] ?? 'Inventario');
    $appName = $data['appName'] ?? ($config['app_name'] ?? 'Inventario IT');
    $orgName = $data['orgName'] ?? ($config['org_name'] ?? 'Liceo Experimental Umag');
    $layout = $data['layout'] ?? 'base';
    $currentUser = current_user();

    extract($data, EXTR_SKIP);

    ob_start();
    require __DIR__ . '/../views/' . $view . '.php';
    $content = ob_get_clean();

    require __DIR__ . '/../views/layouts/' . $layout . '.php';
}

function current_path(): string
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    return rtrim($path, '/') ?: '/';
}

function nav_active(string $prefix): string
{
    $path = current_path();
    if ($prefix === '/') {
        return $path === '/' ? 'active' : '';
    }

    return str_starts_with($path, $prefix) ? 'active' : '';
}

/** @param list<string> $prefixes */
function nav_active_any(array $prefixes): string
{
    foreach ($prefixes as $prefix) {
        if (nav_active($prefix) === 'active') {
            return 'active';
        }
    }

    return '';
}

function estado_badge_class(string $estado): string
{
    return match ($estado) {
        'disponible' => 'text-bg-success',
        'asignado' => 'text-bg-primary',
        'reparacion' => 'text-bg-warning',
        'baja' => 'text-bg-danger',
        default => 'text-bg-secondary',
    };
}

function flash_bootstrap_class(string $type): string
{
    return match ($type) {
        'success' => 'success',
        'error' => 'danger',
        'info' => 'info',
        'warning' => 'warning',
        default => 'info',
    };
}

function estado_label(string $estado): string
{
    return match ($estado) {
        'disponible' => 'Disponible',
        'asignado' => 'Asignado',
        'reparacion' => 'En reparación',
        'baja' => 'Baja',
        default => $estado,
    };
}

function movimiento_tipo_label(string $tipo): string
{
    return match ($tipo) {
        'alta' => 'Alta',
        'asignacion' => 'Asignación',
        'devolucion' => 'Devolución',
        'reparacion' => 'Reparación',
        'baja' => 'Baja',
        'cambio' => 'Cambio',
        'entrada' => 'Entrada',
        'salida' => 'Salida',
        'ajuste' => 'Ajuste',
        default => ucfirst($tipo),
    };
}

/** Ícono y color (Bootstrap Icons) para un tipo de movimiento. */
function movimiento_tipo_icon(string $tipo): array
{
    return match ($tipo) {
        'alta', 'entrada' => ['bi-plus-circle', 'is-green'],
        'asignacion' => ['bi-person-check', 'is-blue'],
        'devolucion' => ['bi-arrow-return-left', 'is-violet'],
        'reparacion' => ['bi-tools', 'is-amber'],
        'baja', 'salida' => ['bi-dash-circle', 'is-amber'],
        default => ['bi-pencil', 'is-blue'],
    };
}

function motivo_devolucion_label(string $motivo): string
{
    return match ($motivo) {
        'cambio' => 'Cambio de equipo',
        'mal_estado' => 'Mal estado',
        default => $motivo,
    };
}

function app_timezone(): DateTimeZone
{
    return new DateTimeZone('America/Punta_Arenas');
}

function now_app(string $format = 'Y-m-d H:i:s'): string
{
    return (new DateTimeImmutable('now', app_timezone()))->format($format);
}

function format_date(?string $date): string
{
    if (!$date) {
        return '—';
    }

    try {
        $dt = new DateTimeImmutable($date, app_timezone());
        return $dt->format('d/m/Y');
    } catch (Exception $e) {
        $ts = strtotime($date);
        return $ts ? date('d/m/Y', $ts) : $date;
    }
}

function format_datetime(?string $datetime): string
{
    if (!$datetime) {
        return '—';
    }

    try {
        $dt = new DateTimeImmutable($datetime, app_timezone());
        return $dt->format('d/m/Y H:i');
    } catch (Exception $e) {
        $ts = strtotime($datetime);
        return $ts ? date('d/m/Y H:i', $ts) : $datetime;
    }
}

/** Valor para input datetime-local a partir de datetime MySQL o vacío (ahora). */
function datetime_local_value(?string $datetime = null): string
{
    if ($datetime === null || $datetime === '') {
        return now_app('Y-m-d\TH:i');
    }

    try {
        $dt = new DateTimeImmutable($datetime, app_timezone());
        return $dt->format('Y-m-d\TH:i');
    } catch (Exception $e) {
        return now_app('Y-m-d\TH:i');
    }
}

/** Normaliza input datetime-local a Y-m-d H:i:s (zona Punta Arenas). */
function normalize_datetime_local(string $value): ?string
{
    $value = trim($value);
    if ($value === '') {
        return null;
    }

    $value = str_replace('T', ' ', $value);
    // Permite "2026-08-10 18:30" o "2026-08-10 18:30:00"
    if (preg_match('/^\d{4}-\d{2}-\d{2} \d{1,2}:\d{2}$/', $value)) {
        $value .= ':00';
    }
    if (preg_match('/^(\d{4}-\d{2}-\d{2}) (\d{1,2}):(\d{2}):(\d{2})$/', $value, $m)) {
        $value = sprintf('%s %02d:%02d:%02d', $m[1], (int) $m[2], (int) $m[3], (int) $m[4]);
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $value)) {
        return null;
    }

    try {
        $dt = new DateTimeImmutable($value, app_timezone());
        return $dt->format('Y-m-d H:i:s');
    } catch (Exception $e) {
        return null;
    }
}

function normalizar_prefijo(string $valor): string
{
    $map = [
        'á' => 'a', 'à' => 'a', 'ä' => 'a', 'â' => 'a',
        'é' => 'e', 'è' => 'e', 'ë' => 'e', 'ê' => 'e',
        'í' => 'i', 'ì' => 'i', 'ï' => 'i', 'î' => 'i',
        'ó' => 'o', 'ò' => 'o', 'ö' => 'o', 'ô' => 'o',
        'ú' => 'u', 'ù' => 'u', 'ü' => 'u', 'û' => 'u',
        'ñ' => 'n', 'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ñ' => 'N',
    ];
    $valor = strtr($valor, $map);
    $valor = preg_replace('/[^A-Za-z0-9]/', '', $valor) ?? '';
    $valor = strtoupper($valor);

    return substr($valor, 0, 5);
}

function prefijo_desde_nombre(string $nombre): string
{
    $prefijo = normalizar_prefijo($nombre);
    if ($prefijo === '') {
        return 'EQ';
    }

    return substr($prefijo, 0, max(2, min(3, strlen($prefijo))));
}

function categoria_prefijo(?string $prefijo, string $nombre): string
{
    $prefijo = normalizar_prefijo((string) $prefijo);
    if ($prefijo !== '') {
        return $prefijo;
    }

    return prefijo_desde_nombre($nombre);
}

/**
 * Genera el siguiente código de inventario con formato PREFIJO-001.
 * Debe llamarse dentro de una transacción.
 */
function siguiente_codigo_en_tabla(PDO $pdo, int $categoriaId, string $tabla): string
{
    if (!in_array($tabla, ['equipos', 'audio'], true)) {
        throw new InvalidArgumentException('Tabla de códigos no válida.');
    }

    $stmt = $pdo->prepare('SELECT nombre, codigo_prefijo FROM categorias WHERE id = ? FOR UPDATE');
    $stmt->execute([$categoriaId]);
    $categoria = $stmt->fetch();

    if (!$categoria) {
        throw new RuntimeException('Categoría no encontrada.');
    }

    $prefijo = categoria_prefijo($categoria['codigo_prefijo'] ?? null, (string) $categoria['nombre']);
    $like = $prefijo . '-%';

    $maxStmt = $pdo->prepare(
        "SELECT codigo FROM {$tabla}
         WHERE codigo LIKE ?
         ORDER BY CAST(SUBSTRING_INDEX(codigo, '-', -1) AS UNSIGNED) DESC
         LIMIT 1
         FOR UPDATE"
    );
    $maxStmt->execute([$like]);
    $ultimo = $maxStmt->fetchColumn();

    $siguiente = 1;
    if (is_string($ultimo) && preg_match('/-(\d+)$/', $ultimo, $m)) {
        $siguiente = ((int) $m[1]) + 1;
    }

    return sprintf('%s-%03d', $prefijo, $siguiente);
}

function siguiente_codigo_equipo(PDO $pdo, int $categoriaId): string
{
    return siguiente_codigo_en_tabla($pdo, $categoriaId, 'equipos');
}

function siguiente_codigo_audio(PDO $pdo, int $categoriaId): string
{
    return siguiente_codigo_en_tabla($pdo, $categoriaId, 'audio');
}

function categoria_tipo_label(string $tipo): string
{
    return match ($tipo) {
        'equipo' => 'Equipo IT',
        'insumo' => 'Insumo',
        'audio' => 'Audio',
        default => $tipo,
    };
}

/** Vista previa del próximo código (sin bloquear filas). */
function preview_proximo_codigo(PDO $pdo, string $tabla, string $prefijo): string
{
    if (!in_array($tabla, ['equipos', 'audio'], true)) {
        throw new InvalidArgumentException('Tabla de códigos no válida.');
    }

    $like = $prefijo . '-%';
    $maxStmt = $pdo->prepare(
        "SELECT codigo FROM {$tabla}
         WHERE codigo LIKE ?
         ORDER BY CAST(SUBSTRING_INDEX(codigo, '-', -1) AS UNSIGNED) DESC
         LIMIT 1"
    );
    $maxStmt->execute([$like]);
    $ultimo = $maxStmt->fetchColumn();
    $siguiente = 1;
    if (is_string($ultimo) && preg_match('/-(\d+)$/', $ultimo, $m)) {
        $siguiente = ((int) $m[1]) + 1;
    }

    return sprintf('%s-%03d', $prefijo, $siguiente);
}

function app_base_url(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }

    $config = require __DIR__ . '/config.php';
    $configured = rtrim((string) ($config['base_url'] ?? ''), '/');
    if ($configured !== '') {
        $base = $configured;
        return $base;
    }

    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $scheme = $https ? 'https' : 'http';
    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
    $base = $scheme . '://' . $host;

    return $base;
}

/**
 * URL pública del ítem para códigos QR (datos siempre actualizados al escanear).
 */
function qr_url_inventario(string $codigo): string
{
    $codigo = trim($codigo);
    return app_base_url() . '/i/' . rawurlencode($codigo);
}

/** @deprecated Usa qr_url_inventario() */
function qr_payload_inventario(string $codigo, ?string $ubicacion = null): string
{
    unset($ubicacion);
    return qr_url_inventario($codigo);
}

/**
 * Genera un QR en SVG listo para incrustar en HTML (sin JS).
 */
function qr_svg(string $texto, int $size = 96): string
{
    require_once __DIR__ . '/../vendor/autoload.php';

    $renderer = new BaconQrCode\Renderer\ImageRenderer(
        new BaconQrCode\Renderer\RendererStyle\RendererStyle($size, 0),
        new BaconQrCode\Renderer\Image\SvgImageBackEnd()
    );
    $writer = new BaconQrCode\Writer($renderer);
    $svg = $writer->writeString($texto);

    // Quitar declaración XML si viene al inicio (rompe el HTML embebido).
    if (str_starts_with($svg, '<' . '?xml')) {
        $end = strpos($svg, '>' . "\n");
        if ($end === false) {
            $end = strpos($svg, '>');
        }
        if ($end !== false) {
            $svg = ltrim(substr($svg, $end + 1));
        }
    }

    return $svg;
}

/**
 * ¿Incluir columna/campo Notas en exportaciones PDF? (?notas=1)
 */
function export_include_notas(): bool
{
    $raw = strtolower(trim((string) ($_GET['notas'] ?? '')));
    return in_array($raw, ['1', 'true', 'yes', 'si', 'sí'], true);
}

/**
 * Parsea ids desde ?ids=1,2,3 o ?ids[]=1&ids[]=2.
 *
 * @return list<int>
 */
function parse_request_ids(): array
{
    $ids = [];

    if (isset($_GET['ids']) && is_array($_GET['ids'])) {
        foreach ($_GET['ids'] as $raw) {
            $id = (int) $raw;
            if ($id > 0) {
                $ids[] = $id;
            }
        }
    } elseif (isset($_GET['ids']) && is_string($_GET['ids']) && $_GET['ids'] !== '') {
        foreach (explode(',', $_GET['ids']) as $raw) {
            $id = (int) trim($raw);
            if ($id > 0) {
                $ids[] = $id;
            }
        }
    }

    return array_values(array_unique($ids));
}

/**
 * Asegura columnas/tablas del módulo gimnasio (hora + borrado lógico + auditoría).
 */
function ensure_gimnasio_prestamo_datetime(PDO $pdo): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    try {
        $col = $pdo->query("SHOW COLUMNS FROM gimnasio_prestamos LIKE 'fecha_prestamo'")->fetch();
        if ($col) {
            $type = strtolower((string) ($col['Type'] ?? ''));
            if (!str_contains($type, 'datetime') && !str_contains($type, 'timestamp')) {
                $pdo->exec('ALTER TABLE gimnasio_prestamos MODIFY fecha_prestamo DATETIME NOT NULL');
            }
        }

        $elim = $pdo->query("SHOW COLUMNS FROM gimnasio_prestamos LIKE 'eliminado_at'")->fetch();
        if (!$elim) {
            $pdo->exec(
                'ALTER TABLE gimnasio_prestamos
                 ADD COLUMN eliminado_at DATETIME NULL DEFAULT NULL AFTER notas,
                 ADD COLUMN eliminado_por VARCHAR(150) NULL DEFAULT NULL AFTER eliminado_at'
            );
        }

        $tables = $pdo->query("SHOW TABLES LIKE 'gimnasio_auditoria'")->fetch();
        if (!$tables) {
            $pdo->exec(
                'CREATE TABLE gimnasio_auditoria (
                  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                  prestamo_id INT UNSIGNED NULL,
                  accion VARCHAR(40) NOT NULL,
                  detalle TEXT NULL,
                  usuario_id INT UNSIGNED NULL,
                  usuario_nombre VARCHAR(150) NULL,
                  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                  KEY idx_gimnasio_auditoria_prestamo (prestamo_id),
                  KEY idx_gimnasio_auditoria_accion (accion),
                  KEY idx_gimnasio_auditoria_fecha (created_at)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
            );
        }
    } catch (Throwable $e) {
        // Sin permiso ALTER/CREATE el módulo sigue, con funcionalidad reducida.
    }
}

function gimnasio_registrar_auditoria(
    PDO $pdo,
    string $accion,
    ?int $prestamoId,
    string $detalle
): void {
    $user = current_user();
    $stmt = $pdo->prepare(
        'INSERT INTO gimnasio_auditoria (prestamo_id, accion, detalle, usuario_id, usuario_nombre)
         VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $prestamoId,
        $accion,
        $detalle !== '' ? $detalle : null,
        $user['id'] ?? null,
        $user['nombre'] ?? null,
    ]);
}

function gimnasio_estado_label(string $estado): string
{
    return match ($estado) {
        'activo' => 'Prestado',
        'parcial' => 'Devolución parcial',
        'devuelto' => 'Devuelto',
        default => $estado,
    };
}

function gimnasio_estado_badge(string $estado): string
{
    return match ($estado) {
        'activo' => 'text-bg-warning',
        'parcial' => 'text-bg-info',
        'devuelto' => 'text-bg-success',
        default => 'text-bg-secondary',
    };
}

/** Correo normalizado (minúsculas, sin espacios). Cadena vacía si no se indicó. */
function normalize_email(string $email): string
{
    return mb_strtolower(trim($email));
}

/** Errores de validación del correo de un usuario (opcional). */
function validate_user_email(string $email): array
{
    if ($email === '') {
        return [];
    }
    if (mb_strlen($email) > 150 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        return ['El correo electrónico no es válido.'];
    }

    return [];
}

/** Mensaje para un error de clave duplicada (1062) al guardar un usuario. */
function user_duplicate_message(PDOException $e): string
{
    return str_contains((string) ($e->errorInfo[2] ?? ''), 'uq_usuarios_email')
        ? 'Ya existe un usuario con ese correo electrónico.'
        : 'Ya existe un usuario con ese nombre de acceso.';
}

function post_string(string $key, string $default = ''): string
{
    return trim((string) ($_POST[$key] ?? $default));
}

function post_int(string $key, ?int $default = null): ?int
{
    if (!isset($_POST[$key]) || $_POST[$key] === '') {
        return $default;
    }

    return (int) $_POST[$key];
}
