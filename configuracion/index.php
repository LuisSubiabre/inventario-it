<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

/* Preferencias de la propia cuenta. Cualquier usuario con sesión puede cambiar su tema. */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tema = post_string('tema');

    if (!tema_valido($tema)) {
        flash_set('error', 'Ese tema no existe.');
        redirect('/configuracion/');
    }

    try {
        $stmt = db()->prepare('UPDATE usuarios SET tema = ? WHERE id = ?');
        $stmt->execute([$tema, current_user()['id']]);
    } catch (PDOException $e) {
        flash_set('error', 'No se pudo guardar el tema. Falta aplicar la migración db/migrations/010_tema_usuario.sql.');
        redirect('/configuracion/');
    }

    $_SESSION['user_tema'] = $tema;
    tema_recordar_en_equipo($tema);
    flash_set('success', 'Tema «' . temas_disponibles()[$tema]['nombre'] . '» aplicado.');
    redirect('/configuracion/');
}

render('configuracion/index', [
    'title' => 'Configuración',
    'actual' => tema_actual(),
]);
