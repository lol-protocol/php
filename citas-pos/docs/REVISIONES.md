# Registro de revisiones

[`revisiones.csv`](../datos/dinamicos/revisiones.csv) anota quién ha revisado qué. Es el mismo formato que el de [`Listado-colores/`](../../Listado-colores/README.md) (sección «Revisión por hablantes nativos»), para que quien ya revisó allí sepa cómo hacerlo aquí, con las citas en lugar de los colores. **Ninguna persona ha revisado nada todavía**: las únicas filas son las del revisor automático. Hoy el único revisor previsto es la persona que encarga el trabajo, y solo para `spa`; no habrá revisores nativos de otros idiomas por ahora.

Para revisar en español, sigue la [guía de revisión](GUIA-REVISION.md): qué se mira, las convenciones de etiquetado y cómo dejar tus filas.

Una cita no se publica en un idioma hasta que su traducción y sus etiquetas tengan una revisión `correcta` de una persona que hable ese idioma (ver `README.md`, reglas 2 y 3). Por decisión de quien encarga el trabajo no habrá revisión manual por ahora: la puerta de la cita y de las etiquetas la puede pasar el [revisor automático](#revisor-automático), y las traducciones siguen siendo borrador.

## Columnas

| Columna | Qué es |
|---|---|
| `idioma` | Código de 3 letras, de [`datos/estaticos/idiomas.json`](../datos/estaticos/idiomas.json) (`spa`, `eng`, `deu`…). |
| `alcance` | Qué se revisa: `cita` (que el texto coincida con la fuente y la edición citadas), `traduccion` (la traducción de la cita) o `etiquetas` (la categoría de cada palabra). |
| `elemento` | El id de la cita (o de la frase de prueba del prototipo). Empieza por el código del idioma, por ejemplo `spa-1`. |
| `veredicto` | `correcto` (no hay nada que cambiar), `corregir` (hay un cambio; va en la nota), `corregido` (ya aplicado por quien mantiene el proyecto) o `dudoso` (hay una duda; va en la nota). |
| `revisor` | Nombre o alias de quien revisa. Si quieres dejar constancia de tu relación con el idioma (lengua materna, nivel), ponla aquí o en la nota. |
| `fecha` | `AAAA-MM-DD`. |
| `nota` | Obligatoria con `corregir` y `dudoso`: qué cambiar, o de qué dudas. |

## Reglas

- Idioma, alcance, elemento y veredicto tienen que existir; revisor y fecha son obligatorios.
- Una fila por revisor, idioma, alcance y elemento: si vuelves a revisar, edita tu fila (el historial queda en git).
- El orden de las filas no importa.
- **Un «corregir» o un «dudoso» bloquea la publicación, venga de quien venga.** El generador solo crea las piezas de una cita si su texto y sus etiquetas tienen al menos un «correcto» o «corregido» **y ninguna fila abierta** («corregir» o «dudoso») de ningún revisor. Un «correcto» de Ana no tapa el «corregir» de Bob: hasta que quien mantiene el proyecto aplique la corrección y cambie esa fila a «corregido» (o su autor la edite), la cita no sale.
- Un elemento de un idioma solo se puede revisar con el código de ese idioma: `spa-1` va con `spa`.
- Quien mantiene el proyecto aplica las correcciones a los datos y cambia esas filas de `corregir` a `corregido`.

## Revisor automático

[`bin/revisar-auto.php`](../bin/revisar-auto.php) deja en este mismo registro lo que una máquina puede comprobar, con el revisor `auto:revisar-auto` y la fecha, y la herramienta en la nota. No sustituye el juicio de una persona sobre el sentido ni sobre una traducción: comprueba lo mecánico.

- **Alcance `cita`** (solo en citas `verificada`): `correcto` si al menos dos fuentes de **dominios distintos** traen un `extracto` (una ruta bajo `datos/` con el texto bajado por [`bin/bajar-fuente.php`](../bin/bajar-fuente.php)) que contiene el texto exacto de la cita; dos fuentes con el mismo extracto (el mismo archivo o una copia) son un solo texto y cuentan como una. Solo se ignoran los saltos de línea y los espacios repetidos: la puntuación y las tildes cuentan. Si no, `dudoso`, con lo que falló.
- **Alcance `etiquetas`**: las etiquetas deben reconstruir el texto y coincidir, palabra por palabra y en su lugar, con las de un **segundo etiquetador independiente** (`datos/dinamicos/segundo-etiquetador.json`, con su `herramienta` y las `etiquetas` por id; ver [Segundo etiquetador](#segundo-etiquetador)). Con el acuerdo mínimo (90 % por defecto, `--min-acuerdo=`) es `correcto`; con menos, `dudoso` y la nota nombra las palabras que difieren. Sin ese archivo no pone fila de etiquetas.
- **Nunca levanta el bloqueo de una persona.** Si alguien dejó un elemento en `corregir` o `dudoso`, el revisor automático no escribe nada sobre él, y solo edita su propia fila (una por alcance y elemento). Un `dudoso` suyo bloquea como cualquier otro hasta que lo resuelva quien mantiene el proyecto, o hasta que el propio revisor, tras corregirse los datos, lo cambie a `correcto`.

```bash
php citas-pos/bin/revisar-auto.php              # muestra qué filas pondría o cambiaría
php citas-pos/bin/revisar-auto.php --escribir   # las escribe en revisiones.csv
php citas-pos/bin/revisar-auto.php --comprobar  # sale con 1 si hay filas por poner o cambiar
```

- **No deja aprobaciones obsoletas.** Un `correcto` suyo que ya no se puede volver a comprobar (la cita dejó de estar verificada, perdió el texto o las etiquetas, o falta el segundo etiquetador) pasa a `dudoso` la próxima vez que corre con `--escribir`, y `--comprobar` lo avisa como `OBSOLETA`. Correrlo sin el segundo etiquetador baja, por tanto, las aprobaciones de etiquetas hasta que vuelva a correr con él.

Hoy hay cinco citas verificadas (`spa-c1`, `spa-c3`, `spa-c4`, `spa-c5` y `spa-c6`): sus etiquetas salen `correcto` (93,3 %, 92,6 %, 100 % y 100 % de acuerdo) salvo las de `spa-c5`, que salen `dudoso` (78,6 %, por la ortografía antigua) y su texto `dudoso`, porque ninguna tiene extractos de dos sitios distintos con el texto exacto. Así que ninguna se publica hasta que una persona firme su texto.

## Segundo etiquetador

[`bin/segundo-etiquetador.php`](../bin/segundo-etiquetador.php) genera `datos/dinamicos/segundo-etiquetador.json` con el etiquetador en español de [`etiquetador-pos/`](../../etiquetador-pos/) (un perceptrón entrenado con UD_Spanish-AnCora, Python 3.10 o más sin dependencias). Lo llama una vez por frase (`python3 etiquetar.py --formato json`, con el texto por la entrada estándar) y guarda una categoría por trozo del texto, en la misma forma que las etiquetas a mano.

```bash
php citas-pos/bin/segundo-etiquetador.php                # etiqueta y reescribe el archivo
php citas-pos/bin/segundo-etiquetador.php --comprobar    # sale con 1 si el archivo guardado no es el que sale (lo corre la CI)
php citas-pos/bin/segundo-etiquetador.php --etiquetador=<carpeta> --python=<ejecutable>   # por omisión, ../etiquetador-pos y python3
php citas-pos/bin/segundo-etiquetador.php --segundos=<n>   # cuánto se espera al etiquetador por frase antes de pararlo (120)
```

- **Qué etiqueta:** las citas en `spa` que tienen texto, en cualquier estado, y las frases de prueba en `spa` del prototipo. Solo español, porque es lo único que el etiquetador sabe hoy; las citas y frases de otros idiomas no salen, y el revisor automático no pone fila de etiquetas para ellas.
- **Por qué un archivo y no una llamada en cada uso:** así `render.php` y `revisar-auto.php` siguen siendo PHP sin dependencias, y lo que dijo la máquina queda a la vista en git. La CI comprueba que el archivo esté al día, también cuando cambia `etiquetador-pos/` o su léxico de colores.
- **La herramienta** lleva la huella (SHA-256, 12 caracteres) del modelo, así que la nota del revisor dice con qué modelo comparó.
- **Contracciones:** el etiquetador parte *del* en *de* + *el* y *hacerlo* en *hacer* + *lo*, pero aquí cada palabra va entera, así que el trozo se queda con la categoría de su primera parte (*del* → `ADP`) y se anota en `contracciones`. Las citas del piloto evitan contracciones y clíticos ([guía](GUIA-REVISION.md)); si una los tiene, el desacuerdo que salga es de esa convención.
- **Al correr, muestra el acuerdo** con las etiquetas a mano de cada frase que las tiene. Con el modelo de hoy, las dos frases de prueba en español coinciden en todas sus palabras (9 de 9 y 19 de 19). Son frases escritas para la paleta, no citas: con texto literario o en segunda persona acierta menos (ver el README de `etiquetador-pos/`), así que un acuerdo bajo en una cita apunta a revisar, no a que la etiqueta a mano esté mal.
- **No se copian las etiquetas de aquí a la cita.** Si las etiquetas a mano salieran de este archivo, el acuerdo sería siempre del 100 % y el revisor automático dejaría de comprobar nada.

## Cómo añadir una revisión

1. Añade tus filas al final de `datos/dinamicos/revisiones.csv`, en un PR o pasándoselas a quien mantiene el proyecto.
   Si lo editas en Windows, vale guardarlo con BOM o con saltos de línea CRLF: se leen igual (al escribirlo, `revisar-auto.php` lo deja sin BOM y con LF).
2. Comprueba el registro:

   ```bash
   php citas-pos/bin/comprobar-revisiones.php
   ```

   La CI lo corre en cada PR que toque esta carpeta.

Hoy lo único revisable son las **etiquetas de las frases de prueba** del prototipo (`spa-1`, `spa-2`, `eng-1`, `eng-2`, `deu-1`, `deu-2`, con alcance `etiquetas`). Sin revisores de otros idiomas, solo tienen quién las revise las de `spa`; las de `eng` y `deu` esperan a que aparezca alguien. De las 6 citas candidatas (`spa-c1` a `spa-c6`, en `datos/dinamicos/citas.json`), **`spa-c1`, `spa-c3`, `spa-c4`, `spa-c5` y `spa-c6` ya tienen texto y etiquetas** y se pueden revisar con alcance `cita` (contra las dos fuentes que anota su ficha) y `etiquetas`; la otra todavía no tiene texto, así que no hay nada que revisar en ellas.

## Qué no hace

- No comprueba quién es el revisor ni su relación con el idioma. Un `correcto` es el juicio de una persona, no una garantía.
- No hay un visor para revisar en el navegador. `Listado-colores/` tiene uno (`visor-revision.html`, generado desde `visor-plantilla.html`) que se podría adaptar si el número de revisores lo justifica.
- Con 30 idiomas, el cuello de botella es contar con quien hable cada uno (ver «Riesgos» en [`PLAN.md`](PLAN.md)). Este registro solo deja constancia de lo que ya se revisó.
