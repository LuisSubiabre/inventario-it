<?php
/** @var array $insumos */
/** @var array $categorias */
/** @var array $filters */
$exportQuery = http_build_query(array_filter([
    'q' => $filters['q'] ?? '',
    'categoria_id' => $filters['categoria_id'] ?? '',
    'bajo' => !empty($filters['bajo']) ? '1' : '',
], static fn ($v) => $v !== null && $v !== ''));
$exportBase = '/export/insumos' . ($exportQuery !== '' ? '?' . $exportQuery : '');
$movDesdeDefault = now_app('Y-m-01');
$movHastaDefault = now_app('Y-m-d');
?>
<div class="page-header">
    <div>
        <h1 class="h3 mb-1">Insumos</h1>
        <p class="text-muted mb-0">Toner, cables y otros consumibles por cantidad.</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <?php if (can('exportar.pdf')): ?>
            <a class="btn btn-outline-dark" href="<?= e($exportBase) ?>">Exportar todos</a>
            <button
                type="button"
                class="btn btn-dark"
                id="btnExportSelected"
                data-export-url="/export/insumos"
                disabled
            >Exportar seleccionados</button>
        <?php endif; ?>
        <?php if (can('insumos.crear')): ?>
            <a class="btn btn-primary" href="/insumos/crear">Nuevo insumo</a>
        <?php endif; ?>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body">
        <form method="get" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label" for="q">Buscar</label>
                <input class="form-control" type="text" id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="Nombre o marca">
            </div>
            <div class="col-md-3">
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
            <div class="col-md-3">
                <label class="form-label" for="bajo">Stock</label>
                <select class="form-select" id="bajo" name="bajo">
                    <option value="0" <?= !$filters['bajo'] ? 'selected' : '' ?>>Todos</option>
                    <option value="1" <?= $filters['bajo'] ? 'selected' : '' ?>>Solo stock bajo</option>
                </select>
            </div>
            <div class="col-md-2">
                <div class="d-flex gap-2">
                    <button class="btn btn-primary" type="submit">Filtrar</button>
                    <a class="btn btn-outline-secondary" href="/insumos">Limpiar</a>
                </div>
            </div>
        </form>
    </div>
</div>

<?php if (can('exportar.pdf')): ?>
<div class="card mb-3">
    <div class="card-body">
        <form method="get" action="/export/insumos-movimientos" class="row g-3 align-items-end">
            <div class="col-12">
                <h2 class="h6 mb-1">Exportar movimientos de inventario</h2>
                <p class="text-muted small mb-0">PDF con entradas, salidas y ajustes según el rango de fechas.</p>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="mov_desde">Desde</label>
                <input class="form-control" type="date" id="mov_desde" name="desde" value="<?= e($movDesdeDefault) ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="mov_hasta">Hasta</label>
                <input class="form-control" type="date" id="mov_hasta" name="hasta" value="<?= e($movHastaDefault) ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="mov_tipo">Tipo</label>
                <select class="form-select" id="mov_tipo" name="tipo">
                    <option value="">Todos</option>
                    <option value="entrada">Entrada</option>
                    <option value="salida">Salida</option>
                    <option value="ajuste">Ajuste</option>
                </select>
            </div>
            <div class="col-md-3">
                <button class="btn btn-outline-dark" type="submit">Exportar PDF</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <?php if (can('exportar.pdf') && $insumos): ?>
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="form-check mb-0">
                <input class="form-check-input" type="checkbox" id="selectAllExport">
                <label class="form-check-label" for="selectAllExport">Seleccionar todos</label>
            </div>
            <span class="text-muted small" id="exportSelectedCount">0 seleccionados</span>
        </div>
    <?php endif; ?>
    <div class="card-body">
        <?php if (!$insumos): ?>
            <p class="text-muted mb-0">No hay insumos con esos filtros.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <?php if (can('exportar.pdf')): ?>
                                <th style="width:48px"></th>
                            <?php endif; ?>
                            <th>Nombre</th>
                            <th>Categoría</th>
                            <th>Marca</th>
                            <th>Stock</th>
                            <th>Mínimo</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($insumos as $item): ?>
                            <?php $bajo = (int) $item['stock'] <= (int) $item['stock_minimo']; ?>
                            <tr>
                                <?php if (can('exportar.pdf')): ?>
                                    <td>
                                        <input class="form-check-input export-check" type="checkbox" value="<?= (int) $item['id'] ?>">
                                    </td>
                                <?php endif; ?>
                                <td><?= e($item['nombre']) ?></td>
                                <td><?= e($item['categoria']) ?></td>
                                <td><?= e($item['marca'] ?? '—') ?></td>
                                <td>
                                    <span class="badge <?= $bajo ? 'text-bg-warning' : 'text-bg-success' ?>">
                                        <?= (int) $item['stock'] ?> <?= e($item['unidad']) ?>
                                    </span>
                                </td>
                                <td><?= (int) $item['stock_minimo'] ?></td>
                                <td class="text-end">
                                    <?php if (can_any(['insumos.ajustar', 'insumos.editar', 'exportar.pdf'])): ?>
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
                                                <?php if (can('insumos.ajustar')): ?>
                                                    <li>
                                                        <a class="dropdown-item" href="/insumos/ajustar?id=<?= (int) $item['id'] ?>">Ajustar stock</a>
                                                    </li>
                                                <?php endif; ?>
                                                <?php if (can('insumos.editar')): ?>
                                                    <li>
                                                        <a class="dropdown-item" href="/insumos/editar?id=<?= (int) $item['id'] ?>">Editar</a>
                                                    </li>
                                                <?php endif; ?>
                                                <?php if (can('exportar.pdf')): ?>
                                                    <li>
                                                        <a class="dropdown-item" href="/export/insumo?id=<?= (int) $item['id'] ?>">Exportar con movimientos</a>
                                                    </li>
                                                <?php endif; ?>
                                            </ul>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
