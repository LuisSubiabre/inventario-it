<?php
/** @var array $prestamo */
/** @var array $items */
/** @var array $historial */
/** @var array $errors */
/** @var string $comentario */
$historial = $historial ?? [];
$comentario = $comentario ?? '';
$canDevolver = can('gimnasio.devolver') && ($prestamo['estado'] ?? '') !== 'devuelto';
$hayPendientes = false;
foreach ($items as $it) {
    if ((int) $it['cantidad'] - (int) $it['cantidad_devuelta'] > 0) {
        $hayPendientes = true;
        break;
    }
}
?>
<div class="page-header">
    <div>
        <h1 class="h3 mb-1"><?= e($prestamo['funcionario_nombre']) ?></h1>
        <p class="text-muted mb-0">
            Préstamo del <?= e(format_datetime($prestamo['fecha_prestamo'])) ?>
            · <span class="badge <?= gimnasio_estado_badge($prestamo['estado']) ?>"><?= e(gimnasio_estado_label($prestamo['estado'])) ?></span>
        </p>
    </div>
    <div class="d-flex gap-2 flex-wrap align-items-center">
        <?php if (can('exportar.pdf')): ?>
            <div class="form-check form-check-inline me-1 mb-0">
                <input class="form-check-input" type="checkbox" id="exportIncluirNotas" value="1">
                <label class="form-check-label small" for="exportIncluirNotas">Incluir notas en PDF</label>
            </div>
            <a class="btn btn-outline-dark export-pdf-link" href="/export/gimnasio-prestamo?id=<?= (int) $prestamo['id'] ?>">Exportar PDF</a>
        <?php endif; ?>
        <?php if (can_any(['gimnasio.editar', 'gimnasio.prestar'])): ?>
            <a class="btn btn-primary" href="/gimnasio/editar?id=<?= (int) $prestamo['id'] ?>">Editar</a>
        <?php endif; ?>
        <a class="btn btn-outline-secondary" href="/gimnasio">Volver</a>
    </div>
</div>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <?php foreach ($errors as $error): ?>
            <div><?= e($error) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="card mb-3">
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-4">
                <div class="text-muted small">Funcionario</div>
                <div class="fw-semibold"><?= e($prestamo['funcionario_nombre']) ?></div>
            </div>
            <div class="col-md-3">
                <div class="text-muted small">RUT</div>
                <div><?= e($prestamo['funcionario_rut'] ?? '—') ?></div>
            </div>
            <div class="col-md-3">
                <div class="text-muted small">Fecha y hora (Punta Arenas)</div>
                <div><?= e(format_datetime($prestamo['fecha_prestamo'])) ?></div>
            </div>
            <div class="col-md-12">
                <div class="text-muted small">Notas</div>
                <div><?= nl2br(e($prestamo['notas'] ?? '—')) ?></div>
            </div>
        </div>

        <?php if (can('gimnasio.eliminar')): ?>
            <button
                type="button"
                class="btn btn-danger mt-3"
                data-bs-toggle="modal"
                data-bs-target="#confirmDeleteModal"
                data-delete-form="deletePrestamoForm"
                data-delete-title="Eliminar préstamo"
                data-delete-message="¿Eliminar el préstamo de «<?= e($prestamo['funcionario_nombre']) ?>»? Desaparecerá del listado, pero quedará guardado en el historial de auditoría. Si había material pendiente, volverá al stock."
            >
                Eliminar préstamo
            </button>
            <form id="deletePrestamoForm" method="post" action="/gimnasio/eliminar" class="d-none">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $prestamo['id'] ?>">
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <h2 class="h5 mb-0">Material</h2>
            <?php if ($canDevolver && $hayPendientes): ?>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="btnDevolverTodoGimnasio">
                    Marcar todo pendiente
                </button>
            <?php endif; ?>
        </div>

        <?php if ($canDevolver && $hayPendientes): ?>
            <form method="post" id="formDevolucionGimnasio">
                <?= csrf_field() ?>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Material</th>
                                <th>Prestado</th>
                                <th>Devuelto</th>
                                <th>Pendiente</th>
                                <th style="width:160px">Devolver ahora</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                                <?php
                                $pendiente = (int) $item['cantidad'] - (int) $item['cantidad_devuelta'];
                                $itemId = (int) $item['id'];
                                ?>
                                <tr>
                                    <td><?= e($item['material']) ?></td>
                                    <td><?= (int) $item['cantidad'] ?> <?= e($item['unidad']) ?></td>
                                    <td><?= (int) $item['cantidad_devuelta'] ?></td>
                                    <td>
                                        <?php if ($pendiente > 0): ?>
                                            <strong><?= $pendiente ?></strong>
                                        <?php else: ?>
                                            <span class="text-success">0</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($pendiente > 0): ?>
                                            <input
                                                class="form-control gimnasio-devolver-input"
                                                type="number"
                                                name="devolver[<?= $itemId ?>]"
                                                min="0"
                                                max="<?= $pendiente ?>"
                                                value="0"
                                                data-pendiente="<?= $pendiente ?>"
                                            >
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="mb-3 mt-3" style="max-width:40rem">
                    <label class="form-label" for="comentario">Comentario de la devolución</label>
                    <textarea
                        class="form-control"
                        id="comentario"
                        name="comentario"
                        rows="2"
                        placeholder="Opcional: estado del material, observaciones, etc."
                    ><?= e($comentario) ?></textarea>
                </div>
                <button class="btn btn-primary" type="submit">Registrar devolución</button>
            </form>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Material</th>
                            <th>Prestado</th>
                            <th>Devuelto</th>
                            <th>Pendiente</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                            <?php $pendiente = (int) $item['cantidad'] - (int) $item['cantidad_devuelta']; ?>
                            <tr>
                                <td><?= e($item['material']) ?></td>
                                <td><?= (int) $item['cantidad'] ?> <?= e($item['unidad']) ?></td>
                                <td><?= (int) $item['cantidad_devuelta'] ?></td>
                                <td><?= $pendiente ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if (($prestamo['estado'] ?? '') === 'devuelto'): ?>
                <p class="text-success mb-0 mt-3">Todo el material de este préstamo fue devuelto.</p>
            <?php elseif (!can('gimnasio.devolver')): ?>
                <p class="text-muted mb-0 mt-3">No tienes permiso para registrar devoluciones.</p>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php if ($historial): ?>
    <div class="card mt-3">
        <div class="card-body">
            <h2 class="h5">Historial</h2>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Acción</th>
                            <th>Detalle</th>
                            <th>Usuario</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($historial as $ev): ?>
                            <tr>
                                <td><?= e(format_datetime($ev['created_at'] ?? null)) ?></td>
                                <td>
                                    <?php
                                    $accionLabel = match ((string) ($ev['accion'] ?? '')) {
                                        'devolucion' => 'Devolución',
                                        'edicion' => 'Edición',
                                        'eliminacion' => 'Eliminación',
                                        default => (string) ($ev['accion'] ?? '—'),
                                    };
                                    ?>
                                    <span class="badge <?= ($ev['accion'] ?? '') === 'devolucion' ? 'text-bg-warning' : 'text-bg-secondary' ?>">
                                        <?= e($accionLabel) ?>
                                    </span>
                                </td>
                                <td><?= e($ev['detalle'] ?? '—') ?></td>
                                <td><?= e($ev['usuario_nombre'] ?? '—') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php if ($canDevolver && $hayPendientes): ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const btn = document.getElementById('btnDevolverTodoGimnasio');
  if (!btn) return;
  btn.addEventListener('click', () => {
    document.querySelectorAll('.gimnasio-devolver-input').forEach((input) => {
      input.value = input.getAttribute('data-pendiente') || '0';
    });
  });
});
</script>
<?php endif; ?>
