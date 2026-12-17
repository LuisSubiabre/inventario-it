<?php

declare(strict_types=1);

/**
 * Copia este archivo a config.php y ajusta los valores:
 *   cp includes/config.example.php includes/config.php
 *
 * Preferible: definir DB_HOST, DB_NAME, DB_USER, DB_PASS y APP_BASE_URL
 * como variables de entorno (Docker / hosting) y no poner secretos aquí.
 */
return [
    'app_name' => 'Inventario IT',
    'org_name' => 'Liceo Experimental Umag',
    // URL pública de la app (sin barra final). Usada en los códigos QR.
    'base_url' => rtrim((string) (getenv('APP_BASE_URL') ?: 'http://localhost:8080'), '/'),
    // Llave para cifrar los «Datos sensibles» (claves, AnyDesk...). 32 bytes en base64.
    // Genérala una vez con:  php -r 'echo base64_encode(random_bytes(32)), PHP_EOL;'
    // y GUARDA UNA COPIA aparte: sin ella esos datos no se pueden recuperar.
    // También puede venir de la variable de entorno APP_CRYPTO_KEY (tiene prioridad).
    'crypto_key' => '',
    // API: orígenes que pueden llamarla desde JavaScript en el navegador (CORS).
    // Vacío = solo desde servidores. Ejemplo: ['https://otra-app.ejemplo.cl']
    'api_cors_origins' => [],
    'db' => [
        'host' => getenv('DB_HOST') ?: '127.0.0.1',
        'name' => getenv('DB_NAME') ?: 'inventario',
        'user' => getenv('DB_USER') ?: 'inventario',
        'pass' => getenv('DB_PASS') ?: 'inventario123',
        'charset' => 'utf8mb4',
    ],
];
