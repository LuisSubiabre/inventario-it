<?php
/** @var array $equipos */
/** @var array $categorias */
/** @var array $ubicaciones */
/** @var array $filters */
?>
<div class="page-header">
    <div>
        <h1>Equipos</h1>
        <p>Inventario de notebooks, proyectores, impresoras y más.</p>
    </div>
    <a class="btn" href="/equipos/crear">Nuevo equipo</a>
</div>

<div class="panel">
    <form method="get" class="filters">
        <div>
            <label for="q">Buscar</label>
            <input type="text" id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="Código, marca, serie...">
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
            <label for="estado">Estado</label>
            <select id="estado" name="estado">
                <option value="">Todos</option>
                <?php foreach (['disponible', 'asignado', 'reparacion', 'baja'] as $estado): ?>
                    <option value="<?= $estado ?>" <?= $filters['estado'] === $estado ? 'selected' : '' ?>>
                        <?= e(estado_label($estado)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="ubicacion_id">Ubicación</label>
            <select id="ubicacion_id" name="ubicacion_id">
                <option value="">Todas</option>
                <?php foreach ($ubicaciones as $ubi): ?>
                    <option value="<?= (int) $ubi['id'] ?>" <?= (int) $filters['ubicacion_id'] === (int) $ubi['id'] ? 'selected' : '' ?>>
                        <?= e($ubi['nombre']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-actions" style="align-self:end">
            <button class="btn" type="submit">Filtrar</button>
            <a class="btn btn-secondary" href="/equipos">Limpiar</a>
        </div>
    </form>
</div>

<div class="panel">
    <?php if (!$equipos): ?>
        <p class="empty">No hay equipos con esos filtros.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Categoría</th>
                        <th>Equipo</th>
                        <th>Serie</th>
                        <th>Estado</th>
                        <th>Asignado a</th>
                        <th>Ubicación</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($equipos as $item): ?>
                        <tr>
                            <td><a href="/equipos/ver?id=<?= (int) $item['id'] ?>"><?= e($item['codigo']) ?></a></td>
                            <td><?= e($item['categoria']) ?></td>
                            <td><?= e(trim(($item['marca'] ?? '') . ' ' . ($item['modelo'] ?? '')) ?: '—') ?></td>
                            <td><?= e($item['numero_serie'] ?? '—') ?></td>
                            <td><span class="badge badge-<?= e($item['estado']) ?>"><?= e(estado_label($item['estado'])) ?></span></td>
                            <td><?= e($item['asignado_a'] ?? '—') ?></td>
                            <td><?= e($item['ubicacion'] ?? '—') ?></td>
                            <td class="actions">
                                <a class="btn btn-sm" href="/equipos/editar?id=<?= (int) $item['id'] ?>">Editar</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
