<?php
/** @var string $title */
/** @var string $appName */
/** @var string $content */
$flash = flash_get();
?>
<!DOCTYPE html>
<html lang="es" <?= tema_atributos_html() ?>>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> · <?= e($appName) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/public/css/app.css?v=3">
</head>
<body class="auth-body">
    <div class="container min-vh-100 d-flex flex-column justify-content-center py-4">
        <div class="row justify-content-center w-100">
            <div class="col-12 col-sm-9 col-md-6 col-lg-5 col-xl-4">
                <div class="auth-brand">
                    <span class="app-brand-mark"><i class="bi bi-box-seam-fill" aria-hidden="true"></i></span>
                    <div>
                        <h1 class="auth-brand-name"><?= e($appName) ?></h1>
                        <?php if (!empty($orgName)): ?>
                            <div class="auth-brand-org"><?= e($orgName) ?></div>
                        <?php endif; ?>
                    </div>
                </div>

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
