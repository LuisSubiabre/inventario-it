<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_admin();

$pdo = db();
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$stmt = $pdo->prepare('SELECT * FROM usuarios WHERE id = ?');
$stmt->execute([$id]);
$user = $stmt->fetch();

if (!$user) {
    flash_set('error', 'Usuario no encontrado.');
    redirect('/usuarios');
}

$errors = [];
$form = [
    'nombre' => $user['nombre'],
    'usuario' => $user['usuario'],
    'email' => (string) ($user['email'] ?? ''),
    'rol' => $user['rol'],
    'permisos' => decode_permisos($user['permisos'] ?? null),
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
    if ($form['password'] !== '' && strlen($form['password']) < 6) {
        $errors[] = 'La contraseña debe tener al menos 6 caracteres.';
    }
    if ($form['password'] !== $form['password_confirm']) {
        $errors[] = 'Las contraseñas no coinciden.';
    }

    // No quitar el último admin
    if ($user['rol'] === 'admin' && $form['rol'] !== 'admin' && count_admins() <= 1) {
        $errors[] = 'Debe existir al menos un administrador.';
    }

    if (!$errors) {
        try {
            if ($form['password'] !== '') {
                $stmt = $pdo->prepare(
                    'UPDATE usuarios
                     SET nombre = ?, usuario = ?, email = ?, password_hash = ?, rol = ?, permisos = ?
                     WHERE id = ?'
                );
                $stmt->execute([
                    $form['nombre'],
                    $form['usuario'],
                    $form['email'] !== '' ? $form['email'] : null,
                    password_hash($form['password'], PASSWORD_DEFAULT),
                    $form['rol'],
                    $form['rol'] === 'admin' ? null : json_encode($form['permisos'], JSON_UNESCAPED_UNICODE),
                    $id,
                ]);
            } else {
                $stmt = $pdo->prepare(
                    'UPDATE usuarios
                     SET nombre = ?, usuario = ?, email = ?, rol = ?, permisos = ?
                     WHERE id = ?'
                );
                $stmt->execute([
                    $form['nombre'],
                    $form['usuario'],
                    $form['email'] !== '' ? $form['email'] : null,
                    $form['rol'],
                    $form['rol'] === 'admin' ? null : json_encode($form['permisos'], JSON_UNESCAPED_UNICODE),
                    $id,
                ]);
            }

            flash_set('success', 'Usuario actualizado.');
            redirect('/usuarios');
        } catch (PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                $errors[] = user_duplicate_message($e);
            } else {
                $errors[] = 'No se pudo actualizar el usuario.';
            }
        }
    }
}

render('usuarios/form', [
    'title' => 'Editar usuario',
    'form' => $form,
    'errors' => $errors,
    'action' => '/usuarios/editar?id=' . $id,
    'isEdit' => true,
    'userId' => $id,
]);
