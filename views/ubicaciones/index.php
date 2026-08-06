<?php
/** @var array $ubicaciones */
/** @var array $errors */
?>
<div class="page-header">
    <div>
        <h1>Ubicaciones</h1>
        <p>Oficinas, salas y depósitos donde se encuentran los equipos.</p>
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
    <h2>Nueva ubicación</h2>
    <form method="post" class="form-grid">
        <input type="hidden" name="action" value="create">
        <div>
            <label for="nombre">Nombre</label>
            <input type="text" id="nombre" name="nombre" required>
        </div>
        <div class="form-actions" style="align-self:end">
            <button class="btn" type="submit">Agregar</button>
        </div>
    </form>
</div>

<div class="panel">
    <h2>Listado</h2>
    <?php if (!$ubicaciones): ?>
        <p class="empty">No hay ubicaciones.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ubicaciones as $ubi): ?>
                        <tr>
                            <td>
                                <form method="post" class="actions" style="align-items:center">
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="id" value="<?= (int) $ubi['id'] ?>">
                                    <input type="text" name="nombre" value="<?= e($ubi['nombre']) ?>" required style="min-width:200px">
                                    <button class="btn btn-sm" type="submit">Guardar</button>
                                </form>
                            </td>
                            <td>
                                <form method="post" onsubmit="return confirm('¿Eliminar ubicación?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $ubi['id'] ?>">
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
