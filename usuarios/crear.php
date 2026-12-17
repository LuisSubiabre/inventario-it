<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_admin();

$errors = [];
$form = [
    'nombre' => '',
    'usuario' => '',
    'email' => '',
    'rol' => 'usuario',
    'permisos' => [],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = [
        'nombre' => post_string('nombre'),
        'usuario' => post_string('usuario'),
        'email' => normalize_email(post_string('email')),
        'rol' => post_string('rol', 'usuario'),
        'password' => (string) ($_POST['password'] ?? ''),
        'password_confirm' => (string) ($_POST['password_confirm'] ?? ''),
        'permisos' => isset($_POST['permisos']) && is_array($_POST['permisos'])
            ? array_values(array_intersect(array_keys(available_permissions()), array_map('strval', $_POST['permisos'])))
            : [],
    ];

    if ($form['nombre'] === '') {
        $errors[] = 'El nombre es obligatorio.';
    }
    if ($form['usuario'] === '') {
        $errors[] = 'El usuario es obligatorio.';
    }
    $errors = array_merge($errors, validate_user_email($form['email']));
    if (!in_array($form['rol'], ['admin', 'usuario'], true)) {
        $errors[] = 'Rol inválido.';
    }
    if (strlen($form['password']) < 6) {
        $errors[] = 'La contraseña debe tener al menos 6 caracteres.';
    }
    if ($form['password'] !== $form['password_confirm']) {
        $errors[] = 'Las contraseñas no coinciden.';
    }
    if ($form['rol'] === 'usuario' && !$form['permisos']) {
        // permitido: usuario solo lectura
    }

    if (!$errors) {
        try {
            $stmt = db()->prepare(
                'INSERT INTO usuarios (nombre, usuario, email, password_hash, rol, permisos)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $form['nombre'],
                $form['usuario'],
                $form['email'] !== '' ? $form['email'] : null,
                password_hash($form['password'], PASSWORD_DEFAULT),
                $form['rol'],
                $form['rol'] === 'admin' ? null : json_encode($form['permisos'], JSON_UNESCAPED_UNICODE),
            ]);
            flash_set('success', 'Usuario creado correctamente.');
            redirect('/usuarios');
        } catch (PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                $errors[] = user_duplicate_message($e);
            } else {
                $errors[] = 'No se pudo crear el usuario.';
            }
        }
    }
}

render('usuarios/form', [
    'title' => 'Nuevo usuario',
    'form' => $form,
    'errors' => $errors,
    'action' => '/usuarios/crear',
    'isEdit' => false,
]);
