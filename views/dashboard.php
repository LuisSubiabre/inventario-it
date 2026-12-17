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

$fmtFecha = static fn (string $fecha): string => date('d/m/Y H:i', strtotime($fecha));

$actividad = [
    [
        'seccion' => 'equipos',
        'titulo' => 'Equipos',
        'icono' => 'bi-laptop',
        'items' => $ultimosEquipos,
        'href' => '/equipos',
        'nombre' => static fn (array $m): string => $m['codigo'] . (trim(($m['marca'] ?? '') . ' ' . ($m['modelo'] ?? '')) !== '' ? ' · ' . trim(($m['marca'] ?? '') . ' ' . ($m['modelo'] ?? '')) : ''),
    ],
    [
        'seccion' => 'audio',
        'titulo' => 'Audio',
        'icono' => 'bi-speaker',
        'items' => $ultimosAudio,
        'href' => '/audio',
        'nombre' => static fn (array $m): string => $m['codigo'] . (trim(($m['marca'] ?? '') . ' ' . ($m['modelo'] ?? '')) !== '' ? ' · ' . trim(($m['marca'] ?? '') . ' ' . ($m['modelo'] ?? '')) : ''),
    ],
    [
        'seccion' => 'insumos',
        'titulo' => 'Insumos',
        'icono' => 'bi-box-seam',
        'items' => $ultimosInsumos,
        'href' => '/insumos',
        'nombre' => static fn (array $m): string => $m['nombre'] . ' · ' . (int) $m['cantidad'] . ' u.',
    ],
];
$actividad = array_values(array_filter($actividad, static fn (array $b): bool => can_view($b['seccion'])));
$verEquipos = can_view('equipos');
$verAudio = can_view('audio');
$verInsumos = can_view('insumos');
$exportables = array_filter(['equipos' => $verEquipos, 'audio' => $verAudio, 'insumos' => $verInsumos]);
?>
<div class="page-header">
    <div>
        <h1 class="h3 mb-1">Panel de inventario</h1>
        <p class="text-body-secondary mb-0">Resumen de equipos IT, audio e insumos.</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <?php if (can('exportar.pdf') && $exportables): ?>
            <div class="dropdown">
                <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> Exportar PDF
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                    <?php if ($verEquipos): ?>
                        <li><a class="dropdown-item" href="/export/equipos"><i class="bi bi-laptop" aria-hidden="true"></i>Equipos</a></li>
                    <?php endif; ?>
                    <?php if ($verAudio): ?>
                        <li><a class="dropdown-item" href="/export/audio"><i class="bi bi-speaker" aria-hidden="true"></i>Audio</a></li>
                    <?php endif; ?>
                    <?php if ($verInsumos): ?>
                        <li><a class="dropdown-item" href="/export/insumos"><i class="bi bi-box-seam" aria-hidden="true"></i>Insumos</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        <?php endif; ?>
        <?php if (can_any(['equipos.crear', 'audio.crear', 'insumos.crear', 'gimnasio.prestar'])): ?>
            <div class="dropdown">
                <button class="btn btn-primary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i> Nuevo
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                    <?php if (can('equipos.crear')): ?>
                        <li><a class="dropdown-item" href="/equipos/crear"><i class="bi bi-laptop" aria-hidden="true"></i>Equipo</a></li>
                    <?php endif; ?>
                    <?php if (can('audio.crear')): ?>
                        <li><a class="dropdown-item" href="/audio/crear"><i class="bi bi-speaker" aria-hidden="true"></i>Ítem de audio</a></li>
                    <?php endif; ?>
                    <?php if (can('insumos.crear')): ?>
                        <li><a class="dropdown-item" href="/insumos/crear"><i class="bi bi-box-seam" aria-hidden="true"></i>Insumo</a></li>
                    <?php endif; ?>
                    <?php if (can('gimnasio.prestar')): ?>
                        <li><a class="dropdown-item" href="/gimnasio/prestar"><i class="bi bi-dribbble" aria-hidden="true"></i>Préstamo gimnasio</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3 mb-4">
    <?php if ($verEquipos): ?>
    <div class="col-6 col-xl-3">
        <a class="stat-link" href="/equipos">
            <div class="card stat-card">
                <div class="card-body">
                    <span class="stat-icon is-blue"><i class="bi bi-laptop" aria-hidden="true"></i></span>
                    <div>
                        <div class="stat-label">Equipos IT</div>
                        <div class="stat-value"><?= (int) $totalEquipos ?></div>
                        <div class="stat-sub"><?= (int) $totalesEstado['asignado'] ?> asignados</div>
                    </div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-6 col-xl-3">
        <a class="stat-link" href="/equipos?estado=disponible">
            <div class="card stat-card">
                <div class="card-body">
                    <span class="stat-icon is-green"><i class="bi bi-check2-circle" aria-hidden="true"></i></span>
                    <div>
                        <div class="stat-label">Equipos disponibles</div>
                        <div class="stat-value"><?= (int) $totalesEstado['disponible'] ?></div>
                        <div class="stat-sub"><?= (int) $totalesEstado['reparacion'] ?> en reparación</div>
                    </div>
                </div>
            </div>
        </a>
    </div>
    <?php endif; ?>
    <?php if ($verAudio): ?>
    <div class="col-6 col-xl-3">
        <a class="stat-link" href="/audio">
            <div class="card stat-card">
                <div class="card-body">
                    <span class="stat-icon is-violet"><i class="bi bi-speaker" aria-hidden="true"></i></span>
                    <div>
                        <div class="stat-label">Audio</div>
                        <div class="stat-value"><?= (int) $totalAudio ?></div>
                        <div class="stat-sub"><?= (int) $totalesAudioEstado['disponible'] ?> disponibles</div>
                    </div>
                </div>
            </div>
        </a>
    </div>
    <?php endif; ?>
    <?php if ($verInsumos): ?>
    <div class="col-6 col-xl-3">
        <a class="stat-link" href="/insumos">
            <div class="card stat-card">
                <div class="card-body">
                    <span class="stat-icon is-amber"><i class="bi bi-box-seam" aria-hidden="true"></i></span>
                    <div>
                        <div class="stat-label">Insumos</div>
                        <div class="stat-value"><?= (int) $totalInsumos ?></div>
                        <div class="stat-sub">
                            <?php if ($stockBajo): ?>
                                <span class="text-warning-emphasis"><?= count($stockBajo) ?> con stock bajo</span>
                            <?php else: ?>
                                Stock al día
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </a>
    </div>
    <?php endif; ?>
    <?php if (can_view('gimnasio')): ?>
        <div class="col-6 col-xl-3">
            <a class="stat-link" href="/gimnasio">
                <div class="card stat-card">
                    <div class="card-body">
                        <span class="stat-icon is-green"><i class="bi bi-dribbble" aria-hidden="true"></i></span>
                        <div>
                            <div class="stat-label">Préstamos gimnasio</div>
                            <div class="stat-value"><?= (int) $gimnasioActivos ?></div>
                            <div class="stat-sub"><?= (int) $gimnasioPendientes ?> unidades pendientes</div>
                        </div>
                    </div>
                </div>
            </a>
        </div>
    <?php endif; ?>
</div>

<?php if ($verInsumos): ?>
<div class="card card-table mb-4">
    <div class="card-header d-flex align-items-center justify-content-between gap-2">
        <h2 class="card-header-title">
            <i class="bi bi-exclamation-triangle" aria-hidden="true"></i> Insumos con stock bajo
        </h2>
        <?php if ($stockBajo): ?>
            <a class="small text-decoration-none" href="/insumos?bajo=1">Ver todos</a>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <?php if (!$stockBajo): ?>
            <div class="empty-state text-center text-body-secondary">
                <i class="bi bi-check2-circle fs-3 d-block mb-1 text-success" aria-hidden="true"></i>
                No hay insumos por debajo del mínimo.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Insumo</th>
                            <th>Categoría</th>
                            <th>Stock</th>
                            <th>Mínimo</th>
                            <th class="text-end"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($stockBajo as $item): ?>
                            <tr>
                                <td class="fw-semibold"><?= e($item['nombre']) ?></td>
                                <td class="text-body-secondary"><?= e($item['categoria']) ?></td>
                                <td><span class="badge badge-dot text-bg-warning"><?= (int) $item['stock'] ?> <?= e($item['unidad']) ?></span></td>
                                <td><?= (int) $item['stock_minimo'] ?></td>
                                <td class="text-end">
                                    <?php if (can('insumos.ajustar')): ?>
                                        <a class="btn btn-sm btn-outline-primary" href="/insumos/ajustar?id=<?= (int) $item['id'] ?>">
                                            <i class="bi bi-sliders" aria-hidden="true"></i> Ajustar
                                        </a>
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
<?php endif; ?>

<?php if (!$actividad && !can_view('gimnasio')): ?>
    <div class="card">
        <div class="card-body text-center text-body-secondary py-5">
            Tu cuenta aún no tiene acceso a ninguna sección del inventario. Pide a un administrador que te lo asigne.
        </div>
    </div>
<?php endif; ?>

<div class="row g-3">
    <?php foreach ($actividad as $bloque): ?>
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header d-flex align-items-center justify-content-between gap-2">
                    <h2 class="card-header-title">
                        <i class="bi <?= e($bloque['icono']) ?>" aria-hidden="true"></i>
                        Últimos movimientos · <?= e($bloque['titulo']) ?>
                    </h2>
                </div>
                <?php if (!$bloque['items']): ?>
                    <div class="card-body text-center text-body-secondary py-4">Aún no hay movimientos.</div>
                <?php else: ?>
                    <ul class="activity-list">
                        <?php foreach ($bloque['items'] as $mov): ?>
                            <?php [$movIcon, $movColor] = movimiento_tipo_icon((string) $mov['tipo']); ?>
                            <li class="activity-item">
                                <span class="stat-icon <?= $movColor ?>" style="width:2rem;height:2rem;font-size:0.95rem;border-radius:0.5rem">
                                    <i class="bi <?= $movIcon ?>" aria-hidden="true"></i>
                                </span>
                                <div class="activity-main">
                                    <div class="activity-title"><?= e($bloque['nombre']($mov)) ?></div>
                                    <div class="activity-meta">
                                        <?= e(movimiento_tipo_label((string) $mov['tipo'])) ?> · <?= e($fmtFecha($mov['created_at'])) ?>
                                    </div>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>
