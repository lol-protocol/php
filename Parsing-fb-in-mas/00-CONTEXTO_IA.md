# Contexto para otra IA: Parsing-fb-in-mas

Carpeta del monorepo `lol-protocol/php`. Las reglas del repo están en `../CLAUDE.md`: se responde y documenta en español.

## Qué es
Lectores **sin red** de páginas de perfil ya guardadas (Facebook, LinkedIn, X/Twitter, Instagram, TikTok, YouTube, GitHub,
Pinterest, Bluesky, Threads, Mastodon, WikiTree, Find a Grave, BillionGraves, schema.org genérico), de respuestas JSON de la
API de WikiTree y de volcados de Wikidata, para un proyecto de genealogía. Nada se descarga.

## Stack
- PHP 8.3, **sin Composer**. Extensiones: `mbstring`, `dom`, `libxml` (obligatorias); `bz2`, `intl` (opcionales).
- El cruce usa el plegado fonético de `../defamatory-content-review/src` (cargador propio en `src/cargar.php`).
- Pruebas propias: `php pruebas/ejecutar.php` (temas en `pruebas/temas/*.php`, ayudas en `pruebas/ayudas/`).
- PHPStan 2.1.x más reciente, nivel `max` (`phpstan.neon.dist`).

## Arquitectura (`src/`)
- `Detector` elige el `Analizador` por dominio; cada red es una subclase (`Twitter`, `WikiTree`…) con sus constantes
  (`RED`, `DOMINIOS`…) y `extraer()`. Lo común está en `Analizador` y sus rasgos `Analizador/Campos` y `Analizador/Direccion`.
- `Metadatos` lee HTML (Open Graph, JSON-LD, microdatos) y `Fechas::normalizar` reduce las fechas.
- `Perfil` es el resultado y **el único sitio** donde se aplica la regla de privacidad: fechas, lugares y parientes solo
  salen si consta una muerte; si no, `posiblemente_vivo` es verdadero. `revision_humana` siempre es verdadero.
- `Revision` marca (no borra) el texto con 3 fuentes: filtro de difamación en modo normal, en modo biografía, y `Sensibles`.
- `Lote` (archivos, líneas de un JSONL, claves de URL, repetidos), `Exclusiones` (lista de personas excluidas), `Purga` (`linea()` y `flujo()`: quita excluidos de un JSONL).
- `Wikidata` recorre el volcado en streaming y resuelve nombres (`bin/wikidata*.php`); `WikidataEntidad` lee UNA entidad (persona, fechas, textos); `Cruce` e `IndiceCruce` empareja fallecidas entre dos JSONL.
- `Cli` reúne los ayudantes de `bin/*.php` (opciones, salida de error, códigos 1 y 2).

## Decisiones que no se cambian sin preguntar
- Privacidad por diseño: nunca correo, teléfono ni contactos; nada de personas vivas más allá de lo mínimo.
- No se borra código sin uso: se marca `@deprecated` o va a `_Garbage/` (se conserva).
- `pruebas/muestras/` son inventadas: nunca páginas ni volcados reales.
- La base legal del tratamiento **no está decidida**: no se documenta como hecho.
- Un PR por carpeta, en borrador; el autor lo fusiona con squash cuando todos los checks estén en verde.

## Comandos
- `php bin/analizar.php [--capturado=AAAA-MM-DD] [--jsonl] [--excluir=lista.txt] pagina.html|carpeta …`
- `php bin/cruzar.php a.jsonl b.jsonl`, `php bin/purgar.php entrada.jsonl --excluir=lista.txt`
- `php bin/wikidata.php volcado.json.gz --pais=Q298 --capturado=AAAA-MM-DD`, `php bin/wikidata-nombres.php …`
- `php bin/diagnostico.php [--esqueleto] pagina.html` (para páginas reales que no se leen bien)
- Comprobar: `php pruebas/ejecutar.php` y `php -d memory_limit=1G phpstan.phar analyse`.
- Desplegar a un VPS Ubuntu: `bash despliegue/desplegar-vps.sh` (simula) y `--aplicar` (copia; ver `00-LEEME.md`).
