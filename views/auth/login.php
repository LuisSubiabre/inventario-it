<?php
/** @var array $errors */
/** @var string $usuario */
?>
<div class="card shadow-sm">
    <div class="card-body p-4">
        <h2 class="h4 mb-1">Iniciar sesión</h2>
        <p class="text-muted mb-3">Accede al inventario de equipo informático.</p>

        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $error): ?>
                    <div><?= e($error) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" action="/login">
            <div class="mb-3">
                <label class="form-label" for="usuario">Usuario</label>
                <input class="form-control" type="text" id="usuario" name="usuario" required autofocus value="<?= e($usuario) ?>" autocomplete="username">
            </div>
            <div class="mb-3">
                <label class="form-label" for="password">Contraseña</label>
                <input class="form-control" type="password" id="password" name="password" required autocomplete="current-password">
            </div>
            <button class="btn btn-primary w-100" type="submit">Entrar</button>
        </form>
    </div>
</div>
