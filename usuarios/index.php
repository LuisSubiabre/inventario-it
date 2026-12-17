<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_admin();

$pdo = db();
$usuarios = $pdo->query(
    'SELECT id, nombre, usuario, email, rol, permisos, created_at
     FROM usuarios
     ORDER BY rol ASC, nombre ASC'
)->fetchAll();

foreach ($usuarios as &$u) {
    $u['permisos_lista'] = $u['rol'] === 'admin'
        ? ['Todos']
        : decode_permisos($u['permisos'] ?? null);
}
unset($u);

render('usuarios/index', [
    'title' => 'Usuarios',
    'usuarios' => $usuarios,
]);
