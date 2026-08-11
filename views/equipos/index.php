<?php
/** @var array $equipos */
/** @var array $categorias */
/** @var array $ubicaciones */
/** @var array $filters */
$exportQuery = http_build_query(array_filter([
    'q' => $filters['q'] ?? '',
    'categoria_id' => $filters['categoria_id'] ?? '',
    'estado' => $filters['estado'] ?? '',
    'ubicacion_id' => $filters['ubicacion_id'] ?? '',
    'etiqueta' => $filters['etiqueta'] ?? '',
], static fn ($v) => $v !== null && $v !== ''));
$exportBase = '/export/equipos' . ($exportQuery !== '' ? '?' . $exportQuery : '');
$canToggleEtiqueta = can_any(['etiquetas.imprimir', 'equipos.editar']);
?>
<div class="page-header">
    <div>
        <h1 class="h3 mb-1">Equipos</h1>
        <p class="text-muted mb-0">Inventario de notebooks, proyectores, impresoras y más.</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <?php if (can('exportar.pdf')): ?>
            <div class="form-check form-check-inline align-self-center me-1">
                <input class="form-check-input" type="checkbox" id="exportIncluirNotas" value="1">
                <label class="form-check-label small" for="exportIncluirNotas">Incluir notas en PDF</label>
            </div>
            <a class="btn btn-outline-dark export-pdf-link" href="<?= e($exportBase) ?>">Exportar todos</a>
            <button
                type="button"
                class="btn btn-dark"
                id="btnExportSelected"
                data-export-url="/export/equipos"
                disabled
            >Exportar seleccionados</button>
            <button
                type="button"
                class="btn btn-outline-primary"
                id="btnActaEntrega"
                data-acta-tipo="equipo"
                disabled
            >Acta de entrega</button>
        <?php endif; ?>
        <?php if (can('etiquetas.imprimir')): ?>
            <a class="btn btn-outline-secondary" href="/etiquetas">Imprimir etiquetas</a>
        <?php endif; ?>
        <?php if (can('equipos.crear')): ?>
            <a class="btn btn-primary" href="/equipos/crear">Nuevo equipo</a>
        <?php endif; ?>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body">
        <form method="get" class="row g-3 align-items-end">
            <div class="col-md-2">
                <label class="form-label" for="q">Buscar</label>
                <input class="form-control" type="text" id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="Código, marca, serie...">
            </div>
            <div class="col-md-2">
                <label class="form-label" for="categoria_id">Categoría</label>
                <select class="form-select" id="categoria_id" name="categoria_id">
                    <option value="">Todas</option>
                    <?php foreach ($categorias as $cat): ?>
                        <option value="<?= (int) $cat['id'] ?>" <?= (int) $filters['categoria_id'] === (int) $cat['id'] ? 'selected' : '' ?>>
                            <?= e($cat['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="estado">Estado</label>
                <select class="form-select" id="estado" name="estado">
                    <option value="">Todos</option>
                    <?php foreach (['disponible', 'asignado', 'reparacion', 'baja'] as $estado): ?>
                        <option value="<?= $estado ?>" <?= $filters['estado'] === $estado ? 'selected' : '' ?>>
                            <?= e(estado_label($estado)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="ubicacion_id">Ubicación</label>
                <select class="form-select" id="ubicacion_id" name="ubicacion_id">
                    <option value="">Todas</option>
                    <?php foreach ($ubicaciones as $ubi): ?>
                        <option value="<?= (int) $ubi['id'] ?>" <?= (int) $filters['ubicacion_id'] === (int) $ubi['id'] ? 'selected' : '' ?>>
                            <?= e($ubi['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="etiqueta">Etiqueta</label>
                <select class="form-select" id="etiqueta" name="etiqueta">
                    <option value="" <?= ($filters['etiqueta'] ?? '') === '' ? 'selected' : '' ?>>Todas</option>
                    <option value="1" <?= ($filters['etiqueta'] ?? '') === '1' ? 'selected' : '' ?>>Impresa</option>
                    <option value="0" <?= ($filters['etiqueta'] ?? '') === '0' ? 'selected' : '' ?>>Pendiente</option>
                </select>
            </div>
            <div class="col-md-2">
                <div class="d-flex gap-2">
                    <button class="btn btn-primary" type="submit">Filtrar</button>
                    <a class="btn btn-outline-secondary" href="/equipos">Limpiar</a>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <?php if (can('exportar.pdf') && $equipos): ?>
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="form-check mb-0">
                <input class="form-check-input" type="checkbox" id="selectAllExport">
                <label class="form-check-label" for="selectAllExport">Seleccionar todos</label>
            </div>
            <span class="text-muted small" id="exportSelectedCount">0 seleccionados</span>
        </div>
    <?php endif; ?>
    <div class="card-body">
        <?php if (!$equipos): ?>
            <p class="text-muted mb-0">No hay equipos con esos filtros.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <?php if (can('exportar.pdf')): ?>
                                <th style="width:48px"></th>
                            <?php endif; ?>
                            <th>Código</th>
                            <th>Categoría</th>
                            <th>Equipo</th>
                            <th>Serie</th>
                            <th>Estado</th>
                            <th>Asignado a</th>
                            <th>Ubicación</th>
                            <th class="text-center">Etiqueta</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($equipos as $item): ?>
                            <?php $impresa = !empty($item['etiqueta_impresa']); ?>
                            <tr>
                                <?php if (can('exportar.pdf')): ?>
                                    <td>
                                        <input class="form-check-input export-check" type="checkbox" value="<?= (int) $item['id'] ?>">
                                    </td>
                                <?php endif; ?>
                                <td><a href="/equipos/ver?id=<?= (int) $item['id'] ?>"><?= e($item['codigo']) ?></a></td>
                                <td><?= e($item['categoria']) ?></td>
                                <td><?= e(trim(($item['marca'] ?? '') . ' ' . ($item['modelo'] ?? '')) ?: '—') ?></td>
                                <td><?= e($item['numero_serie'] ?? '—') ?></td>
                                <td><span class="badge <?= estado_badge_class($item['estado']) ?>"><?= e(estado_label($item['estado'])) ?></span></td>
                                <td><?= e($item['asignado_a'] ?? '—') ?></td>
                                <td><?= e($item['ubicacion'] ?? '—') ?></td>
                                <td class="text-center">
                                    <div class="form-check form-switch d-inline-flex justify-content-center mb-0" title="<?= $impresa ? 'Etiqueta impresa' : 'Etiqueta pendiente' ?>">
                                        <input
                                            class="form-check-input etiqueta-switch"
                                            type="checkbox"
                                            role="switch"
                                            data-tipo="equipo"
                                            data-id="<?= (int) $item['id'] ?>"
                                            <?= $impresa ? 'checked' : '' ?>
                                            <?= $canToggleEtiqueta ? '' : 'disabled' ?>
                                            aria-label="Etiqueta impresa <?= e($item['codigo']) ?>"
                                        >
                                    </div>
                                </td>
                                <td class="text-end">
                                    <div class="dropdown">
                                        <button
                                            class="btn btn-sm btn-light border table-actions-btn"
                                            type="button"
                                            data-bs-toggle="dropdown"
                                            aria-expanded="false"
                                        >
                                            Acciones
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                            <li>
                                                <a class="dropdown-item" href="/equipos/ver?id=<?= (int) $item['id'] ?>">Ver detalle</a>
                                            </li>
                                            <?php if (can('equipos.editar')): ?>
                                                <li>
                                                    <a class="dropdown-item" href="/equipos/editar?id=<?= (int) $item['id'] ?>">Editar</a>
                                                </li>
                                            <?php endif; ?>
                                            <?php if (can('equipos.devolver') && $item['estado'] === 'asignado'): ?>
                                                <li><hr class="dropdown-divider"></li>
                                                <li>
                                                    <a class="dropdown-item" href="/equipos/devolver?id=<?= (int) $item['id'] ?>">Devolver</a>
                                                </li>
                                            <?php endif; ?>
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
