# Inventario IT y audio

Sistema web en PHP + MySQL para gestionar inventario de equipos informáticos, audio e insumos (Liceo Experimental Umag).

## Documentación

| Audiencia | Documento |
|-----------|-----------|
| Usuario final | [docs/USUARIO.md](docs/USUARIO.md) |
| Desarrollador | [docs/DESARROLLADOR.md](docs/DESARROLLADOR.md) |

## Arranque rápido (Docker)

```bash
cp includes/config.example.php includes/config.php
cd .devcontainer
docker compose up --build
```

- Aplicación: http://localhost:8080  
- phpMyAdmin: http://localhost:8081  

`includes/config.php` es local y no se sube a Git (ver `.gitignore`). Usa `config.example.php` como plantilla.

Usuarios semilla: `admin` / `admin123` y `visor` / `visor123` (cambiar en producción).

## Stack breve

PHP 8.3 · Apache · MySQL 8 · Dompdf · Bacon QR Code · Bootstrap 5
