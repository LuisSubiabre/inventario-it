<?php
/** @var array $categorias */
/** @var array $errors */

$equipos = array_values(array_filter($categorias, static fn ($c) => $c['tipo'] === 'equipo'));
$audioCats = array_values(array_filter($categorias, static fn ($c) => $c['tipo'] === 'audio'));
$insumosCats = array_values(array_filter($categorias, static fn ($c) => $c['tipo'] === 'insumo'));
?>
<div class="page-header">
    <div>
        <h1 class="h3 mb-1">Categorías</h1>
        <p class="text-muted mb-0">Clasificación de equipos IT, audio e insumos. El prefijo define códigos como NB-001 o MIC-001.</p>
    </div>
</div>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <?php foreach ($errors as $error): ?>
            <div><?= e($error) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="row g-4">
    <?php if (can('categorias.gestionar')): ?>
        <div class="col-lg-4">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h2 class="h5 mb-3">Nueva categoría</h2>
                    <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="create">
                        <div class="mb-3">
                            <label class="form-label" for="nombre">Nombre</label>
                            <input class="form-control" type="text" id="nombre" name="nombre" required placeholder="Ej: Monitor">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="tipo">Tipo</label>
                            <select class="form-select" id="tipo" name="tipo" required>
                                <option value="equipo">Equipo IT</option>
                                <option value="audio">Audio</option>
                                <option value="insumo">Insumo</option>
                            </select>
                        </div>
                        <div class="mb-3" id="prefijoCreateBox">
                            <label class="form-label" for="codigo_prefijo">Prefijo de código</label>
                            <input class="form-control text-uppercase" type="text" id="codigo_prefijo" name="codigo_prefijo" maxlength="5" placeholder="Ej: MIC">
                            <div class="form-text">Para equipos IT y audio. Si lo dejas vacío, se genera desde el nombre.</div>
                        </div>
                        <button class="btn btn-primary w-100" type="submit">Agregar categoría</button>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="<?= can('categorias.gestionar') ? 'col-lg-8' : 'col-12' ?>">
        <?php if (!$categorias): ?>
            <div class="card shadow-sm">
                <div class="card-body text-muted">No hay categorías registradas.</div>
            </div>
        <?php else: ?>
            <?php
            $grupos = [
                'equipo' => ['titulo' => 'Equipos IT', 'items' => $equipos, 'badge' => 'text-bg-primary'],
                'audio' => ['titulo' => 'Audio', 'items' => $audioCats, 'badge' => 'text-bg-info'],
                'insumo' => ['titulo' => 'Insumos', 'items' => $insumosCats, 'badge' => 'text-bg-success'],
            ];
            ?>
            <?php foreach ($grupos as $grupo): ?>
                <?php if (!$grupo['items']) {
                    continue;
                } ?>
                <div class="card shadow-sm mb-3">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <span class="fw-semibold"><?= e($grupo['titulo']) ?></span>
                        <span class="badge text-bg-light text-dark"><?= count($grupo['items']) ?></span>
                    </div>
                    <div class="card-body p-0">
                        <?php foreach ($grupo['items'] as $cat): ?>
                            <div class="catalog-item">
                                <div class="catalog-item-main">
                                    <div class="fw-medium"><?= e($cat['nombre']) ?></div>
                                    <div class="d-flex gap-1 flex-wrap mt-1">
                                        <span class="badge <?= $grupo['badge'] ?>"><?= e(categoria_tipo_label($cat['tipo'])) ?></span>
                                        <?php if (in_array($cat['tipo'], ['equipo', 'audio'], true)): ?>
                                            <span class="badge text-bg-light text-dark border">
                                                Prefijo <?= e($cat['codigo_prefijo'] ?: prefijo_desde_nombre($cat['nombre'])) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php if (can('categorias.gestionar')): ?>
                                    <div class="catalog-item-actions">
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-primary"
                                            data-bs-toggle="modal"
                                            data-bs-target="#editCategoria<?= (int) $cat['id'] ?>"
                                        >
                                            Editar
                                        </button>
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-danger"
                                            data-bs-toggle="modal"
                                            data-bs-target="#confirmDeleteModal"
                                            data-delete-form="deleteCategoria<?= (int) $cat['id'] ?>"
                                            data-delete-title="Eliminar categoría"
                                            data-delete-message="¿Seguro que deseas eliminar la categoría «<?= e($cat['nombre']) ?>»? Si está en uso, no se podrá eliminar."
                                        >
                                            Eliminar
                                        </button>
                                        <form id="deleteCategoria<?= (int) $cat['id'] ?>" method="post" class="d-none">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= (int) $cat['id'] ?>">
                                        </form>
                                    </div>

                                    <div class="modal fade" id="editCategoria<?= (int) $cat['id'] ?>" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content">
                                                <form method="post">
                                                    <?= csrf_field() ?>
                                                    <div class="modal-header">
                                                        <h2 class="modal-title fs-5">Editar categoría</h2>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <input type="hidden" name="action" value="update">
                                                        <input type="hidden" name="id" value="<?= (int) $cat['id'] ?>">
                                                        <div class="mb-3">
                                                            <label class="form-label" for="nombre<?= (int) $cat['id'] ?>">Nombre</label>
                                                            <input class="form-control" type="text" id="nombre<?= (int) $cat['id'] ?>" name="nombre" value="<?= e($cat['nombre']) ?>" required>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label" for="tipo<?= (int) $cat['id'] ?>">Tipo</label>
                                                            <select class="form-select tipo-edit" id="tipo<?= (int) $cat['id'] ?>" name="tipo" required data-prefijo-box="prefijoBox<?= (int) $cat['id'] ?>">
                                                                <option value="equipo" <?= $cat['tipo'] === 'equipo' ? 'selected' : '' ?>>Equipo IT</option>
                                                                <option value="audio" <?= $cat['tipo'] === 'audio' ? 'selected' : '' ?>>Audio</option>
                                                                <option value="insumo" <?= $cat['tipo'] === 'insumo' ? 'selected' : '' ?>>Insumo</option>
                                                            </select>
                                                        </div>
                                                        <div class="mb-0" id="prefijoBox<?= (int) $cat['id'] ?>" style="<?= $cat['tipo'] === 'insumo' ? 'display:none' : '' ?>">
                                                            <label class="form-label" for="codigo_prefijo<?= (int) $cat['id'] ?>">Prefijo de código</label>
                                                            <input class="form-control text-uppercase" type="text" id="codigo_prefijo<?= (int) $cat['id'] ?>" name="codigo_prefijo" maxlength="5" value="<?= e((string) ($cat['codigo_prefijo'] ?? '')) ?>">
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                                                        <button type="submit" class="btn btn-primary">Guardar cambios</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const tipoCreate = document.getElementById('tipo');
  const prefijoCreateBox = document.getElementById('prefijoCreateBox');
  const usesPrefijo = (tipo) => tipo === 'equipo' || tipo === 'audio';
  const syncCreate = () => {
    if (!tipoCreate || !prefijoCreateBox) return;
    prefijoCreateBox.style.display = usesPrefijo(tipoCreate.value) ? '' : 'none';
  };
  tipoCreate?.addEventListener('change', syncCreate);
  syncCreate();

  document.querySelectorAll('.tipo-edit').forEach((el) => {
    el.addEventListener('change', () => {
      const box = document.getElementById(el.dataset.prefijoBox);
      if (box) box.style.display = usesPrefijo(el.value) ? '' : 'none';
    });
  });
});
</script>
