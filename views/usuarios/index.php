<?php
/** @var array $usuarios */
$allPerms = available_permissions();
?>
<div class="page-header">
    <div>
        <h1 class="h3 mb-1">Usuarios</h1>
        <p class="text-muted mb-0">Administra accesos y permisos del sistema.</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a class="btn btn-outline-dark" href="/backup/descargar">Descargar respaldo SQL</a>
        <a class="btn btn-primary" href="/usuarios/crear">Nuevo usuario</a>
    </div>
</div>

<div class="alert alert-light border mb-3">
    <strong>Respaldo:</strong> descarga una copia <code>.sql</code> completa de la base MySQL
    (estructura y datos). Guárdala en un lugar seguro; incluye usuarios y contraseñas hasheadas.
</div>

<div class="card">
    <div class="card-body p-0">
        <?php if (!$usuarios): ?>
            <p class="text-muted p-3 mb-0">No hay usuarios.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Usuario</th>
                            <th>Correo</th>
                            <th>Rol</th>
                            <th>Permisos</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($usuarios as $u): ?>
                            <tr>
                                <td class="fw-medium"><?= e($u['nombre']) ?></td>
                                <td><code><?= e($u['usuario']) ?></code></td>
                                <td>
                                    <?php if (!empty($u['email'])): ?>
                                        <a href="mailto:<?= e($u['email']) ?>"><?= e($u['email']) ?></a>
                                    <?php else: ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge <?= $u['rol'] === 'admin' ? 'text-bg-dark' : 'text-bg-secondary' ?>">
                                        <?= e(role_label($u['rol'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($u['rol'] === 'admin'): ?>
                                        <span class="text-muted">Acceso total</span>
                                    <?php elseif (!$u['permisos_lista']): ?>
                                        <span class="text-muted">Solo consulta</span>
                                    <?php else: ?>
                                        <div class="d-flex flex-wrap gap-1">
                                            <?php foreach ($u['permisos_lista'] as $perm): ?>
                                                <span class="badge text-bg-light text-dark border">
                                                    <?= e($allPerms[$perm] ?? $perm) ?>
                                                </span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="d-flex gap-1 justify-content-end">
                                        <a class="btn btn-sm btn-outline-primary" href="/usuarios/editar?id=<?= (int) $u['id'] ?>">Editar</a>
                                        <?php if ((int) $u['id'] !== (int) (current_user()['id'] ?? 0)): ?>
                                            <button
                                                type="button"
                                                class="btn btn-sm btn-outline-danger"
                                                data-bs-toggle="modal"
                                                data-bs-target="#confirmDeleteModal"
                                                data-delete-form="deleteUsuario<?= (int) $u['id'] ?>"
                                                data-delete-title="Eliminar usuario"
                                                data-delete-message="¿Seguro que deseas eliminar al usuario «<?= e($u['usuario']) ?>»?"
                                            >
                                                Eliminar
                                            </button>
                                            <form id="deleteUsuario<?= (int) $u['id'] ?>" method="post" action="/usuarios/eliminar" class="d-none">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
