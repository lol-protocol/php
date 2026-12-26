# 🧭 Leyes de privacidad y derechos de autor: guía rápida

Tres carpetas trabajan juntas. Lo que cada una hace:

| Carpeta | 🧩 Qué es |
|---|---|
| `privacy-laws/` | Base de leyes de protección de datos (CSV maestro, app web, API en PHP, importador a MySQL / MariaDB) |
| `copyright-laws/` | Lo mismo para derechos de autor |
| `leyes-comunes/` | El código que comparten las dos (`js/`, `php/`, `data/`) y sus pruebas (`tests/`) |

## 📂 Dónde está cada cosa (en cada módulo)

- ✏️ `countries/source/` (o `jurisdictions/source/`): lo que se edita a mano. El CSV maestro y sus fuentes.
- 🏗️ `…/built/`: lo que genera `npm run build`. **No se edita.**
- 📥 `…/cache/`: textos descargados. No va a git.

## ▶️ Comandos de todos los días

Desde la carpeta del módulo (`privacy-laws/` o `copyright-laws/`):

1. `npm ci`
2. `npm test`
3. `npm run validate`
4. `npm run build` (regenera `built/`) y `npm run build:check` (comprueba que está al día)
5. Si cambiaste el CSV: `npm run changes`

Desde la raíz del repositorio:

- `node leyes-comunes/copiar-web.js` (después de editar algo en `leyes-comunes/web/`: lo copia a los dos módulos)
- `node leyes-comunes/comprobar-copias.js` (los envoltorios idénticos en los dos módulos)
- `node --test 'leyes-comunes/*.test.js'`

## 🪟 Si trabajas desde Windows

- Instala Node.js 22 y PHP 8.1 o más (lo piden el importador, la API y la caché de textos).
- Abre PowerShell en la carpeta del módulo y corre los mismos comandos de arriba.
- Las pruebas de navegador (`npm run test:e2e`) necesitan Chromium.

## 🚀 De Windows al VPS

Lo hace `leyes-comunes/despliegue/desplegar-vps.sh`: publica la web, los datos generados y la API. Se corre desde
la raíz del repositorio en **WSL** (Ubuntu dentro de Windows), que ya trae `bash`, `ssh` y `tar`.

1. 📝 `cp leyes-comunes/despliegue/.env.ejemplo leyes-comunes/despliegue/.env` y completa los `<<COMPLETAR_…>>`:
   el VPS, tu usuario y la carpeta pública del sitio. Se entra con llave SSH, sin contraseñas en el archivo.
2. 👀 `bash leyes-comunes/despliegue/desplegar-vps.sh`: solo simula y dice qué haría.
3. ✅ `bash leyes-comunes/despliegue/desplegar-vps.sh --aplicar`: respalda en `~/respaldos/` del VPS y copia.
   Nunca borra nada; el usuario del VPS necesita `sudo`.
4. 🌐 Abre `https://tu-dominio/privacy-laws/app/` y `https://tu-dominio/copyright-laws/app/`.

↩️ Para volver atrás, en el VPS: `sudo tar -xzf ~/respaldos/leyes-<fecha>.tar.gz -C <la carpeta pública>`.

## 🚫 Qué no hace

- No instala ni configura el servidor: eso es de `vps-setup/`.
- La web solo necesita un servidor de archivos. La API (`api.php`) necesita además que el sitio ejecute PHP 8.1 o más.
- No crea la base de datos: es opcional, ni la web ni la API la usan (se carga aparte con `import_database.php`).

## 📚 Más

`README.md` de esta carpeta (qué comparten y qué no), `00-CONTEXTO_IA.md` (para otra IA) y
`02-PENDIENTES.md` (lo que queda).
