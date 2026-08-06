<?php
/** @var array $insumo */
/** @var array $movimientos */
/** @var array $errors */
?>
<div class="page-header">
    <div>
        <h1 class="h3 mb-1">Ajustar stock</h1>
        <p class="text-muted mb-0"><?= e($insumo['nombre']) ?> · Actual: <?= (int) $insumo['stock'] ?> <?= e($insumo['unidad']) ?></p>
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

<div class="card mb-3">
    <div class="card-body">
        <form method="post" action="/insumos/ajustar?id=<?= (int) $insumo['id'] ?>">
            <input type="hidden" name="id" value="<?= (int) $insumo['id'] ?>">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="tipo">Tipo de movimiento *</label>
                    <select class="form-select" id="tipo" name="tipo" required>
                        <option value="entrada">Entrada (+)</option>
                        <option value="salida">Salida (−)</option>
                        <option value="ajuste">Ajuste (definir stock exacto)</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="cantidad">Cantidad *</label>
                    <input class="form-control" type="number" id="cantidad" name="cantidad" min="0" required value="1">
                    <div class="form-text">En ajuste, la cantidad es el stock final.</div>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="detalle">Detalle</label>
                    <input class="form-control" type="text" id="detalle" name="detalle" placeholder="Ej: compra, entrega a sala 2...">
                </div>
            </div>
            <div class="d-flex gap-2 mt-4">
                <button class="btn btn-primary" type="submit">Registrar movimiento</button>
                <a class="btn btn-outline-secondary" href="/insumos">Cancelar</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <h2 class="h5">Últimos movimientos</h2>
        <?php if (!$movimientos): ?>
            <p class="text-muted mb-0">No hay movimientos.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Tipo</th>
                            <th>Cantidad</th>
                            <th>Detalle</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($movimientos as $mov): ?>
                            <tr>
                                <td><?= e(date('d/m/Y H:i', strtotime($mov['created_at']))) ?></td>
                                <td><?= e($mov['tipo']) ?></td>
                                <td><?= (int) $mov['cantidad'] ?></td>
                                <td><?= e($mov['detalle'] ?? '') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
