<?php
/** @var array $equipo */
/** @var array $categorias */
/** @var array $ubicaciones */
/** @var array $errors */
/** @var string $action */
/** @var bool $isEdit */
?>
<div class="page-header">
    <div>
        <h1 class="h3 mb-1"><?= $isEdit ? 'Editar equipo' : 'Nuevo equipo' ?></h1>
        <p class="text-muted mb-0">Completa los datos del equipo informático.</p>
    </div>
    <a class="btn btn-outline-secondary" href="/equipos">Volver</a>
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
        <form method="post" action="<?= e($action) ?>">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="codigo">Código *</label>
                    <input class="form-control" type="text" id="codigo" name="codigo" required value="<?= e((string) $equipo['codigo']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="categoria_id">Categoría *</label>
                    <select class="form-select" id="categoria_id" name="categoria_id" required>
                        <option value="">Seleccionar...</option>
                        <?php foreach ($categorias as $cat): ?>
                            <option value="<?= (int) $cat['id'] ?>" <?= (int) $equipo['categoria_id'] === (int) $cat['id'] ? 'selected' : '' ?>>
                                <?= e($cat['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="marca">Marca</label>
                    <input class="form-control" type="text" id="marca" name="marca" value="<?= e((string) ($equipo['marca'] ?? '')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="modelo">Modelo</label>
                    <input class="form-control" type="text" id="modelo" name="modelo" value="<?= e((string) ($equipo['modelo'] ?? '')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="numero_serie">Número de serie</label>
                    <input class="form-control" type="text" id="numero_serie" name="numero_serie" value="<?= e((string) ($equipo['numero_serie'] ?? '')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="estado">Estado *</label>
                    <select class="form-select" id="estado" name="estado" required>
                        <?php foreach (['disponible', 'asignado', 'reparacion', 'baja'] as $estado): ?>
                            <option value="<?= $estado ?>" <?= ($equipo['estado'] ?? '') === $estado ? 'selected' : '' ?>>
                                <?= e(estado_label($estado)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="asignado_a">Asignado a</label>
                    <input class="form-control" type="text" id="asignado_a" name="asignado_a" value="<?= e((string) ($equipo['asignado_a'] ?? '')) ?>" placeholder="Nombre o área">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="ubicacion_id">Ubicación</label>
                    <select class="form-select" id="ubicacion_id" name="ubicacion_id">
                        <option value="">Sin ubicación</option>
                        <?php foreach ($ubicaciones as $ubi): ?>
                            <option value="<?= (int) $ubi['id'] ?>" <?= (int) ($equipo['ubicacion_id'] ?? 0) === (int) $ubi['id'] ? 'selected' : '' ?>>
                                <?= e($ubi['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label" for="notas">Notas</label>
                    <textarea class="form-control" id="notas" name="notas" rows="3"><?= e((string) ($equipo['notas'] ?? '')) ?></textarea>
                </div>
            </div>
            <div class="d-flex gap-2 mt-4">
                <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Guardar cambios' : 'Crear equipo' ?></button>
                <a class="btn btn-outline-secondary" href="/equipos">Cancelar</a>
            </div>
        </form>
    </div>
</div>
