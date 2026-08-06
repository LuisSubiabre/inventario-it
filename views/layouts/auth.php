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
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/public/css/app.css">
</head>
<body class="bg-light">
    <div class="container min-vh-100 d-flex flex-column justify-content-center py-4">
        <div class="row justify-content-center w-100">
            <div class="col-12 col-sm-10 col-md-6 col-lg-4">
                <h1 class="h3 text-center mb-4"><?= e($appName) ?></h1>

                <?php if ($flash): ?>
                    <div class="alert alert-<?= flash_bootstrap_class($flash['type']) ?>" role="alert">
                        <?= e($flash['message']) ?>
                    </div>
                <?php endif; ?>

                <?= $content ?>

                <p class="text-center text-muted small mt-4 mb-0">
                    Desarrollado por:
                    <a href="https://github.com/LuisSubiabre" target="_blank" rel="noopener noreferrer" class="link-secondary">Luis Subiabre</a>
                </p>
            </div>
        </div>
    </div>
</body>
</html>
