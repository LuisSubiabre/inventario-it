<?php
/** @var array $prestamo */
/** @var array $materiales */
/** @var array $itemsByMaterial */
/** @var array $form */
/** @var array $errors */
?>
<div class="page-header">
    <div>
        <h1 class="h3 mb-1">Editar préstamo</h1>
        <p class="text-muted mb-0">
            Ajusta cantidades o datos. El stock se recalcula solo.
            No puedes dejar una cantidad menor a lo ya devuelto.
        </p>
    </div>
    <a class="btn btn-outline-secondary" href="/gimnasio/ver?id=<?= (int) $prestamo['id'] ?>">Volver</a>
</div>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <?php foreach ($errors as $error): ?>
            <div><?= e($error) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<form method="post" class="card">
    <?= csrf_field() ?>
    <div class="card-body">
        <div class="row g-3 mb-4">
            <div class="col-md-5">
                <label class="form-label" for="funcionario_nombre">Funcionario *</label>
                <input class="form-control" type="text" id="funcionario_nombre" name="funcionario_nombre" required value="<?= e($form['funcionario_nombre']) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="funcionario_rut">RUT</label>
                <input class="form-control" type="text" id="funcionario_rut" name="funcionario_rut" value="<?= e($form['funcionario_rut']) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label" for="fecha">Fecha *</label>
                <input class="form-control" type="date" id="fecha" name="fecha" required value="<?= e($form['fecha']) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label" for="hora">Hora *</label>
                <input class="form-control" type="time" id="hora" name="hora" required value="<?= e($form['hora']) ?>">
            </div>
            <div class="col-12">
                <label class="form-label" for="notas">Notas</label>
                <textarea class="form-control" id="notas" name="notas" rows="2"><?= e($form['notas']) ?></textarea>
            </div>
        </div>

        <h2 class="h6 mb-3">Cantidades</h2>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Material</th>
                        <th>Stock bodega</th>
                        <th>Ya devuelto</th>
                        <th style="width:140px">Cantidad prestada</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($materiales as $m): ?>
                        <?php
                        $mid = (int) $m['id'];
                        $item = $itemsByMaterial[$mid] ?? null;
                        $devuelta = $item ? (int) $item['cantidad_devuelta'] : 0;
                        $min = $devuelta;
                        ?>
                        <tr>
                            <td>
                                <strong><?= e($m['nombre']) ?></strong>
                                <?php if (!empty($m['notas'])): ?>
                                    <div class="small text-muted"><?= e($m['notas']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td><?= (int) $m['stock'] ?> <?= e($m['unidad']) ?></td>
                            <td><?= $devuelta ?></td>
                            <td>
                                <input
                                    class="form-control"
                                    type="number"
                                    name="cantidad[<?= $mid ?>]"
                                    min="<?= $min ?>"
                                    value="<?= (int) ($form['cantidades'][$mid] ?? 0) ?>"
                                >
                                <?php if ($min > 0): ?>
                                    <div class="form-text">Mín. <?= $min ?> (ya devuelto)</div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="d-flex gap-2 mt-3">
            <button class="btn btn-primary" type="submit">Guardar cambios</button>
            <a class="btn btn-outline-secondary" href="/gimnasio/ver?id=<?= (int) $prestamo['id'] ?>">Cancelar</a>
        </div>
    </div>
</form>
