<?php
/** @var array $items */
/** @var string $appName */
/** @var string $orgName */
$orgName = trim((string) ($orgName ?? '')) ?: 'Liceo Experimental Umag';
$appName = trim((string) ($appName ?? '')) ?: 'Inventario IT';
?>
<div class="no-print toolbar">
    <div class="container py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <strong><?= count($items) ?></strong> etiqueta(s) pequeñas de audio listas para imprimir
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-primary" onclick="window.print()">Imprimir</button>
            <a class="btn btn-outline-secondary" href="/etiquetas/audio">Volver</a>
        </div>
    </div>
</div>

<div class="labels-sheet labels-sheet-sm">
    <?php foreach ($items as $item): ?>
        <?php $nombre = trim(($item['marca'] ?? '') . ' ' . ($item['modelo'] ?? '')); ?>
        <div class="label-card label-card-sm">
            <div class="label-org">Liceo Experimental Umag</div>
            <div class="label-brand"><?= e($appName) ?></div>
            <div class="label-code"><?= e($item['codigo']) ?></div>
            <div class="label-name"><?= e($nombre !== '' ? $nombre : $item['categoria']) ?></div>
            <div class="label-meta">
                <span><?= e($item['categoria']) ?></span>
            </div>
        </div>
    <?php endforeach; ?>
</div>
