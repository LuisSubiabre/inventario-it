<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

if (!is_admin()) {
    flash_set('error', 'Solo un administrador puede gestionar datos sensibles.');
    redirect('/');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/');
}

$pdo = db();
$tipo = post_string('tipo');
$itemId = (int) post_int('item_id', 0);
$id = (int) post_int('id', 0);

if (!sensibles_tipo_valido($tipo) || $itemId <= 0 || !sensibles_item_existe($pdo, $tipo, $itemId)) {
    flash_set('error', 'Ítem no encontrado.');
    redirect('/');
}

$volver = sensibles_ruta_item($tipo, $itemId);

if (!sensibles_key_ok()) {
    flash_set('error', 'Falta configurar la llave de cifrado (crypto_key) en includes/config.php.');
    redirect($volver);
}

$etiqueta = trim(post_string('etiqueta'));
$usuario = trim((string) ($_POST['usuario'] ?? ''));
$valor = (string) ($_POST['valor'] ?? '');
$nota = trim((string) ($_POST['nota'] ?? ''));

$errores = [];
if ($etiqueta === '' || mb_strlen($etiqueta) > 100) {
    $errores[] = 'Indica qué es (por ejemplo «AnyDesk» o «Admin local»), máximo 100 caracteres.';
}
if ($valor === '') {
    $errores[] = 'La clave o valor es obligatorio.';
}
if (mb_strlen($usuario) > 500 || mb_strlen($valor) > 2000 || mb_strlen($nota) > 2000) {
    $errores[] = 'Algún campo es demasiado largo.';
}
if ($errores) {
    flash_set('error', implode(' ', $errores));
    redirect($volver);
}

$uid = (int) (current_user()['id'] ?? 0) ?: null;

if ($id > 0) {
    $stmt = $pdo->prepare('SELECT id FROM datos_sensibles WHERE id = ? AND tipo = ? AND item_id = ?');
    $stmt->execute([$id, $tipo, $itemId]);
    if (!$stmt->fetchColumn()) {
        flash_set('error', 'Dato sensible no encontrado.');
        redirect($volver);
    }
    $upd = $pdo->prepare(
        'UPDATE datos_sensibles
         SET etiqueta = ?, usuario_cifrado = ?, valor_cifrado = ?, nota_cifrada = ?, updated_by = ?
         WHERE id = ?'
    );
    $upd->execute([$etiqueta, sensibles_cifrar($usuario), sensibles_cifrar($valor), sensibles_cifrar($nota), $uid, $id]);
    sensibles_registrar($pdo, $id, $tipo, $itemId, $etiqueta, 'editar');
    flash_set('success', 'Dato sensible «' . $etiqueta . '» actualizado.');
} else {
    $ins = $pdo->prepare(
        'INSERT INTO datos_sensibles (tipo, item_id, etiqueta, usuario_cifrado, valor_cifrado, nota_cifrada, created_by, updated_by)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $ins->execute([$tipo, $itemId, $etiqueta, sensibles_cifrar($usuario), sensibles_cifrar($valor), sensibles_cifrar($nota), $uid, $uid]);
    sensibles_registrar($pdo, (int) $pdo->lastInsertId(), $tipo, $itemId, $etiqueta, 'crear');
    flash_set('success', 'Dato sensible «' . $etiqueta . '» guardado.');
}

redirect($volver . '#datos-sensibles');
