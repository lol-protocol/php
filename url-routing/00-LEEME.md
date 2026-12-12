# 🧭 url-routing: lo esencial

Un solo programa en PHP que sirve **dos sitios** (genealogía 🌳 y POS 🛒). El dominio de la petición decide cuál se muestra, y el subdominio (`spa.`, `eng.`) decide el idioma.

## 🗺️ Dónde está cada cosa
| Quiero… | Voy a… |
|---|---|
| Poner el sitio en un servidor | `docs/DESPLIEGUE.md` (paso a paso) |
| Saber qué comando usar y cuándo | `docs/MANTENIMIENTO.md` |
| Ver las URLs que existen | `docs/README_URLS.md` |
| Entender el código | `00-CONTEXTO_IA.md` |
| Ver lo que falta | `02-PENDIENTES.md` |

## 🚀 Subir una versión nueva al VPS
1. 🔌 **Entra al VPS** por SSH.
2. 👀 **Simula primero** (no cambia nada):
   ```bash
   cd /var/www/php/url-routing
   ./deploy/desplegar-vps.sh
   ```
3. ✅ **Si lo que muestra te parece bien**, ejecútalo de verdad:
   ```bash
   ./deploy/desplegar-vps.sh --aplicar
   ```
   Antes de tocar nada guarda un respaldo en `/var/backups/url-routing/despliegues/`.
4. 🩺 **Comprueba** que el sitio quedó bien: `curl -s https://TU_DOMINIO/ready` debe decir `"migrations":"applied"`.

## 🪟 De tu Windows al VPS
🧩 **FALTANTE:** no consta cómo pasas tus cambios desde Windows al VPS. Lo único documentado es que el VPS se actualiza con `git pull` desde el repositorio. Cuando me cuentes tu camino (por ejemplo, qué programa usas y a qué dirección te conectas), lo agrego aquí.

## 🧪 Antes de subir, en tu equipo
```bash
composer install
./vendor/bin/phpunit
```

## ⚠️ Cuidado
- 🔐 El archivo `.env` lleva secretos: **nunca** lo subas al repositorio (ya está ignorado). El modelo está en `.env.example`.
- 🐘 La guía está probada en **Ubuntu 24.04**. En otra versión, el nombre del servicio de PHP-FPM cambia.
- 🗑️ El script de despliegue **no borra** archivos y no usa `rsync --delete`.
