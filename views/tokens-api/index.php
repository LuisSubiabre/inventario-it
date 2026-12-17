<?php
/** @var array $tokens */
/** @var array|null $tokenNuevo */
/** @var string|null $error */
/** @var string $baseUrl */
?>
<div class="page-header">
    <div>
        <h1 class="h3 mb-1">API</h1>
        <p class="text-muted mb-0">Tokens para que otras apps consulten el inventario de audio (solo lectura).</p>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-warning"><?= e($error) ?></div>
<?php else: ?>

    <?php if ($tokenNuevo): ?>
        <div class="alert alert-success">
            <strong>Token de «<?= e($tokenNuevo['nombre']) ?>»</strong> — cópialo y guárdalo en la otra app. Por seguridad no se volverá a mostrar.
            <div class="input-group mt-2">
                <input type="text" class="form-control font-monospace" id="apiTokenNuevo" value="<?= e($tokenNuevo['token']) ?>" readonly>
                <button class="btn btn-outline-dark" type="button" onclick="navigator.clipboard.writeText(document.getElementById('apiTokenNuevo').value).then(() => { this.textContent = 'Copiado'; })">Copiar</button>
            </div>
        </div>
    <?php endif; ?>

    <div class="card mb-3">
        <div class="card-body">
            <h2 class="h5">Nuevo token</h2>
            <form method="post" action="/tokens-api/crear" class="row g-2 align-items-end">
                <?= csrf_field() ?>
                <div class="col-md-6">
                    <label class="form-label small mb-1" for="apiTokenNombre">¿Para qué app es?</label>
                    <input class="form-control" id="apiTokenNombre" name="nombre" maxlength="100" required placeholder="App de préstamos de audio">
                </div>
                <div class="col-md-auto">
                    <button type="submit" class="btn btn-primary">Crear token</button>
                </div>
            </form>
            <p class="small text-muted mb-0 mt-2">Crea un token por app: así puedes revocar una sin afectar a las demás.</p>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body p-0">
            <?php if (!$tokens): ?>
                <p class="text-muted p-3 mb-0">Aún no hay tokens.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>App</th>
                                <th>Token</th>
                                <th>Creado</th>
                                <th>Último uso</th>
                                <th>Estado</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tokens as $t): ?>
                                <tr class="<?= $t['revoked_at'] ? 'text-muted' : '' ?>">
                                    <td class="fw-medium"><?= e($t['nombre']) ?></td>
                                    <td class="font-monospace small"><?= e($t['prefijo']) ?>…</td>
                                    <td class="small">
                                        <?= e(date('d/m/Y H:i', strtotime((string) $t['created_at']))) ?>
                                        <?php if ($t['creado_por']): ?><div class="text-muted"><?= e($t['creado_por']) ?></div><?php endif; ?>
                                    </td>
                                    <td class="small">
                                        <?php if ($t['last_used_at']): ?>
                                            <?= e(date('d/m/Y H:i', strtotime((string) $t['last_used_at']))) ?>
                                            <div class="text-muted"><?= e($t['last_ip'] ?? '') ?></div>
                                        <?php else: ?>
                                            Nunca
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($t['revoked_at']): ?>
                                            <span class="badge text-bg-secondary">Revocado</span>
                                        <?php else: ?>
                                            <span class="badge text-bg-success">Activo</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <?php if (!$t['revoked_at']): ?>
                                            <button
                                                type="button"
                                                class="btn btn-sm btn-outline-danger"
                                                data-bs-toggle="modal"
                                                data-bs-target="#confirmDeleteModal"
                                                data-delete-form="revocarToken<?= (int) $t['id'] ?>"
                                                data-delete-title="Revocar token"
                                                data-delete-message="¿Revocar el token de «<?= e($t['nombre']) ?>»? Esa app dejará de tener acceso de inmediato."
                                            >Revocar</button>
                                            <form id="revocarToken<?= (int) $t['id'] ?>" method="post" action="/tokens-api/revocar" class="d-none">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <h2 class="h5">Cómo usarla</h2>
            <p class="small mb-2">Envía el token en la cabecera <code>Authorization</code>. Todas las rutas son <code>GET</code> y responden JSON. No incluyen notas ni datos sensibles.</p>
            <pre class="small bg-body-tertiary border rounded p-2 mb-2"><code>curl -H "Authorization: Bearer TU_TOKEN" <?= e($baseUrl) ?>/api/v1/audio?estado=disponible</code></pre>
            <ul class="small mb-0">
                <li><code>/api/v1/audio</code> — listado; filtros <code>q</code>, <code>estado</code>, <code>categoria_id</code>, <code>ubicacion_id</code>, <code>actualizado_desde</code>, <code>pagina</code>, <code>por_pagina</code> (máx. 200)</li>
                <li><code>/api/v1/audio/{id o código}</code> — detalle con historial de movimientos</li>
                <li><code>/api/v1/audio/resumen</code> — totales por estado y categoría</li>
                <li><code>/api/v1/categorias</code> y <code>/api/v1/ubicaciones</code></li>
            </ul>
        </div>
    </div>
<?php endif; ?>
