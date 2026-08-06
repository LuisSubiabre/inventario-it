<?php
/** @var array $errors */
/** @var string $usuario */
?>
<div class="login-card">
    <h1>Iniciar sesión</h1>
    <p class="muted">Accedé al inventario de equipo informático.</p>

    <?php if ($errors): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $error): ?>
                <div><?= e($error) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="post" action="/login" class="login-form">
        <div>
            <label for="usuario">Usuario</label>
            <input type="text" id="usuario" name="usuario" required autofocus value="<?= e($usuario) ?>" autocomplete="username">
        </div>
        <div>
            <label for="password">Contraseña</label>
            <input type="password" id="password" name="password" required autocomplete="current-password">
        </div>
        <button class="btn" type="submit" style="width:100%">Entrar</button>
    </form>
</div>
