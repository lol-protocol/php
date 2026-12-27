# 🧭 url-routing en una mirada

Dos sitios en una sola aplicación PHP: **genealogía** y **POS** (Contrastocolor). El `Host` de cada petición decide cuál se sirve, y la forma del primer segmento de la URL decide qué recurso es.

## ❓ Qué es cada carpeta

| Carpeta | Qué hay 📦 |
|---|---|
| `src/` | El código (PHP) |
| `resources/` | Datos estáticos: vistas y textos por idioma |
| `config/` | Las tablas de rutas |
| `database/` | Migraciones SQL de cada sitio |
| `var/` | Datos dinámicos (bases SQLite, cachés); no se sube a git |
| `public/` | **Lo único que ve el servidor web** |
| `bin/` | Comandos de terminal |
| `deploy/` | nginx de ejemplo y el script de despliegue |
| `docs/` | La documentación completa |

## 🪟➡️🐧 De Windows al VPS

1. 🔑 Abre PowerShell y entra al servidor: `ssh tu_usuario@IP_DEL_VPS`.
2. 📥 **La primera vez**, trae el código:

```bash
sudo install -d -o "$USER" /var/www/php
git clone https://github.com/lol-protocol/php.git /var/www/php
```

   Las siguientes veces lo trae el script de abajo. En los dos casos, entra a la carpeta: `cd /var/www/php`.
3. 🧪 Simula primero: `bash url-routing/deploy/desplegar-vps.sh` (sin argumentos **no cambia nada**).
4. 🚀 Si se ve bien: `bash url-routing/deploy/desplegar-vps.sh --aplicar`. Antes de tocar, respalda el código y las bases.
5. ✅ Comprueba que quedó bien: paso 6 de [`docs/DESPLIEGUE.md`](docs/DESPLIEGUE.md).

La primera instalación (bases, `.env`, nginx, crons) está en [`docs/DESPLIEGUE.md`](docs/DESPLIEGUE.md), paso a paso.

## 🧪 Probarlo

```bash
composer install
./vendor/bin/phpunit
```

## 🔐 Secretos

Nunca en git. Van en `.env` (copia de `.env.example`): `OWNER_TOKEN` y las contraseñas de las bases.

## 📚 Más

- 🗺️ [`docs/README_URLS.md`](docs/README_URLS.md): el esquema de URLs.
- 🤖 [`00-CONTEXTO_IA.md`](00-CONTEXTO_IA.md): para otra IA.
- 📝 [`02-PENDIENTES.md`](02-PENDIENTES.md): lo que falta.
