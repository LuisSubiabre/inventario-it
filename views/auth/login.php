<?php
/** @var array $errors */
/** @var string $usuario */
?>
<div class="card auth-card">
    <div class="card-body p-4 p-sm-5">
        <h2 class="h4 fw-bold mb-1">Iniciar sesión</h2>
        <p class="text-body-secondary mb-4">Ingresa con tu cuenta para acceder al inventario.</p>

        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $error): ?>
                    <div><?= e($error) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" action="/login">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label" for="usuario">Usuario</label>
                <div class="input-icon">
                    <i class="bi bi-person" aria-hidden="true"></i>
                    <input class="form-control form-control-lg" type="text" id="usuario" name="usuario" required autofocus value="<?= e($usuario) ?>" autocomplete="username">
                </div>
            </div>
            <div class="mb-4">
                <label class="form-label" for="password">Contraseña</label>
                <div class="input-icon">
                    <i class="bi bi-lock" aria-hidden="true"></i>
                    <input class="form-control form-control-lg" type="password" id="password" name="password" required autocomplete="current-password">
                </div>
            </div>
            <button class="btn btn-primary btn-lg w-100" type="submit">
                Entrar <i class="bi bi-arrow-right" aria-hidden="true"></i>
            </button>
        </form>
    </div>
</div>
