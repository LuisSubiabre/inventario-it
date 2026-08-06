<?php
/** @var int $totalEquipos */
/** @var array $totalesEstado */
/** @var int $totalInsumos */
/** @var array $stockBajo */
/** @var array $ultimosEquipos */
/** @var array $ultimosInsumos */
?>
<div class="page-header">
    <div>
        <h1>Panel de inventario</h1>
        <p>Resumen de equipos informáticos e insumos.</p>
    </div>
    <div class="actions">
        <a class="btn" href="/equipos/crear">Nuevo equipo</a>
        <a class="btn btn-secondary" href="/insumos/crear">Nuevo insumo</a>
    </div>
</div>

<div class="card-grid">
    <div class="card">
        <div class="label">Equipos</div>
        <div class="value"><?= (int) $totalEquipos ?></div>
    </div>
    <div class="card">
        <div class="label">Disponibles</div>
        <div class="value"><?= (int) $totalesEstado['disponible'] ?></div>
    </div>
    <div class="card">
        <div class="label">Asignados</div>
        <div class="value"><?= (int) $totalesEstado['asignado'] ?></div>
    </div>
    <div class="card">
        <div class="label">Insumos</div>
        <div class="value"><?= (int) $totalInsumos ?></div>
    </div>
</div>

<div class="panel">
    <h2>Insumos con stock bajo</h2>
    <?php if (!$stockBajo): ?>
        <p class="empty">No hay insumos por debajo del mínimo.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Insumo</th>
                        <th>Categoría</th>
                        <th>Stock</th>
                        <th>Mínimo</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($stockBajo as $item): ?>
                        <tr>
                            <td><?= e($item['nombre']) ?></td>
                            <td><?= e($item['categoria']) ?></td>
                            <td><span class="badge badge-warn"><?= (int) $item['stock'] ?> <?= e($item['unidad']) ?></span></td>
                            <td><?= (int) $item['stock_minimo'] ?></td>
                            <td><a class="btn btn-sm" href="/insumos/ajustar?id=<?= (int) $item['id'] ?>">Ajustar</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="two-col">
    <div class="panel">
        <h2>Últimos movimientos de equipos</h2>
        <?php if (!$ultimosEquipos): ?>
            <p class="empty">Sin movimientos todavía.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Equipo</th>
                            <th>Tipo</th>
                            <th>Detalle</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ultimosEquipos as $mov): ?>
                            <tr>
                                <td><?= e(date('d/m/Y H:i', strtotime($mov['created_at']))) ?></td>
                                <td><?= e($mov['codigo']) ?> · <?= e(trim(($mov['marca'] ?? '') . ' ' . ($mov['modelo'] ?? ''))) ?></td>
                                <td><?= e($mov['tipo']) ?></td>
                                <td><?= e($mov['detalle'] ?? '') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="panel">
        <h2>Últimos movimientos de insumos</h2>
        <?php if (!$ultimosInsumos): ?>
            <p class="empty">Sin movimientos todavía.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Insumo</th>
                            <th>Tipo</th>
                            <th>Cant.</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ultimosInsumos as $mov): ?>
                            <tr>
                                <td><?= e(date('d/m/Y H:i', strtotime($mov['created_at']))) ?></td>
                                <td><?= e($mov['nombre']) ?></td>
                                <td><?= e($mov['tipo']) ?></td>
                                <td><?= (int) $mov['cantidad'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
