<?php
/** @var array $ubicaciones */
/** @var array $errors */
?>
<div class="page-header">
    <div>
        <h1 class="h3 mb-1">Ubicaciones</h1>
        <p class="text-muted mb-0">Oficinas, salas y depósitos donde se encuentran los equipos.</p>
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
    <?php if (can('ubicaciones.gestionar')): ?>
        <div class="col-lg-4">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h2 class="h5 mb-3">Nueva ubicación</h2>
                    <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="create">
                        <div class="mb-3">
                            <label class="form-label" for="nombre">Nombre</label>
                            <input class="form-control" type="text" id="nombre" name="nombre" required placeholder="Ej: Sala de reuniones">
                        </div>
                        <button class="btn btn-primary w-100" type="submit">Agregar ubicación</button>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="<?= can('ubicaciones.gestionar') ? 'col-lg-8' : 'col-12' ?>">
        <div class="card shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Listado</span>
                <span class="badge text-bg-light text-dark"><?= count($ubicaciones) ?></span>
            </div>
            <div class="card-body p-0">
                <?php if (!$ubicaciones): ?>
                    <div class="p-3 text-muted">No hay ubicaciones registradas.</div>
                <?php else: ?>
                    <?php foreach ($ubicaciones as $ubi): ?>
                        <div class="catalog-item">
                            <div class="catalog-item-main">
                                <div class="fw-medium"><?= e($ubi['nombre']) ?></div>
                            </div>
                            <?php if (can('ubicaciones.gestionar')): ?>
                                <div class="catalog-item-actions">
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-primary"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editUbicacion<?= (int) $ubi['id'] ?>"
                                    >
                                        Editar
                                    </button>
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-danger"
                                        data-bs-toggle="modal"
                                        data-bs-target="#confirmDeleteModal"
                                        data-delete-form="deleteUbicacion<?= (int) $ubi['id'] ?>"
                                        data-delete-title="Eliminar ubicación"
                                        data-delete-message="¿Seguro que deseas eliminar la ubicación «<?= e($ubi['nombre']) ?>»?"
                                    >
                                        Eliminar
                                    </button>
                                    <form id="deleteUbicacion<?= (int) $ubi['id'] ?>" method="post" class="d-none">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $ubi['id'] ?>">
                                    </form>
                                </div>

                                <div class="modal fade" id="editUbicacion<?= (int) $ubi['id'] ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content">
                                            <form method="post">
                                                <?= csrf_field() ?>
                                                <div class="modal-header">
                                                    <h2 class="modal-title fs-5">Editar ubicación</h2>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <input type="hidden" name="action" value="update">
                                                    <input type="hidden" name="id" value="<?= (int) $ubi['id'] ?>">
                                                    <div class="mb-0">
                                                        <label class="form-label" for="nombre<?= (int) $ubi['id'] ?>">Nombre</label>
                                                        <input class="form-control" type="text" id="nombre<?= (int) $ubi['id'] ?>" name="nombre" value="<?= e($ubi['nombre']) ?>" required>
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
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
