<?php

declare(strict_types=1);

/*
 * Temas de la app (los mismos de liceo-app).
 * Los colores están en public/css/app.css, bajo [data-tema='...'].
 */

const TEMA_PREDETERMINADO = 'magallanes';

/** @return array<string, array{nombre: string, descripcion: string, oscuro: bool}> */
function temas_disponibles(): array
{
    return [
        'magallanes' => ['nombre' => 'Magallanes', 'descripcion' => 'El tema original', 'oscuro' => false],
        'marte' => ['nombre' => 'Marte', 'descripcion' => 'Rojo y polvo de óxido', 'oscuro' => false],
        'saturno' => ['nombre' => 'Saturno', 'descripcion' => 'Dorado como sus anillos', 'oscuro' => false],
        'neptuno' => ['nombre' => 'Neptuno', 'descripcion' => 'Azul profundo', 'oscuro' => false],
        'galaxia' => ['nombre' => 'Galaxia', 'descripcion' => 'Violeta y rosado', 'oscuro' => false],
        'agujero-negro' => ['nombre' => 'Agujero negro', 'descripcion' => 'Modo oscuro', 'oscuro' => true],
    ];
}

function tema_valido(mixed $tema): bool
{
    return is_string($tema) && array_key_exists($tema, temas_disponibles());
}

/**
 * Tema de quien usa la app. Con sesión, el de su cuenta; sin sesión (login),
 * el último usado en este equipo, que se recuerda en una cookie.
 */
function tema_actual(): string
{
    // Con sesión manda la cuenta (aunque no haya elegido tema): la cookie es solo para el login
    $tema = isset($_SESSION['user_id']) ? ($_SESSION['user_tema'] ?? null) : ($_COOKIE['tema'] ?? null);

    return tema_valido($tema) ? $tema : TEMA_PREDETERMINADO;
}

function tema_es_oscuro(string $tema): bool
{
    return temas_disponibles()[$tema]['oscuro'] ?? false;
}

/** Recuerda el tema en este equipo para mostrarlo también en el login. */
function tema_recordar_en_equipo(string $tema): void
{
    setcookie('tema', $tema, [
        'expires' => time() + 60 * 60 * 24 * 365,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
}

/** Atributos del <html> para aplicar el tema. */
function tema_atributos_html(): string
{
    $tema = tema_actual();

    return 'data-tema="' . e($tema) . '"' . (tema_es_oscuro($tema) ? ' data-bs-theme="dark"' : '');
}

/** Ilustración SVG de cada tema (portada de liceo-app). */
function tema_ilustracion(string $tema, string $atributos = ''): string
{
    if ($tema === 'magallanes') {
        return '<svg viewBox="0 0 240 130" ' . $atributos . ' aria-hidden="true">'
            . '<path fill="#12405f" d="M0 130V74l26-22 18 12 30-44 16 22 12-10 26 40 22-24 18 14 28-36 20 26 24-12v90Z" />'
            . '<path fill="#0f3650" d="M0 130v-26l40-18 36 14 44-26 38 24 34-12 48 22v22Z" />'
            . '</svg>';
    }

    $svg = '<svg viewBox="0 0 240 190" ' . $atributos . ' aria-hidden="true">';
    $estrellas = [[14, 30], [38, 92], [52, 22], [80, 168], [98, 14], [24, 150], [130, 178], [176, 20], [206, 168], [226, 48], [222, 120], [84, 44], [10, 112], [160, 160]];
    foreach ($estrellas as $i => [$x, $y]) {
        $svg .= sprintf('<circle cx="%d" cy="%d" r="%s" fill="#fff" opacity="%s" />', $x, $y, 0.7 + $i % 3 * 0.4, 0.4 + $i % 4 * 0.15);
    }

    $svg .= match ($tema) {
        'marte' => '<g transform="translate(150 95)">'
            . '<circle r="48" fill="#d9663c" />'
            . '<path fill="#ffe3d3" d="M-9.7 -47A48 48 0 0 0 -26.5 -40H26.5A48 48 0 0 0 9.7 -47Z" />'
            . '<path fill="#b94c27" d="M-46 -8c16-10 28 4 44-2s20-14 34-8c-6 14-22 12-34 18s-30 10-44-8Z" />'
            . '<circle cx="-14" cy="24" r="8" fill="#b94c27" /><circle cx="10" cy="30" r="4" fill="#b94c27" /><circle cx="-24" cy="-22" r="5" fill="#b94c27" />'
            . '<path fill="#000" opacity=".22" d="M0 -48A48 48 0 0 1 0 48A60 60 0 0 0 0 -48Z" />'
            . '</g><circle cx="62" cy="62" r="6" fill="#a98a7d" />',
        'saturno' => '<g transform="translate(120 95) rotate(-16)" fill="none">'
            . '<path stroke="#b58b45" stroke-width="9" d="M-84 0A84 20 0 0 1 84 0" />'
            . '<circle r="42" fill="#e3b562" />'
            . '<path fill="#cf9c48" d="M-35.8 -22A42 42 0 0 0 -40.2 -12H40.2A42 42 0 0 0 35.8 -22Z" />'
            . '<path fill="#f0cd86" d="M-42.0 -2A42 42 0 0 0 -41.6 6H41.6A42 42 0 0 0 42.0 -2Z" />'
            . '<path fill="#cf9c48" d="M-37.9 18A42 42 0 0 0 -32.2 27H32.2A42 42 0 0 0 37.9 18Z" />'
            . '<path fill="#000" opacity=".22" d="M0 -42A42 42 0 0 1 0 42A52 52 0 0 0 0 -42Z" />'
            . '<path stroke="#f0d9a6" stroke-width="9" d="M-84 0A84 20 0 0 0 84 0" />'
            . '<path stroke="#8a6a33" stroke-width="1.5" d="M-84 0A84 20 0 0 0 84 0" />'
            . '</g>',
        'neptuno' => '<g transform="translate(150 95)">'
            . '<circle r="48" fill="#3f7df0" />'
            . '<path fill="#5f9bff" d="M-37.5 -30A48 48 0 0 0 -43.6 -20H43.6A48 48 0 0 0 37.5 -30Z" />'
            . '<path fill="#2f64d6" d="M-47.6 -6A48 48 0 0 0 -48.0 2H48.0A48 48 0 0 0 47.6 -6Z" />'
            . '<path fill="#5f9bff" d="M-43.6 20A48 48 0 0 0 -35.8 32H35.8A48 48 0 0 0 43.6 20Z" />'
            . '<ellipse cx="-14" cy="10" rx="11" ry="5" fill="#1f49ad" />'
            . '<path fill="#000" opacity=".22" d="M0 -48A48 48 0 0 1 0 48A60 60 0 0 0 0 -48Z" />'
            . '</g><circle cx="66" cy="126" r="9" fill="#b9cdf5" />',
        'galaxia' => tema_ilustracion_galaxia(),
        'agujero-negro' => '<g transform="translate(120 95) rotate(-12)" fill="none">'
            . '<circle r="50" stroke="#ff8a2b" stroke-width="5" opacity=".3" />'
            . '<circle r="43" stroke="#ffa63d" stroke-width="7" />'
            . '<circle r="39" fill="#000" />'
            . '<ellipse rx="100" ry="8" fill="#ff8a2b" opacity=".55" />'
            . '<ellipse rx="84" ry="4" fill="#ffdcae" />'
            . '</g>',
        default => '',
    };

    return $svg . '</svg>';
}

function tema_ilustracion_galaxia(): string
{
    $colores = ['#ff8fc7', '#c79bff', '#ffd9ec'];
    $svg = '<g transform="translate(120 95) rotate(-20) scale(1 .5)">';
    for ($i = 0; $i < 150; $i++) {
        $angulo = $i / 13 + ($i % 2) * M_PI + sin($i * 7) / 4;
        $radio = 8 + $i * 0.6 + cos($i * 5) * 5;
        $svg .= sprintf(
            '<circle cx="%s" cy="%s" r="%s" fill="%s" opacity="%s" />',
            round(cos($angulo) * $radio, 1),
            round(sin($angulo) * $radio, 1),
            1.2 + $i % 4 * 0.7,
            $colores[$i % 3],
            round(1 - $i / 190, 2)
        );
    }

    return $svg . '<circle r="17" fill="#ff8fc7" opacity=".35" /><circle r="10" fill="#fff1f8" /></g>';
}
