<?php
/** @var array $prestamos */
/** @var int $activos */
/** @var array $filters */
$exportQuery = http_build_query(array_filter([
    'desde' => $filters['desde'] ?? '',
    'hasta' => $filters['hasta'] ?? '',
    'estado' => $filters['estado'] ?? '',
    'q' => $filters['q'] ?? '',
], static fn ($v) => $v !== null && $v !== ''));
$exportUrl = '/export/gimnasio' . ($exportQuery !== '' ? '?' . $exportQuery : '');
?>
<div class="page-header">
    <div>
        <h1 class="h3 mb-1">Gimnasio</h1>
        <p class="text-muted mb-0">
            Préstamos de material deportivo.
            <?php if ($activos > 0): ?>
                <span class="badge text-bg-warning"><?= (int) $activos ?> con material pendiente</span>
            <?php endif; ?>
        </p>
    </div>
    <div class="d-flex gap-2 flex-wrap align-items-center">
        <?php if (can('exportar.pdf')): ?>
            <div class="form-check form-check-inline me-1 mb-0">
                <input class="form-check-input" type="checkbox" id="exportIncluirNotas" value="1">
                <label class="form-check-label small" for="exportIncluirNotas">Incluir notas en PDF</label>
            </div>
            <a class="btn btn-outline-dark export-pdf-link" href="<?= e($exportUrl) ?>">Exportar PDF</a>
        <?php endif; ?>
        <?php if (can('gimnasio.materiales')): ?>
            <a class="btn btn-outline-secondary" href="/gimnasio/materiales">Materiales</a>
        <?php endif; ?>
        <?php if (can('gimnasio.prestar')): ?>
            <a class="btn btn-primary" href="/gimnasio/prestar">Nuevo préstamo</a>
        <?php endif; ?>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body">
        <form method="get" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label" for="q">Buscar funcionario</label>
                <input class="form-control" type="search" id="q" name="q" value="<?= e((string) ($filters['q'] ?? '')) ?>" placeholder="Nombre o RUT">
            </div>
            <div class="col-md-2">
                <label class="form-label" for="desde">Desde</label>
                <input class="form-control" type="date" id="desde" name="desde" value="<?= e((string) ($filters['desde'] ?? '')) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label" for="hasta">Hasta</label>
                <input class="form-control" type="date" id="hasta" name="hasta" value="<?= e((string) ($filters['hasta'] ?? '')) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label" for="estado">Estado</label>
                <select class="form-select" id="estado" name="estado">
                    <option value="">Todos</option>
                    <?php foreach (['activo' => 'Prestado', 'parcial' => 'Devolución parcial', 'devuelto' => 'Devuelto'] as $val => $label): ?>
                        <option value="<?= $val ?>" <?= ($filters['estado'] ?? '') === $val ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2 flex-wrap">
                <button class="btn btn-dark" type="submit">Filtrar</button>
                <a class="btn btn-outline-secondary" href="/gimnasio">Limpiar</a>
            </div>
        </form>
        <?php if (can('exportar.pdf')): ?>
            <p class="form-text mb-0 mt-2">
                El PDF usa las mismas fechas y filtros. Si no eliges fechas, exporta el mes actual.
            </p>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <?php if (!$prestamos): ?>
            <p class="text-muted p-3 mb-0">No hay préstamos registrados.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead>
                        <tr>
                            <th>Fecha y hora</th>
                            <th>Funcionario</th>
                            <th>RUT</th>
                            <th>Estado</th>
                            <th>Pendientes</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($prestamos as $p): ?>
                            <?php $pid = (int) $p['id']; ?>
                            <tr>
                                <td><?= e(format_datetime($p['fecha_prestamo'])) ?></td>
                                <td>
                                    <a href="/gimnasio/ver?id=<?= $pid ?>"><?= e($p['funcionario_nombre']) ?></a>
                                </td>
                                <td><?= e($p['funcionario_rut'] ?? '—') ?></td>
                                <td>
                                    <span class="badge <?= gimnasio_estado_badge($p['estado']) ?>">
                                        <?= e(gimnasio_estado_label($p['estado'])) ?>
                                    </span>
                                </td>
                                <td><?= (int) $p['pendientes'] ?></td>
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
                                                <a class="dropdown-item" href="/gimnasio/ver?id=<?= $pid ?>">Ver detalle</a>
                                            </li>
                                            <?php if (can_any(['gimnasio.editar', 'gimnasio.prestar'])): ?>
                                                <li>
                                                    <a class="dropdown-item" href="/gimnasio/editar?id=<?= $pid ?>">Editar</a>
                                                </li>
                                            <?php endif; ?>
                                                <?php if (can('exportar.pdf')): ?>
                                                <li>
                                                    <a class="dropdown-item export-pdf-link" href="/export/gimnasio-prestamo?id=<?= $pid ?>">Exportar PDF</a>
                                                </li>
                                            <?php endif; ?>
                                            <?php if (can('gimnasio.devolver') && (int) $p['pendientes'] > 0): ?>
                                                <li><hr class="dropdown-divider"></li>
                                                <li>
                                                    <a class="dropdown-item" href="/gimnasio/ver?id=<?= $pid ?>">Devolver</a>
                                                </li>
                                            <?php endif; ?>
                                            <?php if (can('gimnasio.eliminar')): ?>
                                                <li><hr class="dropdown-divider"></li>
                                                <li>
                                                    <button
                                                        type="button"
                                                        class="dropdown-item text-danger"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#confirmDeleteModal"
                                                        data-delete-form="deletePrestamo<?= $pid ?>"
                                                        data-delete-title="Eliminar préstamo"
                                                        data-delete-message="¿Eliminar el préstamo de «<?= e($p['funcionario_nombre']) ?>»? Quedará en el historial de auditoría."
                                                    >Eliminar</button>
                                                </li>
                                            <?php endif; ?>
                                        </ul>
                                    </div>
                                    <?php if (can('gimnasio.eliminar')): ?>
                                        <form id="deletePrestamo<?= $pid ?>" method="post" action="/gimnasio/eliminar" class="d-none">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= $pid ?>">
                                        </form>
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
