# 🤖 Contexto para otra IA: `marketing/`

Textos y recursos gráficos de conce.com (genealogía). Lee antes el `CLAUDE.md` de la raíz. El detalle está en `README.md`.

## Stack
Markdown y SVG. PHP sin dependencias para `render.php` y las pruebas (la CI usa 8.3).

## Arquitectura
- `frases.md`: la fuente, en español. `idiomas/<código>.md`: las traducciones de su parte madura.
- `config.json`: el nombre de la marca. En los textos va el marcador `[Marca]`.
- `render.php`: escribe en `dist/` (fuera de git) las copias con la marca. Nunca cambia los originales.
- `VERIFICACION.md`: qué frase respalda el producto y cuál no.
- `iconos/vista-previa.svg`: se genera con `php marketing/iconos/vista-previa.php`.

## Reglas
- No inventes cifras, plazos ni escasez. Una frase que afirma algo del producto se verifica antes de publicarla.
- Las frases sobre hallazgos o parientes son condicionales: solo si es cierto para esa persona.
- Las secciones se reconocen por su **posición**: si añades, quitas o mueves una, hazlo en los 16 archivos.
- Si cambia la marca aquí, cambia también `SITE_NAME_GENEALOGY` en el `.env` de `url-routing/`.

## Interruptores (opcional)
`php marketing/render.php --interruptores=interruptores`, desde la raíz, quita de las copias las secciones que `gen.marketing` tenga apagadas.

## Comandos (desde la raíz)
- `php marketing/render.php --check`
- `php marketing/pruebas/ejecutar.php`
