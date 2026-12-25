# Contexto para otra IA · defamatory-content-review

Proyecto dentro del monorepo `lol-protocol/php`: lee [`../CLAUDE.md`](../CLAUDE.md) antes de tocar nada. Si algo difiere,
mandan ese archivo y el [`README.md`](README.md). Se responde y se documenta en español.

## Qué es
Librería PHP que detecta insultos en nombres y apellidos, y además amenazas, acusaciones y datos sensibles en textos libres,
en 33 idiomas. **Propone** una decisión; los casos `review` los resuelve una persona.

## Stack
- PHP **≥ 8.1** con `mbstring` y `ctype`; `intl` es opcional. Sin dependencias en producción y sin base de datos.
- Desarrollo: PHPUnit 10 (Composer) y PHPStan 2.1, nivel 9 (`phpstan.neon.dist`; no viene en `vendor/`).
- El tope de letras repetidas del front está en `js/`, sin dependencias; sus pruebas corren con Node 22.

## Arquitectura
- `src/DefamatoryContentReviewer.php`: la fachada para nombres (`create()`, `validateFullName()`, `decide()`).
- `src/Chat/ChatLineReviewer.php`: textos libres (`create()`, `review()`). Los temas están en `config/chat-topics/`, y los de
	biografías en `config/bio-topics/`.
- `src/Chat/Inflection/`: plurales y casos. Una clase por idioma en `Languages/` y los ayudantes en `Support/`.
- `src/Dictionary/TermNormalizer.php`: de un término a su clave de búsqueda. `all()` normaliza un diccionario de una vez, y
	`remembering()` evita repetir trabajo dentro de un mensaje (al terminar lo olvida: ningún texto queda en memoria).
- `src/Normalization/PlainNative.php`: atajo para el ruso, el ucraniano, el búlgaro y el griego corrientes, solo en esos idiomas.
- `src/Http/ModerationEndpoint.php`: la lógica del endpoint, sin superglobales. `public/moderar.php` es quien la publica.
- `src/Loader.php`: carga la librería sin Composer. Así la usan `url-routing/` y `sistema-nuevo/`.
- `config/languages/`: un diccionario por idioma. `config/messages/`: los textos que ve la persona.
- `public/router.php` y `public/demo.html`: solo para desarrollo. En la demo el endpoint es `/moderar`; publicado, `/moderar.php`.

## Decisiones que no se cambian sin preguntar
Están en `../CLAUDE.md`, sección «Decisiones de la persona». En corto:
- El idioma va siempre en tres letras (ISO 639-3: `spa`, `por`, `yue`). El cantonés es solo `yue`.
- No se tocan términos étnicos, religiosos ni de discapacidad, ni las severidades, sin revisión de un hablante nativo.
- Una regla de flexión nueva exige al menos 50 % de precisión contra UniMorph y no añadir palabras corrientes.
- No se borra código sin uso: se marca `@deprecated`. `_Garbage/` se conserva.

## Quién la usa
`phone-directory/`, `Parsing-fb-in-mas/`, `marcalibros-plataforma-pos-brand-identity/`, `sistema-nuevo/` y `url-routing/`: sus
pruebas corren también cuando cambia esta carpeta.

## Comandos, desde esta carpeta
- `composer install` y `./vendor/bin/phpunit`
- `phpstan analyse`
- `php bin/benchmark.php 2000`
- `node --test 'js/tests/*.test.js'`
- `python3 ../.github/scripts/manifiesto.py defamatory-content-review`: rehace `manifiesto.tsv`. Hay que correrlo al agregar,
	quitar o cambiar archivos (con `--comprobar` solo avisa); la CI no lo comprueba.

## Trampas conocidas
- Ningún archivo PHP o JS supera 100 líneas de código: lo comprueba `tests/FileSizeLimitTest.php`.
- En las sesiones en la nube, antes del primer `composer install`: `php .claude/scripts/composer-desde-git.php
	defamatory-content-review`, desde la raíz del repo.
- El límite de peticiones guarda su cuenta en el directorio temporal; en un servidor compartido hay que definir
	`MODERAR_LIMITES_DIR`. PHP-FPM no hereda las variables del sistema: van en nginx con `fastcgi_param` (ver el README).

Lo que falta está en [`02-PENDIENTES.md`](02-PENDIENTES.md) y la historia de cambios en [`CHANGELOG.md`](CHANGELOG.md).
