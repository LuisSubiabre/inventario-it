<?php
/** @var array $insumo */
/** @var array $movimientos */
/** @var array $errors */
?>
<div class="page-header">
    <div>
        <h1>Ajustar stock</h1>
        <p><?= e($insumo['nombre']) ?> · Actual: <?= (int) $insumo['stock'] ?> <?= e($insumo['unidad']) ?></p>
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
    <form method="post" action="/insumos/ajustar?id=<?= (int) $insumo['id'] ?>">
        <input type="hidden" name="id" value="<?= (int) $insumo['id'] ?>">
        <div class="form-grid">
            <div>
                <label for="tipo">Tipo de movimiento *</label>
                <select id="tipo" name="tipo" required>
                    <option value="entrada">Entrada (+)</option>
                    <option value="salida">Salida (−)</option>
                    <option value="ajuste">Ajuste (definir stock exacto)</option>
                </select>
            </div>
            <div>
                <label for="cantidad">Cantidad *</label>
                <input type="number" id="cantidad" name="cantidad" min="0" required value="1">
                <p class="muted" style="margin:0.35rem 0 0;font-size:0.85rem">En ajuste, la cantidad es el stock final.</p>
            </div>
            <div>
                <label for="detalle">Detalle</label>
                <input type="text" id="detalle" name="detalle" placeholder="Ej: Compra, entrega a sala 2...">
            </div>
        </div>
        <div class="form-actions">
            <button class="btn" type="submit">Registrar movimiento</button>
            <a class="btn btn-secondary" href="/insumos">Cancelar</a>
        </div>
    </form>
</div>

<div class="panel">
    <h2>Últimos movimientos</h2>
    <?php if (!$movimientos): ?>
        <p class="empty">Sin movimientos.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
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
