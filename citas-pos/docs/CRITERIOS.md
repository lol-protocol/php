# Criterios: qué citas usar

Qué cita entra, en qué idioma, de quién y con qué comprobaciones. **Cinco citas del piloto están verificadas** (ver «Estado actual» más abajo); los autores de abajo siguen siendo candidatos a investigar, y este documento no contiene el texto de ninguna cita.

## Resumen

| Criterio | Recomendación | Por qué |
|---|---|---|
| **Largo** | De 6 a 20 palabras (unos 40 a 120 caracteres), una sola frase o un pareado | Con menos de 6 palabras no aparecen varias categorías. Con más de 20 no se lee bien en una tarjeta de 1080×1080 con color. |
| **Derechos** | Autores fallecidos hasta 1925 (en 2026: el año de hoy menos 101) | Con vida+100 (el plazo más largo que ofrece el filtro de `copyright-laws/`), la obra de quien murió en el año A es libre desde el 1 de enero de A+101. El validador calcula el límite con la fecha de hoy y avanza un año cada 1 de enero. |
| **Traducción** | Solo del original, y solo si la traducción es nuestra | Una traducción ajena tiene sus propios derechos aunque el original esté libre. |
| **Idioma** | Los 30 de `Listado-colores/`, con códigos de 3 letras; las oleadas de abajo fijan el orden de entrada | Un idioma se publica solo cuando tiene revisor nativo. |
| **Temas** | Palabras, nombres, traducción, color, ver | Encajan con lo que hace el etiquetador. |
| **Evitar** | Frases motivacionales, atribuidas sin fuente, políticas o religiosas, y cualquiera que parezca respaldar el producto | Son las más mal atribuidas, y un famoso «recomendando» la marca es una afirmación que no podemos sostener. |

## Derechos de autor

La heurística «fallecido hasta 1925» (en 2026; el año de hoy menos 101) cubre incluso los plazos de vida+100. Es un atajo para descartar, **no una autorización**:

- Hay que comprobar el caso en [`copyright-laws/`](../../copyright-laws/). Esa base se declara informativa y no es asesoría legal; está compilada sin revisión de abogado.
- Una **edición** moderna de un texto antiguo puede tener derechos propios (notas, ortografía modernizada, texto fijado por un editor). Se cita una edición concreta, y se prefiere una de dominio público.
- Una **traducción** ajena tiene sus propios plazos. Preferimos traducciones nuestras, revisadas por un nativo.
- Un autor fallecido hace mucho puede tener, en algunos lugares, derechos sobre su nombre o imagen. Para citas con el nombre del autor, y no con su imagen, el riesgo es bajo en autores muy antiguos, pero **se consulta** (ver `PREGUNTAS-PARA-ABOGADO.md`) antes de publicar con la marca.

**Descartados por ahora** (siguen protegidos o no son seguros en todas partes):

- **Josef Albers** (*Interacción del color*, murió en 1976) y ***Bemerkungen über die Farben*** de Wittgenstein (publicado en 1977): protegidos.
- **Wittgenstein**, en general (murió en 1951): libre con vida+70, pero no con vida+100.

## Autores candidatos

Todos fallecieron antes de 1926. **Son candidatos a investigar, sin citas verificadas.**

| Autor | Lengua original | Por qué podría servir |
|---|---|---|
| Goethe | alemán | Escribió una teoría del color (*Zur Farbenlehre*). |
| Cervantes | español | Reflexión sobre el lenguaje; el texto depende de la edición (ortografía). |
| Sor Juana Inés de la Cruz | español | Mujer y voz no europea del canon hispano. |
| Montaigne | francés | Ensayos sobre las palabras. |
| Emily Dickinson | inglés | Poemas muy breves; varios hablan de las palabras. |
| Oscar Wilde | inglés | Frases cortas, buena para una serie «solo los adjetivos». |
| Machado de Assis | portugués (Brasil) | Portugués de Brasil, un mercado editorial amplio según `Listado-paises/`. |
| Tolstói y Pushkin | ruso | Ruso, con muchas palabras anotadas. |
| Dante | italiano | Italiano. |
| Bashō | japonés | Haiku: cortos y ricos en imágenes de color. Entra en la oleada de escrituras sin espacios. |
| Poetas de la dinastía Tang (Wang Wei, Li Bai, Du Fu) | chino | Versos de cinco o siete caracteres, ricos en color. Misma oleada. |

**Estos candidatos cubren 9 de los 30 idiomas** (`eng`, `spa`, `fra`, `por`, `ita`, `deu`, `rus`, `jpn`, `zho`). Faltan por investigar candidatos para los otros 21: `nld`, `swe`, `dan`, `hin`, `pol`, `ces`, `ron`, `hun`, `ell`, `ukr`, `tur`, `fas`, `ben`, `kor`, `vie`, `tha`, `ind`, `swa`, `ara`, `heb` y `fin`.

Hay que buscar para cada uno: qué obra, qué edición, y si la edición está en dominio público. Se prefieren ediciones consultables en línea (repositorios de textos de dominio público) para que cualquiera pueda comprobar la fuente.

## Idiomas

El alcance son los 30 idiomas de [`Listado-colores/`](../../Listado-colores/), con **códigos de 3 letras** (ISO 639-3), como los que ya usa `copyright-laws/` para sus idiomas (`eng`, `spa`, `fra`, `deu`, `por`). `Listado-colores/` usa los de 2 letras, así que esta es la equivalencia:

| 3 letras · 2 letras | Idioma | 3 letras · 2 letras | Idioma | 3 letras · 2 letras | Idioma |
|---|---|---|---|---|---|
| `eng` · `en` | Inglés | `pol` · `pl` | Polaco | `jpn` · `ja` | Japonés |
| `spa` · `es` | Español | `ces` · `cs` | Checo | `kor` · `ko` | Coreano |
| `fra` · `fr` | Francés | `ron` · `ro` | Rumano | `vie` · `vi` | Vietnamita |
| `por` · `pt` | Portugués | `hun` · `hu` | Húngaro | `tha` · `th` | Tailandés |
| `ita` · `it` | Italiano | `ell` · `el` | Griego | `ind` · `id` | Indonesio |
| `deu` · `de` | Alemán | `rus` · `ru` | Ruso | `swa` · `sw` | Suajili |
| `nld` · `nl` | Neerlandés | `ukr` · `uk` | Ucraniano | `ara` · `ar` | Árabe |
| `swe` · `sv` | Sueco | `tur` · `tr` | Turco | `heb` · `he` | Hebreo |
| `dan` · `da` | Danés | `fas` · `fa` | Persa | `fin` · `fi` | Finés |
| `hin` · `hi` | Hindi | `ben` · `bn` | Bengalí | `zho` · `zh` | Chino simplificado |

`ara`, `fas`, `swa` y `zho` son los códigos ISO 639-3 de la macrolengua, que es lo que corresponde a los códigos de 2 letras de `Listado-colores/`. El **chino simplificado** se distingue por su escritura, no por el código: va en el campo `escritura` de la ficha (`Hans`).

### Orden de entrada
=======

| Oleada | Idiomas | Notas |
|---|---|---|
| 1 | `es`, `en`, `de` | Espacios entre palabras, muchos datos anotados, audiencia amplia. |
| 2 | `pt`, `it`, `fr`, `ru`, `cs` | Mismo tipo de escritura. El checo y el ruso aportan morfología rica para las piezas de «el mismo pensamiento en cuatro lenguas». |
| 3 | `ja`, `ko`, `zh`, `ar`, `he` | Otra escritura o escritura sin espacios (segmentación) o de derecha a izquierda. Cada una necesita herramientas y revisión específicas. |

Un idioma sin revisor nativo no se publica, pero puede quedar en borrador. Con etiquetas manuales, cada idioma necesita además a alguien que lo hable para etiquetar y revisar: ese es el cuello de botella real de los 30 idiomas (ver «Riesgos» en `PLAN.md`).

### Cómo se cubren los 30 idiomas

**Primero, una cita original por idioma.** Cada idioma tiene citas de autores de su propia tradición, en su lengua original. Es lo que mejor cumple «original primero» (A6 en `IDEAS.md`): no hay traducción de por medio y la fuente se puede comprobar en el idioma del lector.

**Después, una «cita ancla» traducida a los 30.** Para la pieza «el mismo pensamiento en varias lenguas» (idea 2 de `IDEAS.md`) hace falta una sola frase muy corta, que ya esté verificada en su original y que se pueda traducir sin perder el sentido. Criterios para elegirla:

- De **4 a 8 palabras**, una sola oración.
- De **dominio público** en su original, con la misma comprobación que cualquier cita.
- Con **varias categorías distintas** (al menos sustantivo, verbo y un adjetivo o adverbio), para que el color enseñe algo.
- **Sin juegos de palabras ni expresiones hechas** que no se traduzcan, y sin referencias culturales que solo un idioma entienda.
- **Traducción nuestra**, borrador hasta que un hablante del idioma la revise y firme en `datos/dinamicos/revisiones.csv` (alcance `traduccion`).

La cita ancla **no es parte del piloto**: se elige cuando haya revisores para varios idiomas.

### Piloto

El piloto es de **un solo idioma, `spa`, con 6 citas = 6 fichas**, que son las 6 citas de la prueba de coloreada contra plana (ver `PLAN.md`), y las revisa la persona que encarga el trabajo. Se pensó antes en 3 idiomas (`spa`, `eng` y `deu`), pero **no habrá revisores nativos de otros idiomas por ahora**, y el criterio para elegir los idiomas del piloto es que **alguien pueda etiquetar y revisar de verdad**, no que sean los de más datos o los de más audiencia.

Mientras no haya revisores, las citas de otros idiomas pueden prepararse como **borrador interno** (fuente, texto, etiquetas propuestas), pero **no se publican**. Cada idioma que consiga un revisor entra al piloto por el orden de la tabla de arriba.

Las **6 candidatas** del piloto están en [`datos/dinamicos/citas.json`](../datos/dinamicos/citas.json), todas `sin-verificar`: Bécquer (Rima XXI), Martí (*Versos sencillos* XXXIX), Sor Juana («A su retrato»), Darío («Canción de otoño en primavera»), Quevedo («Amor constante más allá de la muerte») y Calderón (*La vida es sueño*). Se eligieron por ser de dominio público, de entre 6 y 20 palabras, sin clíticos ni contracciones y de épocas y países distintos (España, Cuba, México y Nicaragua); tres hablan de color. Solo una es de autora, porque es la que cumple los demás criterios; ampliar la lista a más voces es una decisión abierta.

## Etiquetado: categorías

Se usa UPOS (Universal Dependencies): 17 categorías. Sus colores y su marca (el estilo de subrayado de su grupo) están en [`datos/estaticos/paleta.json`](../datos/estaticos/paleta.json), una paleta **provisional** que se puede ver en [`generado/prototipo.html`](../generado/prototipo.html); aquí solo el catálogo.

| Código | Categoría | Código | Categoría | Código | Categoría |
|---|---|---|---|---|---|
| `ADJ` | adjetivo | `INTJ` | interjección | `SCONJ` | conjunción subordinante |
| `ADP` | adposición (preposición) | `NOUN` | sustantivo | `SYM` | símbolo |
| `ADV` | adverbio | `NUM` | numeral | `VERB` | verbo |
| `AUX` | auxiliar | `PART` | partícula | `X` | otro |
| `CCONJ` | conjunción coordinante | `PRON` | pronombre | | |
| `DET` | determinante | `PROPN` | nombre propio | | |
| | | `PUNCT` | puntuación | | |

Reglas de etiquetado para las citas:

- **Las etiquetas son manuales** y las revisa una persona que hable el idioma o, mientras no haya revisión manual, el revisor automático (`bin/revisar-auto.php`: reconstruyen el texto y coinciden con un segundo etiquetador por encima de un acuerdo mínimo). La ficha de cada cita anota quién etiquetó y quién revisó. Si un día se usa un etiquetador externo o el propio Contrastocolor, la ficha dice cuál y su versión; el etiquetador de `etiquetador-pos/` solo se usa como segundo etiquetador del revisor automático (ver `REVISIONES.md`), así que tampoco ahora se escribe «etiquetado por Contrastocolor».
- **Los nombres de color** pueden partir de `Listado-colores/exportes/lexico-ud.tsv`, que ya trae su categoría UPOS, pero se revisan en contexto como cualquier otra palabra.
- **Las citas con contracciones, clíticos (*dímelo*) o compuestos largos** (alemán) van en una serie aparte, porque complican la etiqueta; no en la primera oleada.
- **Una cita con una palabra ambigua** (dos categorías posibles) anota cuál se eligió y por qué.

## Ficha de cada cita

Cada cita de [`datos/dinamicos/citas.json`](../datos/dinamicos/citas.json) tiene estos campos, y [`bin/comprobar-citas.php`](../bin/comprobar-citas.php) los valida:

| Campo | Contenido |
|---|---|
| `id` | Identificador estable: el código de idioma, un guion y letras o números (`spa-c1`). Es el que usa `datos/dinamicos/revisiones.csv`. |
| `idioma` | Código de 3 letras del original (ISO 639-3) |
| `escritura` | Solo si hace falta distinguirla, por ejemplo `Hans` en chino simplificado |
| `texto` | El texto exacto, con la ortografía de la edición citada. `null` mientras no se haya verificado. |
| `autor`, `fallecimiento` | Autor y año de su muerte (solo entran fallecidos hasta el año de hoy menos 101: 1925 en 2026) |
| `obra`, `ubicacion`, `edicion` | Obra, dónde está (verso, capítulo, página) y la edición exacta. `edicion` es `null` hasta verificar. |
| `fuentes` | Las dos o más fuentes consultadas: `nombre`, `url` (`https://`), `consultada` (`AAAA-MM-DD`) y `coincide: true` |
| `dominio_publico` | Cómo se comprobó (ver «Derechos de autor») |
| `tema` | Palabras, nombres, traducción, color… |
| `etiquetas` | Pares `[forma, categoría UPOS]`, y de dónde salen (ver «Etiquetado»). `null` hasta tener texto. |
| `estado` | `sin-verificar`, `verificada` o `descartada` |
| `por_comprobar` | Solo en `sin-verificar`: qué falta confirmar, en una lista. Obligatorio. |
| `motivo_descarte` | Solo en `descartada`: por qué. Obligatorio. |

### Reglas que el validador hace cumplir

- Una cita `verificada` tiene **texto exacto de entre 6 y 20 palabras**, **edición** y **al menos dos fuentes de sitios distintos** que coinciden con el texto. Se cuenta el dominio principal, sin mayúsculas, sin `www.` ni subdominios: `es.wikisource.org` y `en.wikisource.org` son el mismo sitio. La fecha `consultada` no puede ser posterior a hoy.
- En los idiomas que no separan las palabras con espacios (`jpn`, `tha`, `zho`; `sin_espacios` en `datos/estaticos/idiomas.json`) las palabras se cuentan por las etiquetas que no son puntuación y, si aún no hay etiquetas, con la extensión `intl` de PHP.
- Una cita `sin-verificar` dice qué falta (`por_comprobar`) y **nunca se publica**.
- Una cita de un autor fallecido después del límite (1925 en 2026) no entra, salvo como `descartada`.
- Las etiquetas, si hay, reconstruyen el texto palabra por palabra.

El validador **no comprueba que el texto coincida con la fuente**: eso lo hace una persona al verificar, y queda anotado en `fuentes`. Lo que impide es declarar «verificada» una cita sin haber anotado con qué.

### Cómo se verifica una cita

1. Se localiza la obra en una **edición de dominio público** y se anota cuál (año, editor si lo hay).
2. Se copia el texto **de esa edición**, no de una antología ni de una página de frases.
3. Se contrasta con **una segunda fuente independiente** (otra edición o un repositorio de textos de otro sitio), carácter por carácter, incluidas tildes, puntuación y mayúsculas.
4. Si las dos difieren, se decide con la edición más antigua o más fiable, y se anota la variante en `por_comprobar` o en una nota.
5. Se rellena `texto`, `edicion`, `fuentes` y `ubicacion` exacta, y solo entonces el estado pasa a `verificada`.
6. Después, el revisor de ese idioma firma `cita` en `datos/dinamicos/revisiones.csv`.

**Estado actual (19 de diciembre de 2026):** `spa-c1` (Bécquer, Rima XXI, versos 1 y 2), `spa-c3` (Sor Juana, «A su retrato», último terceto, de la edición de 1901; la segunda fuente es Wikisource, que no declara edición), `spa-c4` (Darío, «Canción de otoño en primavera», versos 1 y 2), `spa-c5` (Quevedo, «Amor constante más allá de la muerte», versos 13 y 14, de *El Parnasso español* de 1660 y con su ortografía, «ceniça»; la segunda fuente es Wikisource, modernizada y sin edición declarada) y `spa-c6` (Calderón, *La vida es sueño*, los dos últimos versos del monólogo, de la edición de 1881; la segunda fuente es el OCR de un escaneo de 1813 de archive.org, y la ficha anota las variantes de las otras ediciones) están `verificada`: su texto se copió de una edición de dominio público y coincide con una segunda fuente de otro sitio, y cada ficha anota las dos. Sus etiquetas las puso Claude (un asistente de IA) y nadie las ha revisado: no se publican hasta que una persona firme `cita` y `etiquetas` en `revisiones.csv` (el revisor automático da `dudoso` en el texto porque falta un extracto guardado de la segunda fuente). La otra, `spa-c2` (Martí), sigue `sin-verificar` y sin texto; su `por_comprobar` dice qué se encontró y qué falta. El texto de las citas **no se escribió de memoria**: La Biblioteca Virtual Miguel de Cervantes sigue sin abrirse desde el entorno de trabajo y Wikisource solo se abrió el 19 de diciembre de 2026 (ver el `por_comprobar` de cada cita); antes se usaron Project Gutenberg (por su espejo GITenberg en GitHub), los escaneos de archive.org y LiederNet.
