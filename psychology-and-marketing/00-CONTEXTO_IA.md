# Contexto para otra IA: psychology-and-marketing

## Qué es

Carpeta de documentación de un monorepo (`lol-protocol/php`). 16 documentos Markdown numerados más `README.md`.
Sin código, sin dependencias, sin CI propia. Idioma: español (algunos términos técnicos en inglés).

## Estructura

- `README.md`: índice y rutas por rol (PM, diseño, marketing, producto, dirección).
- `01`-`07`: psicología cognitiva, neuromarketing ético, UX, conversación, engagement, investigación, implementación.
- `08`-`12`: plantillas, FAQ, ética en zona gris, transformación organizacional, métricas.
- `13`-`16`: dilemas avanzados, psicología del usuario, lista de lanzamiento, conflictos internos.
- Cada documento enlaza al anterior y al siguiente (`Lectura previa` / `Siguiente`) y termina en `README.md`.

## Decisiones

- La ética es transversal: no se vende como característica de producto.
- No se afirman cifras sin fuente: si un número es un umbral o un ejemplo, se dice.
- Sin datos de personas reales.

## Comandos (desde la raíz del repositorio)

- `python3 .github/scripts/comprobar-enlaces-md.py`: comprueba que los enlaces relativos de los `.md` existan.
- No hay pruebas propias. `CLAUDE.md` de la raíz manda: un PR por carpeta, en borrador, y fusiona la persona.
