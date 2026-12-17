<?php
/** @var array $form */
/** @var array $errors */
/** @var string $action */
/** @var bool $isEdit */
/** @var int|null $userId */
$allPerms = available_permissions();
$groups = permission_groups();
$selected = $form['permisos'] ?? [];
?>
<div class="page-header">
    <div>
        <h1 class="h3 mb-1"><?= $isEdit ? 'Editar usuario' : 'Nuevo usuario' ?></h1>
        <p class="text-muted mb-0">Define el acceso y lo que puede hacer en el inventario.</p>
    </div>
    <a class="btn btn-outline-secondary" href="/usuarios">Volver</a>
</div>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <?php foreach ($errors as $error): ?>
            <div><?= e($error) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form method="post" action="<?= e($action) ?>" id="formUsuario">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="nombre">Nombre *</label>
                    <input class="form-control" type="text" id="nombre" name="nombre" required value="<?= e((string) $form['nombre']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="usuario">Usuario de acceso *</label>
                    <input class="form-control" type="text" id="usuario" name="usuario" required value="<?= e((string) $form['usuario']) ?>" autocomplete="off">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="email">Correo electrónico</label>
                    <input class="form-control" type="email" id="email" name="email" maxlength="150" value="<?= e((string) ($form['email'] ?? '')) ?>" autocomplete="off" placeholder="nombre@ejemplo.cl">
                </div>
                <div class="col-md-6 d-none d-md-block"></div>
                <div class="col-md-6">
                    <label class="form-label" for="password">Contraseña <?= $isEdit ? '' : '*' ?></label>
                    <input class="form-control" type="password" id="password" name="password" <?= $isEdit ? '' : 'required' ?> minlength="6" autocomplete="new-password">
                    <?php if ($isEdit): ?>
                        <div class="form-text">Déjala en blanco para mantener la actual.</div>
                    <?php endif; ?>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="password_confirm">Confirmar contraseña <?= $isEdit ? '' : '*' ?></label>
                    <input class="form-control" type="password" id="password_confirm" name="password_confirm" <?= $isEdit ? '' : 'required' ?> minlength="6" autocomplete="new-password">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="rol">Rol *</label>
                    <select class="form-select" id="rol" name="rol" required>
                        <option value="usuario" <?= ($form['rol'] ?? '') === 'usuario' ? 'selected' : '' ?>>Usuario (permisos personalizados)</option>
                        <option value="admin" <?= ($form['rol'] ?? '') === 'admin' ? 'selected' : '' ?>>Administrador (acceso total)</option>
                    </select>
                </div>
            </div>

            <div class="mt-4" id="permisosBox">
                <h2 class="h5">Permisos</h2>
                <p class="text-muted small">
                    Marca <strong>Ver sección</strong> en cada módulo que el usuario pueda ver; los que no marques no aparecerán en su menú.
                    Cualquier otra acción de un módulo incluye verlo.
                </p>

                <div class="row g-3">
                    <?php foreach ($groups as $groupName => $keys): ?>
                        <div class="col-md-6">
                            <div class="border rounded p-3 h-100">
                                <div class="fw-semibold mb-2"><?= e($groupName) ?></div>
                                <?php foreach ($keys as $key): ?>
                                    <div class="form-check">
                                        <input
                                            class="form-check-input"
                                            type="checkbox"
                                            name="permisos[]"
                                            id="perm_<?= e($key) ?>"
                                            value="<?= e($key) ?>"
                                            <?= in_array($key, $selected, true) ? 'checked' : '' ?>
                                        >
                                        <label class="form-check-label <?= str_ends_with($key, '.ver') ? 'fw-medium' : '' ?>" for="perm_<?= e($key) ?>">
                                            <?= e($allPerms[$key]) ?>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="d-flex gap-2 mt-4">
                <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Guardar cambios' : 'Crear usuario' ?></button>
                <a class="btn btn-outline-secondary" href="/usuarios">Cancelar</a>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const rol = document.getElementById('rol');
  const box = document.getElementById('permisosBox');
  const sync = () => {
    if (!rol || !box) return;
    const isAdmin = rol.value === 'admin';
    box.style.opacity = isAdmin ? '0.45' : '1';
    box.querySelectorAll('input[type="checkbox"]').forEach((el) => {
      el.disabled = isAdmin;
    });
  };
  rol?.addEventListener('change', sync);
  sync();

  // Una acción de un módulo incluye verlo: marcar "Ver sección" y dejarlo fijo mientras haya acciones
  const syncVer = () => {
    if (!box) return;
    const isAdmin = rol?.value === 'admin';
    box.querySelectorAll('input[value$=".ver"]').forEach((ver) => {
      const section = ver.value.slice(0, -4);
      const actions = [...box.querySelectorAll('input[name="permisos[]"]')]
        .filter((el) => el !== ver && el.value.startsWith(section + '.'));
      const anyAction = actions.some((el) => el.checked);
      if (anyAction) ver.checked = true;
      ver.disabled = isAdmin || anyAction;
    });
  };
  // Los checkbox deshabilitados no se envían: habilitar los "Ver sección" marcados al guardar
  document.getElementById('formUsuario')?.addEventListener('submit', () => {
    if (rol?.value === 'admin') return;
    box?.querySelectorAll('input[value$=".ver"]:checked').forEach((el) => { el.disabled = false; });
  });
  box?.addEventListener('change', syncVer);
  rol?.addEventListener('change', syncVer);
  syncVer();
});
</script>
