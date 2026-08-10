<?php
/** @var int $totalEquipos */
/** @var array $totalesEstado */
/** @var int $totalAudio */
/** @var array $totalesAudioEstado */
/** @var int $totalInsumos */
/** @var int $gimnasioActivos */
/** @var int $gimnasioPendientes */
/** @var array $stockBajo */
$gimnasioActivos = $gimnasioActivos ?? 0;
$gimnasioPendientes = $gimnasioPendientes ?? 0;
/** @var array $ultimosEquipos */
/** @var array $ultimosInsumos */
/** @var array $ultimosAudio */
?>
<div class="page-header">
    <div>
        <h1 class="h3 mb-1">Panel de inventario</h1>
        <p class="text-muted mb-0">Resumen de equipos IT, audio e insumos.</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <?php if (can('equipos.crear')): ?>
            <a class="btn btn-primary" href="/equipos/crear">Nuevo equipo</a>
        <?php endif; ?>
        <?php if (can('audio.crear')): ?>
            <a class="btn btn-outline-primary" href="/audio/crear">Nuevo audio</a>
        <?php endif; ?>
        <?php if (can('insumos.crear')): ?>
            <a class="btn btn-outline-secondary" href="/insumos/crear">Nuevo insumo</a>
        <?php endif; ?>
        <?php if (can('gimnasio.prestar')): ?>
            <a class="btn btn-outline-secondary" href="/gimnasio/prestar">Préstamo gimnasio</a>
        <?php endif; ?>
        <?php if (can('exportar.pdf')): ?>
            <a class="btn btn-outline-dark" href="/export/equipos">Exportar equipos PDF</a>
            <a class="btn btn-outline-dark" href="/export/audio">Exportar audio PDF</a>
            <a class="btn btn-outline-dark" href="/export/insumos">Exportar insumos PDF</a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card text-center h-100">
            <div class="card-body">
                <div class="text-muted small">Equipos IT</div>
                <div class="fs-3 fw-semibold"><?= (int) $totalEquipos ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card text-center h-100">
            <div class="card-body">
                <div class="text-muted small">Audio</div>
                <div class="fs-3 fw-semibold"><?= (int) $totalAudio ?></div>
                <div class="small text-muted"><?= (int) $totalesAudioEstado['disponible'] ?> disponibles</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card text-center h-100">
            <div class="card-body">
                <div class="text-muted small">Equipos disponibles</div>
                <div class="fs-3 fw-semibold"><?= (int) $totalesEstado['disponible'] ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card text-center h-100">
            <div class="card-body">
                <div class="text-muted small">Insumos</div>
                <div class="fs-3 fw-semibold"><?= (int) $totalInsumos ?></div>
            </div>
        </div>
    </div>
    <?php if (can_any(['gimnasio.materiales', 'gimnasio.prestar', 'gimnasio.devolver', 'gimnasio.eliminar'])): ?>
        <div class="col-6 col-lg-3">
            <a href="/gimnasio" class="text-decoration-none text-reset">
                <div class="card text-center h-100">
                    <div class="card-body">
                        <div class="text-muted small">Préstamos gimnasio</div>
                        <div class="fs-3 fw-semibold"><?= (int) $gimnasioActivos ?></div>
                        <div class="small text-muted"><?= (int) $gimnasioPendientes ?> unidades pendientes</div>
                    </div>
                </div>
            </a>
        </div>
    <?php endif; ?>
</div>

<div class="card mb-4">
    <div class="card-body">
        <h2 class="h5">Insumos con stock bajo</h2>
        <?php if (!$stockBajo): ?>
            <p class="text-muted mb-0">No hay insumos por debajo del mínimo.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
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
                                <td><span class="badge text-bg-warning"><?= (int) $item['stock'] ?> <?= e($item['unidad']) ?></span></td>
                                <td><?= (int) $item['stock_minimo'] ?></td>
                                <td>
                                    <?php if (can('insumos.ajustar')): ?>
                                        <a class="btn btn-sm btn-primary" href="/insumos/ajustar?id=<?= (int) $item['id'] ?>">Ajustar</a>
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

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-body">
                <h2 class="h5">Últimos movimientos de equipos</h2>
                <?php if (!$ultimosEquipos): ?>
                    <p class="text-muted mb-0">Aún no hay movimientos.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Equipo</th>
                                    <th>Tipo</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($ultimosEquipos as $mov): ?>
                                    <tr>
                                        <td><?= e(date('d/m/Y H:i', strtotime($mov['created_at']))) ?></td>
                                        <td><?= e($mov['codigo']) ?></td>
                                        <td><?= e($mov['tipo']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-body">
                <h2 class="h5">Últimos movimientos de audio</h2>
                <?php if (!$ultimosAudio): ?>
                    <p class="text-muted mb-0">Aún no hay movimientos.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Ítem</th>
                                    <th>Tipo</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($ultimosAudio as $mov): ?>
                                    <tr>
                                        <td><?= e(date('d/m/Y H:i', strtotime($mov['created_at']))) ?></td>
                                        <td><?= e($mov['codigo']) ?></td>
                                        <td><?= e($mov['tipo']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-body">
                <h2 class="h5">Últimos movimientos de insumos</h2>
                <?php if (!$ultimosInsumos): ?>
                    <p class="text-muted mb-0">Aún no hay movimientos.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0">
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
    </div>
</div>
