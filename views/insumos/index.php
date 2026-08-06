<?php
/** @var array $insumos */
/** @var array $categorias */
/** @var array $filters */
?>
<div class="page-header">
    <div>
        <h1>Insumos</h1>
        <p>Toner, cables y otros consumibles por cantidad.</p>
    </div>
    <a class="btn" href="/insumos/crear">Nuevo insumo</a>
</div>

<div class="panel">
    <form method="get" class="filters">
        <div>
            <label for="q">Buscar</label>
            <input type="text" id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="Nombre o marca">
        </div>
        <div>
            <label for="categoria_id">Categoría</label>
            <select id="categoria_id" name="categoria_id">
                <option value="">Todas</option>
                <?php foreach ($categorias as $cat): ?>
                    <option value="<?= (int) $cat['id'] ?>" <?= (int) $filters['categoria_id'] === (int) $cat['id'] ? 'selected' : '' ?>>
                        <?= e($cat['nombre']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="bajo">Stock</label>
            <select id="bajo" name="bajo">
                <option value="0" <?= !$filters['bajo'] ? 'selected' : '' ?>>Todos</option>
                <option value="1" <?= $filters['bajo'] ? 'selected' : '' ?>>Solo stock bajo</option>
            </select>
        </div>
        <div class="form-actions" style="align-self:end">
            <button class="btn" type="submit">Filtrar</button>
            <a class="btn btn-secondary" href="/insumos">Limpiar</a>
        </div>
    </form>
</div>

<div class="panel">
    <?php if (!$insumos): ?>
        <p class="empty">No hay insumos con esos filtros.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Categoría</th>
                        <th>Marca</th>
                        <th>Stock</th>
                        <th>Mínimo</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($insumos as $item): ?>
                        <?php $bajo = (int) $item['stock'] <= (int) $item['stock_minimo']; ?>
                        <tr>
                            <td><?= e($item['nombre']) ?></td>
                            <td><?= e($item['categoria']) ?></td>
                            <td><?= e($item['marca'] ?? '—') ?></td>
                            <td>
                                <span class="badge <?= $bajo ? 'badge-warn' : 'badge-ok' ?>">
                                    <?= (int) $item['stock'] ?> <?= e($item['unidad']) ?>
                                </span>
                            </td>
                            <td><?= (int) $item['stock_minimo'] ?></td>
                            <td class="actions">
                                <a class="btn btn-sm" href="/insumos/ajustar?id=<?= (int) $item['id'] ?>">Ajustar</a>
                                <a class="btn btn-sm btn-secondary" href="/insumos/editar?id=<?= (int) $item['id'] ?>">Editar</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
