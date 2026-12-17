<?php
/** @var array $items */
/** @var string $appName */
/** @var string $orgName */
/** @var string $tamano */
$orgName = trim((string) ($orgName ?? '')) ?: 'Liceo Experimental Umag';
$appName = trim((string) ($appName ?? '')) ?: 'Inventario IT';
$tamano = ($tamano ?? 'normal') === 'cable' ? 'cable' : 'normal';
$esCable = $tamano === 'cable';
$sheetClass = $esCable ? 'labels-sheet labels-sheet-xs' : 'labels-sheet labels-sheet-sm';
$cardClass = $esCable ? 'label-card label-card-xs' : 'label-card label-card-sm';
$tamanoLabel = $esCable ? 'mini (cables)' : 'pequeñas';
?>
<div class="no-print toolbar">
    <div class="container py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <strong><?= count($items) ?></strong> etiqueta(s) <?= e($tamanoLabel) ?> de audio listas para imprimir
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-primary" onclick="window.print()">Imprimir</button>
            <a class="btn btn-outline-secondary" href="/etiquetas/audio">Volver</a>
        </div>
    </div>
</div>

<div class="<?= e($sheetClass) ?>">
    <?php foreach ($items as $item): ?>
        <?php $nombre = trim(($item['marca'] ?? '') . ' ' . ($item['modelo'] ?? '')); ?>
        <div class="<?= e($cardClass) ?>">
            <?php if (!$esCable): ?>
                <div class="label-org">Liceo Experimental Umag</div>
                <div class="label-brand"><?= e($appName) ?></div>
            <?php endif; ?>
            <div class="label-code"><?= e($item['codigo']) ?></div>
            <div class="label-name"><?= e($nombre !== '' ? $nombre : $item['categoria']) ?></div>
            <?php if (!$esCable): ?>
                <div class="label-meta">
                    <span><?= e($item['categoria']) ?></span>
                </div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>
