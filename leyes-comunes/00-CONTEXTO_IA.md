# 🤖 Contexto para otra IA

Monorepo `lol-protocol/php`. Estas tres carpetas son un solo proyecto con dos módulos y un núcleo compartido.
Lee primero `CLAUDE.md` de la raíz (reglas de PR, pruebas y qué no tocar).

## Stack
- JavaScript (módulos ES, Node 22) sin paso de build para la web; PHP 8.1+ sin Composer para la API, el importador
  y la caché de textos; MySQL / MariaDB para el importador. Sin dependencias en runtime.
- Pruebas: `node:test`; e2e con Playwright y Chromium.

## Arquitectura
- `privacy-laws/` y `copyright-laws/`: cada una con su CSV maestro (`countries/source/` o `jurisdictions/source/`),
  `scripts/` (envoltorios que dicen solo lo suyo), `app/` (web estática), `api.php` + `api/`, `import_database.php`.
- `leyes-comunes/js/<nombre>.js` + carpeta `<nombre>/`: núcleos de JS con fábricas `createX({...})`.
- `leyes-comunes/php/<nombre>.php` + carpeta: núcleos de PHP (`LawsImporter`, `cache-texts`, `html-to-text`, `database-check`).
- `leyes-comunes/tests/`: pruebas compartidas `define<Nombre>(ctx)`; cada módulo las llama desde `tests/<nombre>.test.js`
  y declara lo suyo en `tests/helpers/profile.js` (`P`: `urlField`, `unit`, `bundleKey`, `sample`, `freeField`, presupuestos de tamaño).
- Datos por módulo: `source/` (a mano), `built/` (generado), `cache/` (descargado, ignorado).
  Constantes: `SOURCE_DIR`, `BUILT_DIR`, `CACHE_DIR` (JS y PHP); `LAWS_DATA_DIR` las junta en una carpeta (pruebas).

## Decisiones tomadas
- Archivos de código de unas 100 líneas o menos; nombres de JS y PHP en inglés y kebab-case.
- La web no puede importar de `leyes-comunes/`: lo que `app/` y `api/` tienen igual se edita en `leyes-comunes/web/` y
  `node leyes-comunes/copiar-web.js` lo copia a los dos módulos; `app/index.html` sale de `leyes-comunes/plantillas/`. `comprobar-copias.js` vigila los envoltorios idénticos.
- La API es la misma en los dos módulos: `api/` se copia desde `web/`; las acciones salen de `BUNDLE_KEY` y `UNIT`.
- No se borra código sin uso: se marca `@deprecated`. Los PR se abren en borrador y cada sesión fusiona los suyos cuando están en verde (ver `CLAUDE.md`).

## Comandos (desde la carpeta del módulo, salvo los de la raíz)
`npm ci && npm test` · `npm run validate` · `npm run build:check` · `npm run changes -- --check --since=origin/master`
· `npm run test:e2e` (Chromium) · desde la raíz: `node leyes-comunes/comprobar-copias.js`,
`node leyes-comunes/copiar-web.js --comprobar` y `node --test 'leyes-comunes/*.test.js'` · importador: `php import_database.php --all --yes` y `php tests/database_check.php`
(con `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASSWORD`).

## Despliegue
`leyes-comunes/despliegue/desplegar-vps.sh` (simula; `--aplicar` ejecuta) copia por SSH solo `app/`, `api/`, `api.php` y `built/`
de cada módulo; la configuración va en `despliegue/.env` (ver `.env.ejemplo`). Lo prueba `leyes-comunes/desplegar-vps.test.js`.

## Límites de lo que sé
No hay secretos en estas carpetas. Los enlaces externos dependen de la red de la CI (`laws-links.yml`).
