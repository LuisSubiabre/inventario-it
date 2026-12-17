-- Permisos "ver" por sección (equipos.ver, audio.ver, insumos.ver, gimnasio.ver).
-- Hasta ahora todo usuario veía Equipos, Audio e Insumos: se les da ese permiso
-- para que nada cambie al migrar. Gimnasio ya era visible solo con permisos de gimnasio,
-- y esas acciones incluyen verlo, así que no hace falta agregarlo.
USE inventario;

UPDATE usuarios
SET permisos = JSON_ARRAY()
WHERE rol <> 'admin' AND permisos IS NULL;

UPDATE usuarios
SET permisos = JSON_ARRAY_APPEND(permisos, '$', 'equipos.ver')
WHERE rol <> 'admin' AND NOT JSON_CONTAINS(permisos, '"equipos.ver"');

UPDATE usuarios
SET permisos = JSON_ARRAY_APPEND(permisos, '$', 'audio.ver')
WHERE rol <> 'admin' AND NOT JSON_CONTAINS(permisos, '"audio.ver"');

UPDATE usuarios
SET permisos = JSON_ARRAY_APPEND(permisos, '$', 'insumos.ver')
WHERE rol <> 'admin' AND NOT JSON_CONTAINS(permisos, '"insumos.ver"');
