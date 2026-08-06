<?php
/** @var array $insumo */
/** @var array $categorias */
/** @var array $errors */
/** @var string $action */
/** @var bool $isEdit */
?>
<div class="page-header">
    <div>
        <h1><?= $isEdit ? 'Editar insumo' : 'Nuevo insumo' ?></h1>
        <p>Datos del consumible o material.</p>
    </div>
    <a class="btn btn-secondary" href="/insumos">Volver</a>
</div>

<?php if ($errors): ?>
    <div class="alert alert-error">
        <?php foreach ($errors as $error): ?>
            <div><?= e($error) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="panel">
    <form method="post" action="<?= e($action) ?>">
        <div class="form-grid">
            <div>
                <label for="nombre">Nombre *</label>
                <input type="text" id="nombre" name="nombre" required value="<?= e((string) $insumo['nombre']) ?>">
            </div>
            <div>
                <label for="categoria_id">Categoría *</label>
                <select id="categoria_id" name="categoria_id" required>
                    <option value="">Seleccionar...</option>
                    <?php foreach ($categorias as $cat): ?>
                        <option value="<?= (int) $cat['id'] ?>" <?= (int) $insumo['categoria_id'] === (int) $cat['id'] ? 'selected' : '' ?>>
                            <?= e($cat['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="marca">Marca</label>
                <input type="text" id="marca" name="marca" value="<?= e((string) ($insumo['marca'] ?? '')) ?>">
            </div>
            <div>
                <label for="unidad">Unidad</label>
                <input type="text" id="unidad" name="unidad" value="<?= e((string) ($insumo['unidad'] ?? 'unidad')) ?>">
            </div>
            <?php if (!$isEdit): ?>
                <div>
                    <label for="stock">Stock inicial</label>
                    <input type="number" id="stock" name="stock" min="0" value="<?= (int) ($insumo['stock'] ?? 0) ?>">
                </div>
            <?php endif; ?>
            <div>
                <label for="stock_minimo">Stock mínimo</label>
                <input type="number" id="stock_minimo" name="stock_minimo" min="0" value="<?= (int) ($insumo['stock_minimo'] ?? 0) ?>">
            </div>
        </div>

        <?php if ($isEdit): ?>
            <p class="muted">Stock actual: <strong><?= (int) $insumo['stock'] ?> <?= e($insumo['unidad']) ?></strong>.
                Para modificarlo usá <a href="/insumos/ajustar?id=<?= (int) $insumo['id'] ?>">Ajustar stock</a>.</p>
        <?php endif; ?>

        <div class="form-actions">
            <button class="btn" type="submit"><?= $isEdit ? 'Guardar cambios' : 'Crear insumo' ?></button>
            <?php if ($isEdit): ?>
                <button class="btn btn-danger" form="delete-form" type="submit" onclick="return confirm('¿Eliminar este insumo?');">Eliminar</button>
            <?php endif; ?>
            <a class="btn btn-secondary" href="/insumos">Cancelar</a>
        </div>
    </form>

    <?php if ($isEdit): ?>
        <form id="delete-form" method="post" action="/insumos/eliminar">
            <input type="hidden" name="id" value="<?= (int) $insumo['id'] ?>">
        </form>
    <?php endif; ?>
</div>
