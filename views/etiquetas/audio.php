<?php
/** @var array $items */
/** @var array $categorias */
/** @var array $filters */
$canToggleEtiqueta = can_any(['etiquetas.imprimir', 'audio.editar']);
?>
<div class="page-header">
    <div>
        <h1 class="h3 mb-1">Etiquetas de audio</h1>
        <p class="text-muted mb-0">Etiquetas sin QR. Elige tamaño normal o mini para cables.</p>
    </div>
    <a class="btn btn-outline-secondary" href="/audio">Volver a audio</a>
</div>

<ul class="nav nav-pills mb-3 gap-2">
    <li class="nav-item">
        <a class="nav-link" href="/etiquetas">Equipos IT (con QR)</a>
    </li>
    <li class="nav-item">
        <a class="nav-link active" href="/etiquetas/audio">Audio (pequeñas)</a>
    </li>
</ul>

<div class="card mb-3">
    <div class="card-body">
        <form method="get" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label" for="q">Buscar</label>
                <input class="form-control" type="text" id="q" name="q" value="<?= e($filters['q']) ?>"
                    placeholder="Código, marca, modelo...">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="categoria_id">Categoría</label>
                <select class="form-select" id="categoria_id" name="categoria_id">
                    <option value="">Todas</option>
                    <?php foreach ($categorias as $cat): ?>
                        <option value="<?= (int) $cat['id'] ?>"
                            <?= (int) $filters['categoria_id'] === (int) $cat['id'] ? 'selected' : '' ?>>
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
                <label class="form-label" for="etiqueta">Etiqueta</label>
                <select class="form-select" id="etiqueta" name="etiqueta">
                    <option value="" <?= ($filters['etiqueta'] ?? '') === '' ? 'selected' : '' ?>>Todas</option>
                    <option value="0" <?= ($filters['etiqueta'] ?? '') === '0' ? 'selected' : '' ?>>Pendiente</option>
                    <option value="1" <?= ($filters['etiqueta'] ?? '') === '1' ? 'selected' : '' ?>>Impresa</option>
                </select>
            </div>
            <div class="col-md-2">
                <div class="d-flex gap-2">
                    <button class="btn btn-primary" type="submit">Filtrar</button>
                    <a class="btn btn-outline-secondary" href="/etiquetas/audio">Limpiar</a>
                </div>
            </div>
        </form>
    </div>
</div>

<form method="get" action="/etiquetas/imprimir-audio" id="formEtiquetas" data-print-url="/etiquetas/imprimir-audio" target="_blank">
    <div class="card">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="form-check mb-0">
                <input class="form-check-input" type="checkbox" id="selectAll">
                <label class="form-check-label" for="selectAll">Seleccionar todos</label>
            </div>
            <div class="d-flex gap-2 align-items-center flex-wrap">
                <div class="d-flex align-items-center gap-2">
                    <label class="form-label mb-0 small text-nowrap" for="labelTamano">Tamaño</label>
                    <select class="form-select form-select-sm" id="labelTamano" name="tamano" style="width:auto;min-width:10rem">
                        <option value="normal" selected>Normal (pequeña)</option>
                        <option value="cable">Mini (cables)</option>
                    </select>
                </div>
                <span class="text-muted small" id="selectedCount">0 seleccionados</span>
                <button class="btn btn-primary" type="submit" id="btnImprimir" disabled>Generar e imprimir</button>
            </div>
        </div>
        <div class="card-body p-0">
            <?php if (!$items): ?>
                <p class="text-muted p-3 mb-0">No hay ítems de audio con esos filtros.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width:48px"></th>
                                <th>Código</th>
                                <th>Categoría</th>
                                <th>Ítem</th>
                                <th>Serie</th>
                                <th>Estado</th>
                                <th class="text-center">Etiqueta</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                                <?php $impresa = !empty($item['etiqueta_impresa']); ?>
                                <tr class="<?= $impresa ? 'etiqueta-row-ok' : 'etiqueta-row-pendiente' ?>">
                                    <td>
                                        <input class="form-check-input label-check" type="checkbox" name="ids[]"
                                            value="<?= (int) $item['id'] ?>">
                                    </td>
                                    <td class="fw-semibold"><?= e($item['codigo']) ?></td>
                                    <td><?= e($item['categoria']) ?></td>
                                    <td><?= e(trim(($item['marca'] ?? '') . ' ' . ($item['modelo'] ?? '')) ?: '—') ?></td>
                                    <td><?= e($item['numero_serie'] ?? '—') ?></td>
                                    <td>
                                        <span class="badge <?= estado_badge_class($item['estado']) ?>">
                                            <?= e(estado_label($item['estado'])) ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-inline-flex align-items-center gap-2">
                                            <span class="badge etiqueta-estado-badge <?= $impresa ? 'text-bg-success' : 'text-bg-warning' ?>">
                                                <?= $impresa ? 'Impresa' : 'Pendiente' ?>
                                            </span>
                                            <div class="form-check form-switch mb-0" title="<?= $impresa ? 'Etiqueta impresa' : 'Etiqueta pendiente' ?>">
                                                <input
                                                    class="form-check-input etiqueta-switch"
                                                    type="checkbox"
                                                    role="switch"
                                                    data-tipo="audio"
                                                    data-id="<?= (int) $item['id'] ?>"
                                                    <?= $impresa ? 'checked' : '' ?>
                                                    <?= $canToggleEtiqueta ? '' : 'disabled' ?>
                                                    aria-label="Etiqueta impresa <?= e($item['codigo']) ?>"
                                                >
                                            </div>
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
</form>
