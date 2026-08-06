<?php
/** @var array $equipos */
/** @var string $appName */
/** @var string $orgName */
?>
<div class="no-print toolbar">
    <div class="container py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <strong><?= count($equipos) ?></strong> etiqueta(s) listas para imprimir
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-primary" onclick="window.print()">Imprimir</button>
            <a class="btn btn-outline-secondary" href="/etiquetas">Volver</a>
        </div>
    </div>
</div>

<div class="labels-sheet">
    <?php foreach ($equipos as $item): ?>
        <?php
        $nombre = trim(($item['marca'] ?? '') . ' ' . ($item['modelo'] ?? ''));
        $ubicacion = trim((string) ($item['ubicacion'] ?? ''));
        $qrValue = qr_url_inventario((string) $item['codigo']);
        ?>
        <div class="label-card">
            <div class="label-org"><?= e($orgName) ?></div>
            <div class="label-brand"><?= e($appName) ?></div>
            <div class="label-qr" aria-label="QR <?= e($item['codigo']) ?>">
                <?= qr_svg($qrValue, 96) ?>
            </div>
            <div class="label-code"><?= e($item['codigo']) ?></div>
            <div class="label-name"><?= e($nombre !== '' ? $nombre : $item['categoria']) ?></div>
            <div class="label-meta">
                <span><?= e($item['categoria']) ?></span>
                <?php if ($ubicacion !== ''): ?>
                    <span><?= e($ubicacion) ?></span>
                <?php endif; ?>
                <?php if (!empty($item['numero_serie'])): ?>
                    <span>S/N <?= e($item['numero_serie']) ?></span>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>
