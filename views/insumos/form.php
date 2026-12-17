<?php
/** @var array $insumo */
/** @var array $categorias */
/** @var array $errors */
/** @var string $action */
/** @var bool $isEdit */
?>
<div class="page-header">
    <div>
        <h1 class="h3 mb-1"><?= $isEdit ? 'Editar insumo' : 'Nuevo insumo' ?></h1>
        <p class="text-muted mb-0">Datos del consumible o material.</p>
    </div>
    <a class="btn btn-outline-secondary" href="/insumos">Volver</a>
</div>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <?php foreach ($errors as $error): ?>
            <div><?= e($error) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form method="post" action="<?= e($action) ?>">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="nombre">Nombre *</label>
                    <input class="form-control" type="text" id="nombre" name="nombre" required value="<?= e((string) $insumo['nombre']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="categoria_id">Categoría *</label>
                    <select class="form-select" id="categoria_id" name="categoria_id" required>
                        <option value="">Seleccionar...</option>
                        <?php foreach ($categorias as $cat): ?>
                            <option value="<?= (int) $cat['id'] ?>" <?= (int) $insumo['categoria_id'] === (int) $cat['id'] ? 'selected' : '' ?>>
                                <?= e($cat['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="marca">Marca</label>
                    <input class="form-control" type="text" id="marca" name="marca" value="<?= e((string) ($insumo['marca'] ?? '')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="unidad">Unidad</label>
                    <input class="form-control" type="text" id="unidad" name="unidad" value="<?= e((string) ($insumo['unidad'] ?? 'unidad')) ?>">
                </div>
                <?php if (!$isEdit): ?>
                    <div class="col-md-6">
                        <label class="form-label" for="stock">Stock inicial</label>
                        <input class="form-control" type="number" id="stock" name="stock" min="0" value="<?= (int) ($insumo['stock'] ?? 0) ?>">
                    </div>
                <?php endif; ?>
                <div class="col-md-6">
                    <label class="form-label" for="stock_minimo">Stock mínimo</label>
                    <input class="form-control" type="number" id="stock_minimo" name="stock_minimo" min="0" value="<?= (int) ($insumo['stock_minimo'] ?? 0) ?>">
                </div>
            </div>

            <?php if ($isEdit): ?>
                <p class="text-muted mt-3 mb-0">Stock actual: <strong><?= (int) $insumo['stock'] ?> <?= e($insumo['unidad']) ?></strong>.
                    Para modificarlo usa <a href="/insumos/ajustar?id=<?= (int) $insumo['id'] ?>">Ajustar stock</a>.</p>
            <?php endif; ?>

            <div class="d-flex gap-2 mt-4">
                <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Guardar cambios' : 'Crear insumo' ?></button>
                <?php if ($isEdit && can('insumos.eliminar')): ?>
                    <button
                        type="button"
                        class="btn btn-danger"
                        data-bs-toggle="modal"
                        data-bs-target="#confirmDeleteModal"
                        data-delete-form="delete-form"
                        data-delete-title="Eliminar insumo"
                        data-delete-message="¿Seguro que deseas eliminar el insumo «<?= e($insumo['nombre']) ?>»? Se borrará también su historial de movimientos."
                    >
                        Eliminar
                    </button>
                <?php endif; ?>
                <a class="btn btn-outline-secondary" href="/insumos">Cancelar</a>
            </div>
        </form>

        <?php if ($isEdit && can('insumos.eliminar')): ?>
            <form id="delete-form" method="post" action="/insumos/eliminar" class="d-none">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $insumo['id'] ?>">
            </form>
        <?php endif; ?>
    </div>
</div>
