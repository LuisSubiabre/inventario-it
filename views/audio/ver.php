<?php
/** @var array $item */
/** @var array $movimientos */
/** @var array|null $sensibles */
?>
<div class="page-header">
    <div>
        <h1 class="h3 mb-1"><?= e($item['codigo']) ?></h1>
        <p class="text-muted mb-0"><?= e(trim(($item['marca'] ?? '') . ' ' . ($item['modelo'] ?? '')) ?: 'Detalle del ítem') ?></p>
    </div>
    <div class="d-flex gap-2 flex-wrap align-items-center">
        <?php if (can('exportar.pdf')): ?>
            <div class="form-check form-check-inline me-1 mb-0">
                <input class="form-check-input" type="checkbox" id="exportIncluirNotas" value="1">
                <label class="form-check-label small" for="exportIncluirNotas">Incluir notas en PDF</label>
            </div>
            <a class="btn btn-outline-dark export-pdf-link" href="/export/audio-item?id=<?= (int) $item['id'] ?>">Exportar PDF</a>
        <?php endif; ?>
        <?php if (can('etiquetas.imprimir')): ?>
            <div class="dropdown">
                <button class="btn btn-outline-dark dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    Imprimir etiqueta
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                    <li>
                        <a class="dropdown-item" href="/etiquetas/imprimir-audio?id=<?= (int) $item['id'] ?>" target="_blank">Tamaño normal</a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="/etiquetas/imprimir-audio?id=<?= (int) $item['id'] ?>&tamano=cable" target="_blank">Mini (cables)</a>
                    </li>
                </ul>
            </div>
        <?php endif; ?>
        <?php if (can('audio.devolver') && $item['estado'] === 'asignado'): ?>
            <a class="btn btn-warning" href="/audio/devolver?id=<?= (int) $item['id'] ?>">Registrar devolución</a>
        <?php endif; ?>
        <?php if (can('audio.editar')): ?>
            <a class="btn btn-primary" href="/audio/editar?id=<?= (int) $item['id'] ?>">Editar</a>
        <?php endif; ?>
        <a class="btn btn-outline-secondary" href="/audio">Volver</a>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body">
        <table class="table mb-3">
            <tbody>
                <tr><th style="width:180px">Categoría</th><td><?= e($item['categoria']) ?></td></tr>
                <tr><th>Número de serie</th><td><?= e($item['numero_serie'] ?? '—') ?></td></tr>
                <tr><th>Estado</th><td><span class="badge <?= estado_badge_class($item['estado']) ?>"><?= e(estado_label($item['estado'])) ?></span></td></tr>
                <tr><th>Asignado a</th><td><?= e($item['asignado_a'] ?? '—') ?></td></tr>
                <tr><th>Ubicación</th><td><?= e($item['ubicacion'] ?? '—') ?></td></tr>
                <tr><th>Notas</th><td><?= nl2br(e($item['notas'] ?? '—')) ?>
                    <?php if (is_admin() && notas_parecen_sensibles($item['notas'] ?? null)): ?>
                        <div class="alert alert-warning small py-1 px-2 mt-2 mb-0">Estas notas parecen contener claves o accesos. Los usuarios que ven esta sección pueden leerlas: muévelas a <a href="#datos-sensibles">Datos sensibles</a> y bórralas de las notas.</div>
                    <?php endif; ?>
                </td></tr>
            </tbody>
        </table>

        <?php if (can('audio.eliminar')): ?>
            <button
                type="button"
                class="btn btn-danger"
                data-bs-toggle="modal"
                data-bs-target="#confirmDeleteModal"
                data-delete-form="deleteAudioForm"
                data-delete-title="Eliminar ítem"
                data-delete-message="¿Seguro que deseas eliminar el ítem «<?= e($item['codigo']) ?>»? Se borrará también su historial de movimientos."
            >
                Eliminar ítem
            </button>
            <form id="deleteAudioForm" method="post" action="/audio/eliminar" class="d-none">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
            </form>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/../sensibles/seccion.php'; ?>

<div class="card">
    <div class="card-body">
        <h2 class="h5">Historial de movimientos</h2>
        <?php if (!$movimientos): ?>
            <p class="text-muted mb-0">No hay movimientos registrados.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Tipo</th>
                            <th>Motivo</th>
                            <th>Detalle</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($movimientos as $mov): ?>
                            <tr>
                                <td>
                                    <?php if (!empty($mov['fecha'])): ?>
                                        <?= e(format_date($mov['fecha'])) ?>
                                    <?php else: ?>
                                        <?= e(date('d/m/Y H:i', strtotime($mov['created_at']))) ?>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge <?= $mov['tipo'] === 'devolucion' ? 'text-bg-warning' : 'text-bg-secondary' ?>">
                                        <?= e(movimiento_tipo_label($mov['tipo'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if (!empty($mov['motivo'])): ?>
                                        <?= e(motivo_devolucion_label($mov['motivo'])) ?>
                                    <?php else: ?>
                                        —
                                    <?php endif; ?>
                                </td>
                                <td><?= e($mov['detalle'] ?? '') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
