<?php
/** @var array $equipo */
/** @var array $movimientos */
?>
<div class="page-header">
    <div>
        <h1><?= e($equipo['codigo']) ?></h1>
        <p><?= e(trim(($equipo['marca'] ?? '') . ' ' . ($equipo['modelo'] ?? '')) ?: 'Detalle del equipo') ?></p>
    </div>
    <div class="actions">
        <a class="btn" href="/equipos/editar?id=<?= (int) $equipo['id'] ?>">Editar</a>
        <a class="btn btn-secondary" href="/equipos">Volver</a>
    </div>
</div>

<div class="panel">
    <dl class="detail-list">
        <dt>Categoría</dt>
        <dd><?= e($equipo['categoria']) ?></dd>
        <dt>Número de serie</dt>
        <dd><?= e($equipo['numero_serie'] ?? '—') ?></dd>
        <dt>Estado</dt>
        <dd><span class="badge badge-<?= e($equipo['estado']) ?>"><?= e(estado_label($equipo['estado'])) ?></span></dd>
        <dt>Asignado a</dt>
        <dd><?= e($equipo['asignado_a'] ?? '—') ?></dd>
        <dt>Ubicación</dt>
        <dd><?= e($equipo['ubicacion'] ?? '—') ?></dd>
        <dt>Notas</dt>
        <dd><?= nl2br(e($equipo['notas'] ?? '—')) ?></dd>
    </dl>

    <form method="post" action="/equipos/eliminar" onsubmit="return confirm('¿Eliminar este equipo?');" style="margin-top:1rem">
        <input type="hidden" name="id" value="<?= (int) $equipo['id'] ?>">
        <button class="btn btn-danger" type="submit">Eliminar equipo</button>
    </form>
</div>

<div class="panel">
    <h2>Historial de movimientos</h2>
    <?php if (!$movimientos): ?>
        <p class="empty">Sin movimientos registrados.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Tipo</th>
                        <th>Detalle</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($movimientos as $mov): ?>
                        <tr>
                            <td><?= e(date('d/m/Y H:i', strtotime($mov['created_at']))) ?></td>
                            <td><?= e($mov['tipo']) ?></td>
                            <td><?= e($mov['detalle'] ?? '') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
