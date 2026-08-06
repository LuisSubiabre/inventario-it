<?php
/** @var string $title */
/** @var string $appName */
/** @var string $content */
/** @var array|null $currentUser */
$flash = flash_get();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> · <?= e($appName) ?></title>
    <link rel="stylesheet" href="/public/css/app.css">
</head>
<body>
    <header class="topbar">
        <div class="container topbar-inner">
            <a class="brand" href="/"><?= e($appName) ?></a>
            <nav class="nav">
                <a class="<?= nav_active('/') ?>" href="/">Inicio</a>
                <a class="<?= nav_active('/equipos') ?>" href="/equipos">Equipos</a>
                <a class="<?= nav_active('/insumos') ?>" href="/insumos">Insumos</a>
                <a class="<?= nav_active('/categorias') ?>" href="/categorias">Categorías</a>
                <a class="<?= nav_active('/ubicaciones') ?>" href="/ubicaciones">Ubicaciones</a>
            </nav>
            <?php if ($currentUser): ?>
                <div class="user-menu">
                    <span class="user-name"><?= e($currentUser['nombre']) ?></span>
                    <a class="btn btn-sm btn-secondary" href="/logout">Salir</a>
                </div>
            <?php endif; ?>
        </div>
    </header>

    <main class="container">
        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>">
                <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>

        <?= $content ?>
    </main>

    <footer class="footer">
        <div class="container">Inventario de equipo informático</div>
    </footer>
</body>
</html>
