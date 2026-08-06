<?php
/** @var array $categorias */
/** @var array $errors */
?>
<div class="page-header">
    <div>
        <h1>Categorías</h1>
        <p>Clasificación de equipos e insumos.</p>
    </div>
</div>

<?php if ($errors): ?>
    <div class="alert alert-error">
        <?php foreach ($errors as $error): ?>
            <div><?= e($error) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="panel">
    <h2>Nueva categoría</h2>
    <form method="post" class="form-grid">
        <input type="hidden" name="action" value="create">
        <div>
            <label for="nombre">Nombre</label>
            <input type="text" id="nombre" name="nombre" required>
        </div>
        <div>
            <label for="tipo">Tipo</label>
            <select id="tipo" name="tipo" required>
                <option value="equipo">Equipo</option>
                <option value="insumo">Insumo</option>
            </select>
        </div>
        <div class="form-actions" style="align-self:end">
            <button class="btn" type="submit">Agregar</button>
        </div>
    </form>
</div>

<div class="panel">
    <h2>Listado</h2>
    <?php if (!$categorias): ?>
        <p class="empty">No hay categorías.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Tipo</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categorias as $cat): ?>
                        <tr>
                            <td>
                                <form method="post" class="actions" style="align-items:center">
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="id" value="<?= (int) $cat['id'] ?>">
                                    <input type="text" name="nombre" value="<?= e($cat['nombre']) ?>" required style="min-width:160px">
                                    <select name="tipo">
                                        <option value="equipo" <?= $cat['tipo'] === 'equipo' ? 'selected' : '' ?>>Equipo</option>
                                        <option value="insumo" <?= $cat['tipo'] === 'insumo' ? 'selected' : '' ?>>Insumo</option>
                                    </select>
                                    <button class="btn btn-sm" type="submit">Guardar</button>
                                </form>
                            </td>
                            <td><?= e(ucfirst($cat['tipo'])) ?></td>
                            <td>
                                <form method="post" onsubmit="return confirm('¿Eliminar categoría?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $cat['id'] ?>">
                                    <button class="btn btn-sm btn-danger" type="submit">Eliminar</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
