<?php
/** @var array|null $item */
/** @var string|null $tipo */
/** @var string $codigoBuscado */
?>
<?php if (!$item): ?>
    <div class="consulta-card">
        <h1 class="h4 mb-2">Ítem no encontrado</h1>
        <?php if ($codigoBuscado !== ''): ?>
            <p class="text-muted mb-0">No hay registro con el código <strong><?= e($codigoBuscado) ?></strong>.</p>
        <?php else: ?>
            <p class="text-muted mb-0">Escanea un código QR de inventario o indica un código válido.</p>
        <?php endif; ?>
    </div>
<?php else: ?>
    <?php
    $nombre = trim(($item['marca'] ?? '') . ' ' . ($item['modelo'] ?? ''));
    $ubicacion = trim((string) ($item['ubicacion'] ?? ''));
    ?>
    <div class="consulta-card">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
            <div>
                <div class="consulta-code"><?= e($item['codigo']) ?></div>
                <div class="text-muted"><?= e($nombre !== '' ? $nombre : ($item['categoria'] ?? '')) ?></div>
            </div>
            <span class="badge <?= $tipo === 'audio' ? 'text-bg-info' : 'text-bg-primary' ?>">
                <?= e($tipo === 'audio' ? 'Audio' : 'Equipo IT') ?>
            </span>
        </div>

        <div class="consulta-ubicacion mb-3">
            <div class="consulta-ubicacion-label">Ubicación</div>
            <div class="consulta-ubicacion-value"><?= e($ubicacion !== '' ? $ubicacion : 'Sin ubicación asignada') ?></div>
        </div>

        <dl class="consulta-datos mb-0">
            <div>
                <dt>Categoría</dt>
                <dd><?= e($item['categoria'] ?? '—') ?></dd>
            </div>
            <div>
                <dt>Estado</dt>
                <dd><span class="badge <?= estado_badge_class((string) $item['estado']) ?>"><?= e(estado_label((string) $item['estado'])) ?></span></dd>
            </div>
            <div>
                <dt>Asignado a</dt>
                <dd><?= e($item['asignado_a'] ?? '—') ?></dd>
            </div>
            <div>
                <dt>Número de serie</dt>
                <dd><?= e($item['numero_serie'] ?? '—') ?></dd>
            </div>
            <?php if (!empty($item['notas'])): ?>
                <div class="consulta-notas">
                    <dt>Notas</dt>
                    <dd><?= nl2br(e((string) $item['notas'])) ?></dd>
                </div>
            <?php endif; ?>
        </dl>

        <?php if (is_logged_in()): ?>
            <div class="mt-3">
                <?php if ($tipo === 'audio'): ?>
                    <a class="btn btn-sm btn-outline-primary" href="/audio/ver?id=<?= (int) $item['id'] ?>">Abrir en el sistema</a>
                <?php else: ?>
                    <a class="btn btn-sm btn-outline-primary" href="/equipos/ver?id=<?= (int) $item['id'] ?>">Abrir en el sistema</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>
