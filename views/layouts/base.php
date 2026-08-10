<?php
/** @var string $title */
/** @var string $appName */
/** @var string $content */
/** @var array|null $currentUser */
$flash = flash_get();
$canGimnasio = can_any(['gimnasio.materiales', 'gimnasio.prestar', 'gimnasio.editar', 'gimnasio.devolver', 'gimnasio.eliminar']);
$catalogosActive = nav_active_any(['/categorias', '/ubicaciones']);
$adminActive = nav_active_any(['/usuarios']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> · <?= e($appName) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/public/css/app.css?v=9">
</head>
<body class="bg-light d-flex flex-column min-vh-100">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top app-navbar">
        <div class="container">
            <a class="navbar-brand fw-semibold" href="/"><?= e($appName) ?></a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Menú">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0 align-items-lg-center">
                    <li class="nav-item">
                        <a class="nav-link <?= nav_active('/') ?>" href="/">Inicio</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= nav_active('/equipos') ?>" href="/equipos">Equipos</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= nav_active('/audio') ?>" href="/audio">Audio</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= nav_active('/insumos') ?>" href="/insumos">Insumos</a>
                    </li>
                    <?php if ($canGimnasio): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= nav_active('/gimnasio') ?>" href="/gimnasio">Gimnasio</a>
                        </li>
                    <?php endif; ?>

                    <li class="nav-item dropdown">
                        <a
                            class="nav-link dropdown-toggle <?= $catalogosActive ?>"
                            href="#"
                            id="navCatalogos"
                            role="button"
                            data-bs-toggle="dropdown"
                            aria-expanded="false"
                        >Catálogos</a>
                        <ul class="dropdown-menu shadow-sm" aria-labelledby="navCatalogos">
                            <li>
                                <a class="dropdown-item <?= nav_active('/categorias') ?>" href="/categorias">Categorías</a>
                            </li>
                            <li>
                                <a class="dropdown-item <?= nav_active('/ubicaciones') ?>" href="/ubicaciones">Ubicaciones</a>
                            </li>
                        </ul>
                    </li>

                    <?php if (can('etiquetas.imprimir')): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= nav_active('/etiquetas') ?>" href="/etiquetas">Etiquetas</a>
                        </li>
                    <?php endif; ?>

                    <?php if (is_admin()): ?>
                        <li class="nav-item dropdown">
                            <a
                                class="nav-link dropdown-toggle <?= $adminActive ?>"
                                href="#"
                                id="navAdmin"
                                role="button"
                                data-bs-toggle="dropdown"
                                aria-expanded="false"
                            >Administración</a>
                            <ul class="dropdown-menu shadow-sm" aria-labelledby="navAdmin">
                                <li>
                                    <a class="dropdown-item <?= nav_active('/usuarios') ?>" href="/usuarios">Usuarios</a>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <a class="dropdown-item" href="/backup/descargar">Respaldo SQL</a>
                                </li>
                            </ul>
                        </li>
                    <?php endif; ?>
                </ul>

                <?php if ($currentUser): ?>
                    <ul class="navbar-nav ms-lg-2">
                        <li class="nav-item dropdown">
                            <a
                                class="nav-link dropdown-toggle d-flex align-items-center gap-2"
                                href="#"
                                id="navUser"
                                role="button"
                                data-bs-toggle="dropdown"
                                aria-expanded="false"
                            >
                                <span class="navbar-user-name"><?= e($currentUser['nombre']) ?></span>
                                <span class="badge text-bg-secondary"><?= e(role_label($currentUser['rol'])) ?></span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end shadow-sm" aria-labelledby="navUser">
                                <li>
                                    <h6 class="dropdown-header mb-0">Sesión activa</h6>
                                </li>
                                <li>
                                    <span class="dropdown-item-text small text-muted">
                                        <?= e($currentUser['usuario'] ?? $currentUser['nombre']) ?>
                                    </span>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <a class="dropdown-item" href="/logout">Cerrar sesión</a>
                                </li>
                            </ul>
                        </li>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <main class="container py-4 flex-grow-1">
        <?php if ($flash): ?>
            <div class="alert alert-<?= flash_bootstrap_class($flash['type']) ?>" role="alert">
                <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>

        <?= $content ?>
    </main>

    <footer class="border-top py-3 mt-auto">
        <div class="container text-center text-muted small">
            Inventario IT, audio y gimnasio · Desarrollado por:
            <a href="https://github.com/LuisSubiabre" target="_blank" rel="noopener noreferrer" class="link-secondary">Luis Subiabre</a>
        </div>
    </footer>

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
    <script src="/public/js/app.js?v=6"></script>
    <script src="/public/js/labels.js?v=2"></script>
</body>
</html>
