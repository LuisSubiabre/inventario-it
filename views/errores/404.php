<?php
/** @var string $rutaPedida */
$conSesion = is_logged_in();
$tema = tema_actual();
?>
<div class="error-page<?= $conSesion ? '' : ' card auth-card' ?>">
    <div class="error-art" aria-hidden="true">
        <?= tema_ilustracion($tema, 'preserveAspectRatio="xMidYMid slice"') ?>
        <span class="error-code">404</span>
    </div>
    <div class="error-body">
        <h1 class="h4 fw-bold mb-2">No encontramos esta página</h1>
        <p class="text-body-secondary mb-3">
            Puede que el enlace esté mal escrito o que la página ya no exista.
        </p>
        <p class="error-ruta mb-4"><code><?= e($rutaPedida) ?></code></p>
        <div class="d-flex flex-wrap gap-2 justify-content-center">
            <a class="btn btn-primary" href="/">
                <i class="bi bi-house" aria-hidden="true"></i> <?= $conSesion ? 'Ir al inicio' : 'Ir al ingreso' ?>
            </a>
            <button type="button" class="btn btn-outline-secondary" onclick="history.length > 1 ? history.back() : location.assign('/')">
                <i class="bi bi-arrow-left" aria-hidden="true"></i> Volver
            </button>
        </div>
        <?php if ($conSesion): ?>
            <p class="small text-body-secondary mt-4 mb-0">
                ¿Buscabas un equipo? Usa el buscador de
                <a href="/equipos/">Equipos</a> o <a href="/audio/">Audio</a>.
            </p>
        <?php endif; ?>
    </div>
</div>
