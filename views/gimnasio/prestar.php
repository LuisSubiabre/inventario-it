<?php
/** @var array $materiales */
/** @var array $form */
/** @var array $errors */
?>
<div class="page-header">
    <div>
        <h1 class="h3 mb-1">Nuevo préstamo</h1>
        <p class="text-muted mb-0">Registra qué material se entrega a un funcionario.</p>
    </div>
    <a class="btn btn-outline-secondary" href="/gimnasio">Volver</a>
</div>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <?php foreach ($errors as $error): ?>
            <div><?= e($error) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if (!$materiales): ?>
    <div class="alert alert-warning">
        No hay materiales activos.
        <?php if (can('gimnasio.materiales')): ?>
            <a href="/gimnasio/materiales">Crea materiales</a> antes de prestar.
        <?php endif; ?>
    </div>
<?php else: ?>
    <form method="post" class="card">
        <?= csrf_field() ?>
        <div class="card-body">
            <div class="row g-3 mb-4">
                <div class="col-md-5">
                    <label class="form-label" for="funcionario_nombre">Funcionario *</label>
                    <input class="form-control" type="text" id="funcionario_nombre" name="funcionario_nombre" required value="<?= e($form['funcionario_nombre']) ?>" placeholder="Nombre completo">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="funcionario_rut">RUT</label>
                    <input class="form-control" type="text" id="funcionario_rut" name="funcionario_rut" value="<?= e($form['funcionario_rut']) ?>" placeholder="12.345.678-9">
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="fecha">Fecha *</label>
                    <input
                        class="form-control"
                        type="date"
                        id="fecha"
                        name="fecha"
                        required
                        value="<?= e((string) ($form['fecha'] ?? now_app('Y-m-d'))) ?>"
                    >
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="hora">Hora *</label>
                    <input
                        class="form-control"
                        type="time"
                        id="hora"
                        name="hora"
                        required
                        value="<?= e((string) ($form['hora'] ?? now_app('H:i'))) ?>"
                    >
                    <div class="form-text">Punta Arenas</div>
                </div>
                <div class="col-12">
                    <label class="form-label" for="notas">Notas</label>
                    <textarea class="form-control" id="notas" name="notas" rows="2"><?= e($form['notas']) ?></textarea>
                </div>
            </div>

            <h2 class="h6 mb-3">Material a prestar</h2>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Material</th>
                            <th>Stock disponible</th>
                            <th style="width:140px">Cantidad</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($materiales as $m): ?>
                            <?php $mid = (int) $m['id']; ?>
                            <tr>
                                <td>
                                    <strong><?= e($m['nombre']) ?></strong>
                                    <?php if (!empty($m['notas'])): ?>
                                        <div class="small text-muted"><?= e($m['notas']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><?= (int) $m['stock'] ?> <?= e($m['unidad']) ?></td>
                                <td>
                                    <input
                                        class="form-control"
                                        type="number"
                                        name="cantidad[<?= $mid ?>]"
                                        min="0"
                                        max="<?= (int) $m['stock'] ?>"
                                        value="<?= e((string) ($form['cantidades'][$mid] ?? '')) ?>"
                                        placeholder="0"
                                        <?= (int) $m['stock'] === 0 ? 'disabled' : '' ?>
                                    >
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="d-flex gap-2 mt-3">
                <button class="btn btn-primary" type="submit">Registrar préstamo</button>
                <a class="btn btn-outline-secondary" href="/gimnasio">Cancelar</a>
            </div>
        </div>
    </form>
<?php endif; ?>
