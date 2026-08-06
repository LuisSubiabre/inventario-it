<?php
/** @var string $title */
/** @var string $appName */
/** @var string $content */
$orgName = $orgName ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> · <?= e($appName) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/public/css/app.css">
    <link rel="stylesheet" href="/public/css/consulta.css">
</head>
<body class="consulta-body d-flex flex-column min-vh-100">
    <header class="consulta-header">
        <div class="container py-3">
            <?php if ($orgName !== ''): ?>
                <div class="consulta-org"><?= e($orgName) ?></div>
            <?php endif; ?>
            <div class="consulta-app"><?= e($appName) ?></div>
        </div>
    </header>
    <main class="container py-4 flex-grow-1">
        <?= $content ?>
    </main>
    <footer class="consulta-footer">
        <div class="container py-3 text-center">
            Desarrollado por:
            <a href="https://github.com/LuisSubiabre" target="_blank" rel="noopener noreferrer">Luis Subiabre</a>
        </div>
    </footer>
</body>
</html>
