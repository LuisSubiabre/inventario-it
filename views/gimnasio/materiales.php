<?php
/** @var array $materiales */
/** @var array $errors */
$totalStock = 0;
$activos = 0;
foreach ($materiales as $m) {
    $totalStock += (int) $m['stock'];
    if ((int) $m['activo'] === 1) {
        $activos++;
    }
}
?>
<div class="page-header">
    <div>
        <h1 class="h3 mb-1">Materiales de gimnasio</h1>
        <p class="text-muted mb-0">Catálogo y stock disponible para préstamos.</p>
    </div>
    <a class="btn btn-outline-secondary" href="/gimnasio">Volver a préstamos</a>
</div>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <?php foreach ($errors as $error): ?>
            <div><?= e($error) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-4">
        <div class="gym-stat">
            <div class="gym-stat-label">Materiales</div>
            <div class="gym-stat-value"><?= count($materiales) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-4">
        <div class="gym-stat">
            <div class="gym-stat-label">Activos</div>
            <div class="gym-stat-value"><?= (int) $activos ?></div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="gym-stat">
            <div class="gym-stat-label">Unidades en stock</div>
            <div class="gym-stat-value"><?= (int) $totalStock ?></div>
        </div>
    </div>
</div>

<div class="card gym-create-card mb-4">
    <div class="card-body">
        <h2 class="h6 mb-3">Agregar material</h2>
        <form method="post" class="row g-3 align-items-end">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create">
            <div class="col-md-4">
                <label class="form-label" for="nombre">Nombre *</label>
                <input class="form-control" type="text" id="nombre" name="nombre" required placeholder="Ej: Petos">
            </div>
            <div class="col-md-2">
                <label class="form-label" for="stock">Stock inicial</label>
                <input class="form-control" type="number" id="stock" name="stock" min="0" value="0">
            </div>
            <div class="col-md-2">
                <label class="form-label" for="unidad">Unidad</label>
                <input class="form-control" type="text" id="unidad" name="unidad" value="unidad">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="notas">Notas</label>
                <input class="form-control" type="text" id="notas" name="notas" placeholder="Opcional">
            </div>
            <div class="col-md-1">
                <button class="btn btn-primary w-100" type="submit">Crear</button>
            </div>
        </form>
    </div>
</div>

<?php if (!$materiales): ?>
    <div class="card">
        <div class="card-body text-center text-muted py-5">
            Aún no hay materiales. Crea el primero arriba (petos, balones, conos…).
        </div>
    </div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($materiales as $m): ?>
            <?php
            $activo = (int) $m['activo'] === 1;
            $stock = (int) $m['stock'];
            $stockClass = $stock === 0 ? 'is-empty' : ($stock <= 5 ? 'is-low' : 'is-ok');
            ?>
            <div class="col-md-6 col-xl-4">
                <article class="gym-material-card <?= $activo ? '' : 'is-inactive' ?>">
                    <div class="gym-material-top">
                        <div class="gym-material-info">
                            <h3 class="gym-material-title"><?= e($m['nombre']) ?></h3>
                            <?php if (!empty($m['notas'])): ?>
                                <p class="gym-material-notes"><?= e($m['notas']) ?></p>
                            <?php else: ?>
                                <p class="gym-material-notes text-muted">Sin notas</p>
                            <?php endif; ?>
                            <span class="badge <?= $activo ? 'text-bg-success' : 'text-bg-secondary' ?>">
                                <?= $activo ? 'Activo' : 'Inactivo' ?>
                            </span>
                        </div>
                        <div class="gym-material-stock <?= e($stockClass) ?>">
                            <span class="gym-material-stock-num"><?= $stock ?></span>
                            <span class="gym-material-stock-unit"><?= e($m['unidad']) ?></span>
                        </div>
                    </div>

                    <details class="gym-material-edit">
                        <summary>Editar</summary>
                        <form method="post" class="gym-material-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                            <div class="row g-2">
                                <div class="col-12">
                                    <label class="form-label small mb-1">Nombre</label>
                                    <input class="form-control form-control-sm" type="text" name="nombre" required value="<?= e($m['nombre']) ?>">
                                </div>
                                <div class="col-6">
                                    <label class="form-label small mb-1">Stock</label>
                                    <input class="form-control form-control-sm" type="number" name="stock" min="0" value="<?= $stock ?>">
                                </div>
                                <div class="col-6">
                                    <label class="form-label small mb-1">Unidad</label>
                                    <input class="form-control form-control-sm" type="text" name="unidad" value="<?= e($m['unidad']) ?>">
                                </div>
                                <div class="col-12">
                                    <label class="form-label small mb-1">Estado</label>
                                    <select class="form-select form-select-sm" name="activo">
                                        <option value="1" <?= $activo ? 'selected' : '' ?>>Activo</option>
                                        <option value="0" <?= !$activo ? 'selected' : '' ?>>Inactivo</option>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small mb-1">Notas</label>
                                    <input class="form-control form-control-sm" type="text" name="notas" value="<?= e((string) ($m['notas'] ?? '')) ?>">
                                </div>
                                <div class="col-12 d-flex gap-2 mt-1">
                                    <button class="btn btn-sm btn-primary" type="submit">Guardar</button>
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-danger"
                                        data-bs-toggle="modal"
                                        data-bs-target="#confirmDeleteModal"
                                        data-delete-form="deleteMaterial<?= (int) $m['id'] ?>"
                                        data-delete-title="Eliminar material"
                                        data-delete-message="¿Eliminar «<?= e($m['nombre']) ?>»? Solo si no tiene préstamos asociados."
                                    >Eliminar</button>
                                </div>
                            </div>
                        </form>
                        <form method="post" class="d-none" id="deleteMaterial<?= (int) $m['id'] ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                        </form>
                    </details>
                </article>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
