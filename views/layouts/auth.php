<?php
/** @var string $title */
/** @var string $appName */
/** @var string $content */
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
<body class="auth-body">
    <main class="auth-wrap">
        <div class="auth-brand"><?= e($appName) ?></div>

        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>">
                <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>

        <?= $content ?>
    </main>
</body>
</html>
