# Manual de usuario — Inventario IT y audio

Guía para quienes usan el sistema día a día (inventario de equipos informáticos, audio e insumos).

---

## Acceso

1. Abre la dirección del sistema en el navegador.
2. Ingresa tu **usuario** y **contraseña**.
3. Si no tienes acceso, pide a un administrador que te cree una cuenta y te asigne permisos.

Al cerrar sesión usa **Cerrar sesión** en el menú.

---

## Qué puedes hacer según permisos

El administrador define qué secciones puedes ver (Equipos, Audio, Insumos, Gimnasio) y qué acciones tienes habilitadas en cada una. Las secciones a las que no tienes acceso no aparecen en el menú ni en el panel de inicio.

| Área | Acciones típicas |
|------|------------------|
| Equipos | Ver, crear, editar, eliminar, registrar devoluciones |
| Audio | Igual que equipos, para micrófonos, cables, etc. |
| Insumos | Ver, crear, editar, eliminar, ajustar stock |
| Categorías / Ubicaciones | Mantener los catálogos |
| Etiquetas | Imprimir etiquetas y marcar si ya se imprimieron |
| Exportar PDF | Listados, ficha de un ítem y acta de entrega |

Si solo puedes consultar, verás los listados y detalles, pero no los botones de crear o editar.

---

## Inicio (panel)

Tras iniciar sesión verás un resumen del inventario (cantidades, estados, etc.). Desde el menú superior puedes ir a cada sección.

---

## Equipos y Audio

Ambas secciones funcionan de forma similar.

### Listado

- Busca por código, marca, modelo, serie o persona asignada.
- Filtra por categoría, estado, ubicación o si la etiqueta está impresa.
- El **código** abre el detalle del ítem.
- En **Acciones** puedes ver el detalle, editar (si tienes permiso) o registrar una devolución si está asignado.

### Crear un ítem

1. Pulsa **Nuevo equipo** o **Nuevo ítem**.
2. Elige la **categoría** (el código se genera según el prefijo, por ejemplo `NB-003`).
3. Completa marca, modelo, serie, estado, ubicación y notas. No pongas claves ni accesos en las notas: las ve cualquier usuario con acceso a la sección. Usa **Datos sensibles** (ver abajo).
4. Si el estado es **Asignado**, indica a quién se entrega.
5. Guarda.

### Datos sensibles (solo administradores)

En el detalle de un equipo o ítem de audio, la tarjeta **Datos sensibles** guarda claves y accesos (AnyDesk, admin local, BIOS, Wi-Fi…). Solo la ven los administradores, se guarda cifrada y no aparece en el código QR, en los listados ni en los PDF.

- **Agregar dato sensible:** indica qué es, el usuario o ID (opcional), la clave y una nota.
- **Mostrar** revela los valores por 1 minuto; **Copiar clave** la copia al portapapeles.
- Cada vez que alguien ve, crea, edita o elimina un dato queda registrado en **Últimos accesos**.
- Si las notas de un ítem parecen contener claves, el administrador ve un aviso para moverlas.

### Editar

Desde el detalle, pulsa **Editar**, cambia lo necesario y guarda. Los cambios de estado o asignación quedan en el historial de movimientos.

### Estados

| Estado | Significado |
|--------|-------------|
| Disponible | En bodega / libre para usar |
| Asignado | Entregado a alguien |
| En reparación | Fuera de servicio temporal |
| Baja | Ya no forma parte del inventario activo |

### Devolver un ítem asignado

1. Abre el ítem (o usa **Devolver** en Acciones).
2. Indica el motivo y el nuevo estado (disponible, reparación o baja).
3. Confirma. Se limpia “asignado a” y queda registrado en el historial.

### Eliminar

Solo si tienes permiso. Borra el ítem y su historial. Úsalo con cuidado; en muchos casos es mejor dejarlo en **Baja**.

---

## Gimnasio

Control de préstamos de material deportivo (petos, balones, conos, pesas, etc.) a funcionarios.

1. En **Materiales** (si tienes permiso) defines el catálogo y el stock disponible.
2. **Nuevo préstamo:** indica funcionario, RUT (opcional), fecha y hora (Punta Arenas, Chile) y cantidades de cada material.
3. Al abrir el préstamo puedes registrar la **devolución** (parcial o total) indicando cuántas unidades vuelven; puedes añadir un **comentario** (estado del material, observaciones). El stock se actualiza automáticamente y el comentario queda en el historial.

Estados: Prestado · Devolución parcial · Devuelto.

**PDF:** con permiso de exportar puedes generar un reporte por rango de fechas (botón Exportar PDF en el listado) o el PDF de un préstamo puntual (desde el listado o el detalle).

**Corregir:** si te equivocaste en cantidades (ej. 5 balones en vez de 4) o en los datos del funcionario, usa **Corregir**. El stock se ajusta solo y la corrección queda en auditoría. No puedes bajar la cantidad por debajo de lo ya devuelto.

**Eliminar:** con permiso puedes quitar un préstamo del listado. No se borra del todo: queda en el historial de auditoría y, si había material pendiente, vuelve al stock.

---

## Insumos

Son materiales con **stock** (cables, tóner, etc.), no equipos individuales con código de inventario.

- **Crear / editar:** datos básicos y categoría.
- **Ajustar:** suma o resta existencias (entradas, salidas o correcciones). Cada ajuste queda registrado.

---

## Categorías y ubicaciones

- **Categorías:** tipos de equipo, audio o insumo. En equipos/audio pueden tener un **prefijo de código** (NB, MIC, etc.).
- **Ubicaciones:** salas, bodegas u oficinas donde se guarda o usa el material.

Conviene definirlas antes de cargar muchos ítems.

---

## Etiquetas e impresión

### Equipos (con QR)

1. Ve a **Etiquetas**.
2. Selecciona los equipos.
3. Imprime. Cada etiqueta incluye datos del ítem y un **código QR**.

El QR lleva a una página pública con la ubicación y datos del ítem (no requiere login). Útil para escanear desde el celular.

### Audio (etiquetas pequeñas)

En **Etiquetas → Audio** (o la ruta de etiquetas de audio) puedes imprimir etiquetas compactas **sin QR**.

### Marcar etiqueta impresa

En el listado o en la sección de etiquetas hay un interruptor para indicar si la etiqueta ya se imprimió. Así filtras pendientes vs. ya impresas.

---

## Exportar a PDF

En los listados de Equipos, Audio e Insumos (si tienes permiso):

- **Exportar todos:** PDF con el filtro actual (o todo el listado).
- **Exportar seleccionados:** marca checkboxes y genera el PDF solo de esos ítems.
- Desde el detalle de un equipo o ítem de audio también puedes exportar su ficha.

---

## Acta de entrega

Sirve para que un funcionario firme al recibir material. **No se guarda en la base de datos**; solo genera un PDF.

1. En Equipos o Audio, selecciona uno o más ítems.
2. Pulsa **Acta de entrega**.
3. Indica el **nombre** y el **RUT** de quien firma.
4. Se descarga el PDF con el listado, tus datos como quien entrega y espacios para firma.

Imprímelo y pide la firma manuscrita.

---

## Consulta pública por QR

Al escanear el QR de una etiqueta de equipo se abre una página con:

- Código y tipo
- Ubicación actual
- Estado, categoría, serie y notas relevantes

No pide contraseña. Si estás logueado, puede ofrecer un enlace para abrir el ítem dentro del sistema.

---

## Usuarios (solo administrador)

En **Usuarios** el administrador puede:

- Crear cuentas (nombre, usuario, contraseña, rol).
- Asignar permisos a usuarios no administradores.
- Editar o eliminar usuarios (no puede eliminarse a sí mismo ni al único admin).

**Importante:** eliminar un usuario **no borra** los equipos, audio o insumos que haya cargado. Solo elimina su acceso al sistema.

### Roles

| Rol | Descripción |
|-----|-------------|
| Administrador | Acceso completo, usuarios y respaldo |
| Usuario | Solo lo que se marque en permisos |

---

## Respaldo SQL (solo administrador)

En el menú o en Usuarios hay **Respaldo SQL**. Descarga un archivo `.sql` con la estructura y los datos.

Guárdalo en un lugar seguro: incluye usuarios y contraseñas hasheadas. Úsalo ante migraciones de servidor o por precaución periódica.

---

## Consejos prácticos

1. Mantén actualizada la **ubicación** y el **estado**; facilita encontrar el material.
2. Usa **devolución** en lugar de solo cambiar el estado a mano cuando corresponda.
3. Marca las etiquetas como impresas para no reimprimir de más.
4. Genera el **acta de entrega** cuando entregues varios ítems a la vez.
5. Si algo no aparece en el menú, es por permisos: consulta al administrador.

---

## Problemas frecuentes

| Situación | Qué hacer |
|-----------|-----------|
| No puedo editar o crear | Pedir el permiso correspondiente |
| No encuentro un ítem | Revisar filtros o buscar por código |
| El QR no abre nada | Comprobar que el sistema esté publicado con la URL correcta |
| Olvidé la contraseña | Pedir al administrador que la restablezca |

---

*Sistema de inventario IT y audio · Liceo Experimental Umag*
