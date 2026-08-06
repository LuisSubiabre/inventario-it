<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/usuarios');
}

$pdo = db();
$id = post_int('id', 0);

$stmt = $pdo->prepare('SELECT id, rol, usuario FROM usuarios WHERE id = ?');
$stmt->execute([$id]);
$user = $stmt->fetch();

if (!$user) {
    flash_set('error', 'Usuario no encontrado.');
    redirect('/usuarios');
}

if ((int) $user['id'] === (int) ($_SESSION['user_id'] ?? 0)) {
    flash_set('error', 'No puedes eliminar tu propio usuario.');
    redirect('/usuarios');
}

if ($user['rol'] === 'admin' && count_admins() <= 1) {
    flash_set('error', 'No se puede eliminar el único administrador.');
    redirect('/usuarios');
}

$del = $pdo->prepare('DELETE FROM usuarios WHERE id = ?');
$del->execute([$id]);

flash_set('success', 'Usuario eliminado.');
redirect('/usuarios');
