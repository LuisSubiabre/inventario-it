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

function format_date(?string $date): string
{
    if (!$date) {
        return '—';
    }

    $ts = strtotime($date);
    return $ts ? date('d/m/Y', $ts) : $date;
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
