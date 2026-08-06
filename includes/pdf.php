<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

function render_pdf(string $html, string $filename): never
{
    $options = new Options();
    $options->set('isRemoteEnabled', false);
    $options->set('defaultFont', 'DejaVu Sans');

    $dompdf = new Dompdf($options);
    $dompdf->loadHtml($html, 'UTF-8');
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();
    $dompdf->stream($filename, ['Attachment' => true]);
    exit;
}

function pdf_layout(string $title, string $bodyHtml): string
{
    $appName = (require __DIR__ . '/config.php')['app_name'];
    $generatedAt = date('d/m/Y H:i');
    $user = current_user();
    $userName = e($user['nombre'] ?? 'Sistema');

    return <<<HTML
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #222; }
    h1 { font-size: 18px; margin: 0 0 4px; }
    .meta { color: #666; margin-bottom: 16px; font-size: 11px; }
    table { width: 100%; border-collapse: collapse; margin-top: 8px; }
    th, td { border: 1px solid #ccc; padding: 6px 8px; text-align: left; vertical-align: top; }
    th { background: #f1f3f5; font-size: 11px; }
    .badge { display: inline-block; padding: 2px 6px; border-radius: 4px; background: #e9ecef; }
    .section { margin-top: 18px; }
  </style>
</head>
<body>
  <h1>{$title}</h1>
  <div class="meta">{$appName} · Generado el {$generatedAt} · Por {$userName}</div>
  {$bodyHtml}
</body>
</html>
HTML;
}
