<?php
/** @var array $equipo */
/** @var array $form */
/** @var array $errors */
?>
<div class="page-header">
    <div>
        <h1 class="h3 mb-1">Registrar devolución</h1>
        <p class="text-muted mb-0">
            Equipo <?= e($equipo['codigo']) ?>
            · Asignado a <?= e($equipo['asignado_a'] ?? '—') ?>
        </p>
    </div>
    <a class="btn btn-outline-secondary" href="/equipos/ver?id=<?= (int) $equipo['id'] ?>">Volver</a>
</div>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <?php foreach ($errors as $error): ?>
            <div><?= e($error) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card shadow-sm">
            <div class="card-body">
                <form method="post" action="/equipos/devolver?id=<?= (int) $equipo['id'] ?>" id="formDevolucion">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $equipo['id'] ?>">

                    <div class="mb-3">
                        <label class="form-label" for="fecha">Fecha de devolución *</label>
                        <input class="form-control" type="date" id="fecha" name="fecha" required value="<?= e($form['fecha']) ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="motivo">Motivo *</label>
                        <select class="form-select" id="motivo" name="motivo" required>
                            <option value="cambio" <?= $form['motivo'] === 'cambio' ? 'selected' : '' ?>>Cambio de equipo</option>
                            <option value="mal_estado" <?= $form['motivo'] === 'mal_estado' ? 'selected' : '' ?>>Mal estado</option>
                        </select>
                        <div class="form-text">Indica si la devolución es por reemplazo/cambio o porque el equipo está en mal estado.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="estado">Estado después de la devolución *</label>
                        <select class="form-select" id="estado" name="estado" required>
                            <option value="disponible" <?= $form['estado'] === 'disponible' ? 'selected' : '' ?>>Disponible</option>
                            <option value="reparacion" <?= $form['estado'] === 'reparacion' ? 'selected' : '' ?>>En reparación</option>
                            <option value="baja" <?= $form['estado'] === 'baja' ? 'selected' : '' ?>>Baja</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="detalle">Observaciones</label>
                        <textarea class="form-control" id="detalle" name="detalle" rows="3" placeholder="Detalle opcional (ej: pantalla dañada, se cambió por NB-010...)"><?= e($form['detalle']) ?></textarea>
                    </div>

                    <div class="d-flex gap-2">
                        <button class="btn btn-primary" type="submit">Registrar devolución</button>
                        <a class="btn btn-outline-secondary" href="/equipos/ver?id=<?= (int) $equipo['id'] ?>">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const motivo = document.getElementById('motivo');
  const estado = document.getElementById('estado');
  if (!motivo || !estado) return;

  motivo.addEventListener('change', () => {
    if (motivo.value === 'mal_estado' && estado.value === 'disponible') {
      estado.value = 'reparacion';
    }
    if (motivo.value === 'cambio' && estado.value === 'reparacion') {
      estado.value = 'disponible';
    }
  });
});
</script>
