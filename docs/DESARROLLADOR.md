# Documentación para desarrolladores — Inventario IT y audio

Guía técnica del proyecto PHP + MySQL de inventario (equipos, audio e insumos).

---

## Stack

| Capa | Tecnología |
|------|------------|
| Backend | PHP 8.3 (tipado estricto) |
| Servidor web | Apache + `mod_rewrite` |
| Base de datos | MySQL 8.0 (PDO, `utf8mb4`) |
| PDF | Dompdf (`dompdf/dompdf`) |
| QR | Bacon QR Code (`bacon/bacon-qr-code`) |
| Frontend | Bootstrap 5.3 (CDN), CSS/JS propios en `public/` |
| Contenedores | Docker / Dev Container (`.devcontainer/`) |

Dependencias PHP: `composer install` (ver `composer.json` / `composer.lock`).

---

## Arranque local con Docker

```bash
cd .devcontainer
docker compose up --build
```

| Servicio | URL / puerto |
|----------|----------------|
| App | http://localhost:8080 |
| phpMyAdmin | http://localhost:8081 |
| MySQL | localhost:3306 |

Variables que recibe el contenedor `app`:

- `DB_HOST=db`
- `DB_NAME=inventario`
- `DB_USER=inventario`
- `DB_PASS=inventario123`

Al crear el volumen de MySQL se carga `db/schema.sql` (esquema + datos semilla).

### Usuarios de prueba (schema)

| Usuario | Contraseña | Rol |
|---------|------------|-----|
| `admin` | `admin123` | Administrador |
| `visor` | `visor123` | Usuario con solo `exportar.pdf` |

**Cambia estas contraseñas en producción.**

---

## Configuración

`includes/config.php` **no se versiona** (está en `.gitignore`) porque puede contener secretos.

```bash
cp includes/config.example.php includes/config.php
# edita config.php o configurá variables de entorno
```

Plantilla: `includes/config.example.php`

```php
return [
    'app_name' => 'Inventario IT',
    'org_name' => 'Liceo Experimental Umag',
    'base_url' => getenv('APP_BASE_URL') ?: 'http://localhost:8080', // QR sin barra final
    'db' => [
        'host' => getenv('DB_HOST') ?: '127.0.0.1',
        'name' => getenv('DB_NAME') ?: 'inventario',
        'user' => getenv('DB_USER') ?: 'inventario',
        'pass' => getenv('DB_PASS') ?: 'inventario123',
        'charset' => 'utf8mb4',
    ],
];
```

Prioriza variables de entorno (`DB_*`, `APP_BASE_URL`) frente a valores fijos.  
`base_url` se usa en los QR: `{base_url}/i/{CODIGO}`.

---

## Estructura del proyecto

```
php-inventario/
├── .devcontainer/          # Docker + Dev Container
├── .htaccess               # Rutas limpias y bloqueos
├── index.php               # Dashboard
├── login.php / logout.php
├── consulta.php            # Vista pública por código
├── equipos/ audio/ insumos/
├── categorias/ ubicaciones/
├── etiquetas/              # Impresión IT y audio
├── etiqueta/toggle.php     # JSON: etiqueta impresa
├── export/                 # PDFs + acta de entrega
├── backup/descargar.php
├── usuarios/               # Solo admin
├── includes/               # bootstrap, auth, config, db, helpers, pdf, backup
├── views/                  # Plantillas (layouts: base, auth, public, print)
├── public/                 # css, js
├── db/
│   ├── schema.sql          # Instalación nueva
│   └── migrations/         # Actualizar DB antiguas
└── docs/                   # Esta documentación
```

Patrón habitual: script PHP del módulo carga datos / procesa POST y llama a `render('vista', $data)`.

---

## Autenticación y permisos

- Bootstrap (`includes/bootstrap.php`): exige login en casi todo.
- **Excepciones públicas:** `login.php` y `consulta.php` (ruta `/i/{codigo}`).
- Sesión: `$_SESSION['user_id']`, nombre, usuario, rol, permisos.
- Contraseñas: `password_hash` / `password_verify`.

### Roles

| Rol | Comportamiento |
|-----|----------------|
| `admin` | Todos los permisos; usuarios y backup |
| `usuario` | Permisos en JSON (`usuarios.permisos`) |

Compatibilidad: rol legacy `visor` se trata como usuario con `exportar.pdf`.

### Permisos disponibles

Definidos en `available_permissions()` (`includes/auth.php`):

- `equipos.crear` / `.editar` / `.eliminar` / `.devolver`
- `audio.crear` / `.editar` / `.eliminar` / `.devolver`
- `insumos.crear` / `.editar` / `.eliminar` / `.ajustar`
- `categorias.gestionar`
- `ubicaciones.gestionar`
- `etiquetas.imprimir`
- `exportar.pdf`

Helpers: `can()`, `can_any()`, `require_permission()`, `require_admin()`, `can_write()`.

**Nota:** eliminar un usuario no afecta el inventario: no hay `created_by` / FK de usuario en ítems.

---

## Módulos y rutas

| Módulo | Rutas principales |
|--------|-------------------|
| Equipos | `/equipos`, `/equipos/crear`, `/editar`, `/ver`, `/eliminar`, `/devolver` |
| Audio | `/audio` + mismos verbos |
| Insumos | `/insumos`, crear, editar, eliminar, `/ajustar` |
| Categorías / Ubicaciones | `/categorias`, `/ubicaciones` |
| Etiquetas | `/etiquetas`, `/etiquetas/imprimir`, `/etiquetas/audio`, `/etiquetas/imprimir-audio` |
| Toggle etiqueta | `POST /etiqueta/toggle` |
| Consulta QR | `/i/{codigo}` → `consulta.php` |
| Export | `/export/equipos`, `/export/equipo`, `/export/audio`, `/export/audio-item`, `/export/insumos` |
| Acta | `/export/acta-entrega?tipo=equipo\|audio&ids=&nombre=&rut=` |
| Backup | `/backup/descargar` (admin) |
| Usuarios | `/usuarios`, crear, editar, eliminar |

Rewrite: `.htaccess` (Apache). Bloquea acceso HTTP a `includes/`, `views/`, `db/`, `vendor/`.

---

## Modelo de datos (resumen)

- **categorias** — `tipo`: `equipo` \| `insumo` \| `audio`; `codigo_prefijo` opcional.
- **ubicaciones**
- **equipos** / **audio** — código único, estado (`disponible`, `asignado`, `reparacion`, `baja`), `asignado_a`, `etiqueta_impresa`, etc.
- **insumos** — stock numérico.
- **movimientos_equipo** / **movimientos_audio** / movimientos de insumos — historial; CASCADE al borrar el ítem.
- **usuarios** — `rol`, `permisos` (JSON).

Estados y motivos de devolución: helpers en `includes/helpers.php` (`estado_label`, `motivo_devolucion_label`, etc.).

---

## Flujos técnicos relevantes

### Códigos de inventario

Al crear equipo/audio, el código se genera según el prefijo de la categoría (ej. `NB-001`). En edición el código es editable.

### Asignación / devolución

- Asignar: estado `asignado` + `asignado_a` (crear/editar) → movimiento `asignacion`.
- Devolver: páginas `devolver.php`; motivos `cambio` / `mal_estado`; nuevo estado `disponible` \| `reparacion` \| `baja`.

### QR y consulta pública

- `qr_url_inventario($codigo)` → `{base_url}/i/{codigo}`
- `qr_svg()` genera SVG en servidor (sin CDN externo para QR).
- `consulta.php` busca primero en `equipos`, luego en `audio`. Layout: `views/layouts/public.php`.

### PDF

- `includes/pdf.php` → `render_pdf()` / `pdf_layout()`
- Listados aceptan `?ids=1,2,3` vía `parse_request_ids()`.
- Acta de entrega: datos del receptor solo por query string; **no se persisten**.

### Etiqueta impresa

Columna booleana + endpoint JSON `etiqueta/toggle.php`. JS en `public/js/app.js`.

### Backup

`includes/backup.php` + `backup/descargar.php`: dump SQL por PDO (sin depender de `mysqldump`).

---

## Migraciones

Para bases ya existentes, aplicar en orden los archivos de `db/migrations/`:

| Archivo | Contenido |
|---------|-----------|
| `002_add_usuarios.sql` | Tabla usuarios |
| `003_devoluciones_equipo.sql` | Fecha/motivo en movimientos |
| `004_rol_visor.sql` | Rol visor |
| `005_permisos_usuarios.sql` | Rol usuario + JSON permisos |
| `006_codigo_prefijo.sql` | Prefijos de categoría |
| `007_audio.sql` | Módulo audio |
| `008_audio_fix_otro.sql` | Ajustes categorías audio |
| `009_etiqueta_impresa.sql` | Flag etiqueta impresa |
| `010_gimnasio.sql` | Materiales y préstamos de gimnasio |
| `011_gimnasio_hora.sql` | `fecha_prestamo` pasa a DATETIME |
| `012_gimnasio_soft_delete.sql` | Borrado lógico + `gimnasio_auditoria` |
| `013_tema_usuario.sql` | Tema visual de cada usuario (Configuración) |
| `014_login_intentos.sql` | Intentos de login fallidos (bloqueo por fuerza bruta) |
| `015_email_usuario.sql` | Correo electrónico de cada usuario (opcional, único) |
| `016_permisos_ver_seccion.sql` | Permisos para ver Equipos, Audio e Insumos a los usuarios existentes |
| `017_datos_sensibles.sql` | Datos sensibles cifrados por equipo / ítem de audio y su registro de accesos |
| `018_api_tokens.sql` | Tokens de la API de solo lectura de audio |

Instalación nueva: usar solo `db/schema.sql` (estado final consolidado).

### Seguridad

- **CSRF:** `includes/bootstrap.php` rechaza todo POST sin el token de la sesión (`includes/csrf.php`). Cada `<form method="post">` debe incluir `<?= csrf_field() ?>`; las llamadas `fetch` envían la cabecera `X-CSRF-Token` con el valor de `<meta name="csrf-token">`.
- **Login:** tras 5 fallos de un usuario (o 20 de una IP) en 15 minutos se bloquea el acceso hasta que pase la ventana. Requiere la migración 014; sin ella el login funciona, pero sin bloqueo.
- **Secciones visibles:** cada usuario ve Equipos, Audio, Insumos o Gimnasio solo con `<seccion>.ver` o alguna acción de esa sección (`can_view()` / `require_view()` en `includes/auth.php`). El menú, el panel, las exportaciones y las etiquetas siguen esa regla.
- **Permisos:** rol y permisos se releen de la base en cada petición, así que un cambio rige de inmediato y una cuenta eliminada pierde la sesión.
- **Cookie de sesión:** `HttpOnly`, `SameSite=Lax` y `Secure` cuando se sirve por HTTPS.
- **Consulta pública por QR (`/i/CODIGO`):** no muestra las notas; solo categoría, estado, asignado, serie y ubicación.
- **Datos sensibles:** claves y accesos (AnyDesk, admin local, BIOS…) van en `datos_sensibles`, no en las notas. Solo los administradores los ven, en el detalle de equipo y de audio. Usuario, clave y nota se cifran con libsodium (`includes/sensibles.php`); los valores no se imprimen en el HTML, se piden a `/sensibles/revelar` al pulsar «Mostrar» y cada consulta, alta, edición o borrado queda en `datos_sensibles_log`. No salen en listados ni PDF.
  - **Llave:** `crypto_key` en `includes/config.php` o la variable de entorno `APP_CRYPTO_KEY` (32 bytes en base64). Genérala con `php -r 'echo base64_encode(random_bytes(32)), PHP_EOL;'`. Guarda una copia aparte: el respaldo SQL contiene los datos cifrados, pero sin la llave no se pueden recuperar. Si cambias la llave, los datos guardados con la anterior dejan de poder leerse.

### API

API JSON de solo lectura para audio en `/api/v1/...` (`api/index.php`, `includes/api.php`). No usa sesión ni CSRF: cada petición se autentica con un token creado por un administrador en **Administración → API** (`/tokens-api`). Solo se guarda el hash SHA-256 del token. No expone notas ni datos sensibles. Detalle de rutas y ejemplos en [API.md](API.md).

### Gimnasio

- Tablas: `gimnasio_materiales`, `gimnasio_prestamos`, `gimnasio_prestamo_items`, `gimnasio_auditoria`
- Rutas: `/gimnasio`, `/gimnasio/materiales`, `/gimnasio/prestar`, `/gimnasio/editar`, `/gimnasio/ver`, `/gimnasio/eliminar`
- PDF: `/export/gimnasio` (reporte por fechas), `/export/gimnasio-prestamo?id=`
- Permisos: `gimnasio.materiales`, `gimnasio.prestar`, `gimnasio.editar`, `gimnasio.devolver`, `gimnasio.eliminar` (+ `exportar.pdf`)
- El stock baja al prestar y sube al devolver (parcial o total). Editar ajusta stock por diferencia de cantidades y deja auditoría `edicion`. Al eliminar, el pendiente vuelve al stock; queda `eliminado_at` + fila en `gimnasio_auditoria`.
- Zona horaria de la app: `America/Punta_Arenas` (`date_default_timezone_set` en bootstrap).

---

## Despliegue en producción

1. PHP ≥ 8.3 con `pdo_mysql` (y `zip` recomendado).
2. Apache con `AllowOverride All` y `mod_rewrite`, o equivalente en nginx.
3. MySQL 8; importar `schema.sql` o migrar.
4. `composer install --no-dev`.
5. Configurar `DB_*` y `APP_BASE_URL` (HTTPS público correcto para QR).
6. No exponer `includes/`, `db/`, `vendor/` ni `views/` por HTTP (el `.htaccess` ya lo bloquea en Apache).
7. Cambiar contraseñas semilla; no commitear secretos reales en `config.php`.
8. Respaldos periódicos vía `/backup/descargar` o dump del hosting.

---

## Frontend

| Archivo | Uso |
|---------|-----|
| `public/css/app.css` | Estilos app autenticada |
| `public/css/consulta.css` | Página pública QR |
| `public/css/print-labels.css` | Impresión de etiquetas |
| `public/js/app.js` | Selección export/acta, modales, toggle etiqueta |
| `public/js/labels.js` | Flujo de impresión de etiquetas |

Al cambiar JS/CSS, conviene subir el query `?v=` en el layout para evitar caché del navegador.

---

## Extender el sistema

Ideas habituales:

1. Nuevo permiso en `available_permissions()` + `permission_groups()`.
2. Nueva migración SQL en `db/migrations/` y actualizar `schema.sql`.
3. Nueva ruta limpia en `.htaccess`.
4. Vista en `views/` + controlador en la carpeta del módulo.
5. Reutilizar `render_pdf()` / `parse_request_ids()` / helpers de estados.

Mantener textos de UI en español y el mismo patrón de permisos/flash/redirect.

---

## Documentación relacionada

- [Manual de usuario](USUARIO.md)

---

*Última actualización alineada al código del repositorio.*
