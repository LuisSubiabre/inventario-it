<?php
/**
 * Tarjeta de datos sensibles (solo admin). Los valores nunca se imprimen en
 * el HTML: se piden a /sensibles/revelar al pulsar «Mostrar» y quedan en el log.
 *
 * @var array|null $sensibles  resultado de sensibles_vista()
 */
if (empty($sensibles)) {
    return;
}
$accionLabels = ['ver' => 'Vio', 'crear' => 'Creó', 'editar' => 'Editó', 'eliminar' => 'Eliminó'];
?>
<div class="card mb-3 border-warning" id="datos-sensibles" data-sensibles>
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <div>
                <h2 class="h5 mb-0">Datos sensibles</h2>
                <div class="small text-muted">Claves y accesos (AnyDesk, admin local, BIOS…). Solo administradores. Se guardan cifrados y cada consulta queda registrada.</div>
            </div>
            <?php if ($sensibles['keyOk'] && !$sensibles['error']): ?>
                <button type="button" class="btn btn-sm btn-outline-dark" data-sensible-nuevo>Agregar dato sensible</button>
            <?php endif; ?>
        </div>

        <?php if ($sensibles['error']): ?>
            <div class="alert alert-warning mb-0"><?= e($sensibles['error']) ?></div>
        <?php elseif (!$sensibles['keyOk']): ?>
            <div class="alert alert-warning mb-0">
                <strong>Falta la llave de cifrado.</strong> Agrega esta línea en <code>includes/config.php</code>
                (dentro del <code>return [ ... ]</code>) o define la variable de entorno <code>APP_CRYPTO_KEY</code>:
                <pre class="mb-1 mt-2 user-select-all"><code>'crypto_key' => '<?= e(sensibles_generar_key()) ?>',</code></pre>
                <span class="small">Guarda una copia de la llave en un lugar seguro: sin ella los datos no se pueden recuperar, ni siquiera desde un respaldo.</span>
            </div>
        <?php else: ?>
            <?php if (!$sensibles['datos']): ?>
                <p class="text-muted mb-2" data-sensibles-vacio>No hay datos sensibles registrados para este ítem.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-2">
                        <thead>
                            <tr>
                                <th>Qué es</th>
                                <th>Usuario / ID</th>
                                <th>Clave</th>
                                <th>Nota</th>
                                <th class="text-end">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($sensibles['datos'] as $dato): ?>
                                <tr data-sensible-id="<?= (int) $dato['id'] ?>" data-sensible-etiqueta="<?= e($dato['etiqueta']) ?>">
                                    <td class="fw-medium"><?= e($dato['etiqueta']) ?></td>
                                    <td><span class="font-monospace" data-campo="usuario"><?= $dato['tiene_usuario'] ? '••••••' : '—' ?></span></td>
                                    <td><span class="font-monospace" data-campo="valor">••••••••</span></td>
                                    <td class="small" style="white-space: pre-line" data-campo="nota"><?= $dato['tiene_nota'] ? '••••' : '—' ?></td>
                                    <td class="text-end text-nowrap">
                                        <button type="button" class="btn btn-sm btn-outline-secondary" data-sensible-accion="mostrar">Mostrar</button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary" data-sensible-accion="copiar">Copiar clave</button>
                                        <button type="button" class="btn btn-sm btn-outline-primary" data-sensible-accion="editar">Editar</button>
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-danger"
                                            data-bs-toggle="modal"
                                            data-bs-target="#confirmDeleteModal"
                                            data-delete-form="deleteSensible<?= (int) $dato['id'] ?>"
                                            data-delete-title="Eliminar dato sensible"
                                            data-delete-message="¿Eliminar «<?= e($dato['etiqueta']) ?>»? No se puede deshacer."
                                        >Eliminar</button>
                                        <form id="deleteSensible<?= (int) $dato['id'] ?>" method="post" action="/sensibles/eliminar" class="d-none">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= (int) $dato['id'] ?>">
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <form method="post" action="/sensibles/guardar" class="border rounded p-3 mb-2 d-none" data-sensible-form autocomplete="off">
                <?= csrf_field() ?>
                <input type="hidden" name="tipo" value="<?= e($sensibles['tipo']) ?>">
                <input type="hidden" name="item_id" value="<?= (int) $sensibles['itemId'] ?>">
                <input type="hidden" name="id" value="">
                <h3 class="h6" data-sensible-form-titulo>Nuevo dato sensible</h3>
                <div class="row g-2">
                    <div class="col-md-4">
                        <label class="form-label small mb-1" for="sensibleEtiqueta">Qué es *</label>
                        <input class="form-control form-control-sm" id="sensibleEtiqueta" name="etiqueta" maxlength="100" required placeholder="AnyDesk, Admin local, BIOS…" list="sensibleEtiquetas">
                        <datalist id="sensibleEtiquetas">
                            <option value="AnyDesk"><option value="TeamViewer"><option value="Admin local"><option value="BIOS"><option value="Wi-Fi"><option value="Correo"><option value="Panel web">
                        </datalist>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small mb-1" for="sensibleUsuario">Usuario / ID</label>
                        <input class="form-control form-control-sm font-monospace" id="sensibleUsuario" name="usuario" maxlength="500" autocomplete="off">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small mb-1" for="sensibleValor">Clave *</label>
                        <input class="form-control form-control-sm font-monospace" id="sensibleValor" name="valor" maxlength="2000" required autocomplete="new-password">
                    </div>
                    <div class="col-12">
                        <label class="form-label small mb-1" for="sensibleNota">Nota</label>
                        <textarea class="form-control form-control-sm" id="sensibleNota" name="nota" rows="2" maxlength="2000"></textarea>
                    </div>
                </div>
                <div class="mt-2 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-primary" data-sensible-form-guardar>Guardar</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-sensible-cancelar>Cancelar</button>
                </div>
            </form>

            <?php if ($sensibles['log']): ?>
                <details class="small">
                    <summary class="text-muted">Últimos accesos</summary>
                    <ul class="list-unstyled mb-0 mt-2">
                        <?php foreach ($sensibles['log'] as $log): ?>
                            <li>
                                <?= e(date('d/m/Y H:i', strtotime((string) $log['created_at']))) ?> —
                                <?= e($log['usuario_nombre'] ?? 'Desconocido') ?>
                                <?= e(mb_strtolower($accionLabels[$log['accion']] ?? $log['accion'])) ?>
                                «<?= e($log['etiqueta']) ?>»
                                <span class="text-muted">(<?= e($log['ip'] ?? '') ?>)</span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </details>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
