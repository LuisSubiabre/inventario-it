<?php
/** @var string $actual */
?>
<div class="page-header">
    <div>
        <h1 class="h3 mb-1">Configuración</h1>
        <p class="text-body-secondary mb-0">Preferencias de tu cuenta.</p>
    </div>
</div>

<h2 class="h5 fw-semibold mb-1">Tema</h2>
<p class="text-body-secondary mb-3">Se guarda en tu cuenta: lo verás en cualquier equipo.</p>

<form method="post" action="/configuracion/" class="tema-grid">
    <?= csrf_field() ?>
    <?php foreach (temas_disponibles() as $clave => $tema): ?>
        <?php $enUso = $clave === $actual; ?>
        <button type="submit" name="tema" value="<?= e($clave) ?>" class="tema-opcion" aria-pressed="<?= $enUso ? 'true' : 'false' ?>">
            <span class="tema-preview" data-tema="<?= e($clave) ?>">
                <?= tema_ilustracion($clave, 'preserveAspectRatio="xMidYMid slice"') ?>
                <span class="tema-preview-muestras" aria-hidden="true">
                    <span style="background: var(--coiron)"></span>
                    <span style="background: var(--acento-800)"></span>
                    <span style="background: var(--acento-100)"></span>
                </span>
            </span>
            <span class="tema-info">
                <span>
                    <span class="tema-nombre"><?= e($tema['nombre']) ?></span>
                    <span class="tema-descripcion"><?= e($tema['descripcion']) ?></span>
                </span>
                <?php if ($enUso): ?>
                    <span class="tema-en-uso"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> En uso</span>
                <?php endif; ?>
            </span>
        </button>
    <?php endforeach; ?>
</form>
