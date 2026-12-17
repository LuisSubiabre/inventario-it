<?php
/** @var string $title */
/** @var string $appName */
/** @var string $content */
/** @var array|null $currentUser */
$flash = flash_get();
// Etiquetas: primero las de equipos; si solo ve audio, directo a las de audio
$etiquetasHref = can_view('equipos') ? '/etiquetas' : '/etiquetas/audio';
$canEtiquetas = can('etiquetas.imprimir') && (can_view('equipos') || can_view('audio'));
?>
<!DOCTYPE html>
<html lang="es" <?= tema_atributos_html() ?>>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($title) ?> · <?= e($appName) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/public/css/app.css?v=10">
</head>
<body class="app-body">
    <?php
    $navSections = [
        'Inventario' => [
            ['/', 'Inicio', 'bi-grid-1x2', true],
            ['/equipos', 'Equipos', 'bi-laptop', can_view('equipos')],
            ['/audio', 'Audio', 'bi-speaker', can_view('audio')],
            ['/insumos', 'Insumos', 'bi-box-seam', can_view('insumos')],
            ['/gimnasio', 'Gimnasio', 'bi-dribbble', can_view('gimnasio')],
        ],
        'Gestión' => [
            [$etiquetasHref, 'Etiquetas', 'bi-qr-code', $canEtiquetas],
            ['/categorias', 'Categorías', 'bi-tags', true],
            ['/ubicaciones', 'Ubicaciones', 'bi-geo-alt', true],
        ],
        'Administración' => [
            ['/usuarios', 'Usuarios', 'bi-people', is_admin()],
            ['/tokens-api', 'API', 'bi-plug', is_admin()],
            ['/backup/descargar', 'Respaldo SQL', 'bi-database-down', is_admin()],
        ],
    ];
    $initials = '';
    if ($currentUser) {
        foreach (array_slice(preg_split('/\s+/', trim($currentUser['nombre'])) ?: [], 0, 2) as $part) {
            $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        }
    }
    ?>
    <aside class="app-sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="appSidebar" aria-labelledby="appSidebarLabel">
        <div class="app-sidebar-brand">
            <a href="/" class="app-brand-link" id="appSidebarLabel">
                <span class="app-brand-mark"><i class="bi bi-box-seam-fill" aria-hidden="true"></i></span>
                <span class="app-brand-text">
                    <span class="app-brand-name"><?= e($appName) ?></span>
                    <span class="app-brand-org"><?= e($orgName) ?></span>
                </span>
            </a>
            <button type="button" class="btn-close btn-close-white d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#appSidebar" aria-label="Cerrar menú"></button>
        </div>
        <nav class="app-nav" aria-label="Navegación principal">
            <?php foreach ($navSections as $section => $links): ?>
                <?php $visible = array_filter($links, static fn ($l) => $l[3]); ?>
                <?php if (!$visible) { continue; } ?>
                <div class="app-nav-section"><?= e($section) ?></div>
                <ul class="app-nav-list">
                    <?php foreach ($visible as [$href, $label, $icon]): ?>
                        <?php $active = $href === '/backup/descargar' ? '' : nav_active($href); ?>
                        <li>
                            <a class="app-nav-link <?= $active ?>" href="<?= e($href) ?>" <?= $active ? 'aria-current="page"' : '' ?>>
                                <i class="bi <?= e($icon) ?>" aria-hidden="true"></i>
                                <span><?= e($label) ?></span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endforeach; ?>
        </nav>
        <?php $temaActual = tema_actual(); ?>
        <?= tema_ilustracion($temaActual, 'class="app-sidebar-art' . ($temaActual === 'magallanes' ? '' : ' is-planeta') . '"') ?>
        <div class="app-sidebar-footer">
            Desarrollado por
            <a href="https://github.com/LuisSubiabre" target="_blank" rel="noopener noreferrer">Luis Subiabre</a>
        </div>
    </aside>

    <div class="app-main">
        <header class="app-topbar">
            <button class="btn app-topbar-toggle d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#appSidebar" aria-controls="appSidebar" aria-label="Abrir menú">
                <i class="bi bi-list" aria-hidden="true"></i>
            </button>
            <a class="app-topbar-brand d-lg-none" href="/"><?= e($appName) ?></a>
            <?php if ($currentUser): ?>
                <div class="dropdown ms-auto">
                    <button class="app-user-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="app-avatar" aria-hidden="true"><?= e($initials ?: '?') ?></span>
                        <span class="app-user-meta d-none d-sm-flex">
                            <span class="app-user-name"><?= e($currentUser['nombre']) ?></span>
                            <span class="app-user-role"><?= e(role_label($currentUser['rol'])) ?></span>
                        </span>
                        <i class="bi bi-chevron-down small text-body-secondary" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li class="px-3 py-2 d-sm-none">
                            <div class="fw-semibold"><?= e($currentUser['nombre']) ?></div>
                            <div class="small text-body-secondary"><?= e(role_label($currentUser['rol'])) ?></div>
                        </li>
                        <li class="d-sm-none"><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item" href="/configuracion/"><i class="bi bi-palette" aria-hidden="true"></i>Configuración</a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item" href="/logout"><i class="bi bi-box-arrow-right" aria-hidden="true"></i>Cerrar sesión</a>
                        </li>
                    </ul>
                </div>
            <?php endif; ?>
        </header>

        <main class="app-content">
            <?php if ($flash): ?>
                <?php $flashClass = flash_bootstrap_class($flash['type']); ?>
                <div class="alert alert-<?= $flashClass ?> alert-dismissible fade show app-alert" role="alert">
                    <i class="bi <?= match ($flashClass) {
                        'success' => 'bi-check-circle-fill',
                        'danger' => 'bi-exclamation-octagon-fill',
                        'warning' => 'bi-exclamation-triangle-fill',
                        default => 'bi-info-circle-fill',
                    } ?>" aria-hidden="true"></i>
                    <span><?= e($flash['message']) ?></span>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                </div>
            <?php endif; ?>

            <?= $content ?>
        </main>
    </div>

    <div class="modal fade" id="confirmDeleteModal" tabindex="-1" aria-labelledby="confirmDeleteTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header border-0 pb-0">
                    <h2 class="modal-title fs-5" id="confirmDeleteTitle">Confirmar eliminación</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-0" id="confirmDeleteMessage">¿Seguro que deseas eliminar este registro?</p>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-danger" id="confirmDeleteBtn">Eliminar</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="actaEntregaModal" tabindex="-1" aria-labelledby="actaEntregaTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form id="formActaEntrega">
                    <div class="modal-header border-0 pb-0">
                        <h2 class="modal-title fs-5" id="actaEntregaTitle">Acta de entrega</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        <p class="text-muted small mb-3">
                            Se generará un PDF con <strong id="actaEntregaCount">0</strong> ítem(s) seleccionado(s)
                            para firma del funcionario receptor. Estos datos no se guardan en el sistema.
                        </p>
                        <div class="mb-3">
                            <label class="form-label" for="actaReceptorNombre">Nombre de quien firma *</label>
                            <input class="form-control" type="text" id="actaReceptorNombre" name="nombre" required autocomplete="name" placeholder="Nombre completo">
                        </div>
                        <div class="mb-0">
                            <label class="form-label" for="actaReceptorRut">RUT *</label>
                            <input class="form-control" type="text" id="actaReceptorRut" name="rut" required placeholder="12.345.678-9">
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Generar PDF</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/public/js/app.js?v=9"></script>
    <script src="/public/js/labels.js?v=3"></script>
</body>
</html>
