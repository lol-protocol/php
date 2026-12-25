# Fuentes

Los SVG llevan sus fuentes dentro, como `@font-face` con archivos `woff2` en base64, así que no dependen de lo que tenga instalado quien los abra. Son libres (licencia OFL, con su texto en `fuentes/`; el origen, la versión y lo que se les hizo están en [`fuentes/licencias/ORIGEN.md`](../fuentes/licencias/ORIGEN.md)):

| Familia | Quién la usa | Caras |
|---|---|---|
| Source Serif 4 | `clasica` y `tipografica` | normal y cursiva, peso 400 |
| Inter | `sobria` | normal, pesos 400 y 700 |

Cada cara está cortada en **trozos por alfabeto**, cada uno con su `unicode-range`: las letras básicas (U+0020–007E), el resto del latín (tildes, `¿ ¡ « » · —`), el latín extendido (`ł ş č ő`…), el vietnamita, el griego, el griego politónico (solo en Inter), el cirílico y el cirílico extendido. Una pieza incrusta solo los trozos que sus textos necesitan: un texto en español lleva los dos primeros de cada cara, no la fuente entera, y el griego o el cirílico solo pesan si el título los usa. Por eso un SVG ocupa unos 20–60 KB y no más de 100.

Lo que ninguna de las dos fuentes tiene (hebreo, árabe, devanagari…; el chino, japonés y coreano corrientes los traen los paquetes de [Japonés, coreano y chino incluidos](#japonés-coreano-y-chino-incluidos), solo a trazos) sale con la fuente de reserva del visor, y el generador avisa por libro qué letras faltan (`LetrasSinFuente::noCubiertas()`). Para algunos de esos alfabetos hay una salida: ver [Alfabetos sin fuente](#alfabetos-sin-fuente).

## Texto a trazos (`--trazos`)

Algunos programas ignoran las fuentes incrustadas en un SVG: CairoSVG, por ejemplo, las cambia por otras, y lo mismo pueden hacer Inkscape y algunos lectores de ebook. Con `--trazos` el texto no se escribe con la fuente sino como contornos, y la pieza no depende de ninguna:

```bash
php bin/generar.php ejemplos/entradas/platon-apologia.json --trazos
```

Cada letra es un trazado definido una sola vez en `<defs>` (con `fuentes/contornos/*.json.gz`, generados por `herramientas/preparar-fuentes.py`) y colocado con `<use>`. Se ve igual que con la fuente en Chromium y en CairoSVG, y una imprenta que pide el texto convertido a trazos lo recibe ya hecho. A cambio, el texto no se puede seleccionar ni buscar (la descripción accesible de cada SVG sigue teniéndolo) y aplica el mismo kerning que la medida del texto. Sirve para los mismos alfabetos que las fuentes.

## Japonés, coreano y chino incluidos

Con el texto a trazos (`--trazos`, o solos cuando una letra no está en la fuente) el proyecto ya trae contornos de estos alfabetos en `fuentes/cjk/` (unos 2,5 MB, de Noto Sans, licencia OFL), sin necesidad de traer una fuente:

| Paquete | Qué trae | Letras |
|---|---|---|
| `ja` | hiragana, katakana, puntuación y los kanji de nivel 1 de JIS X 0208 | 3259 |
| `ko` | las sílabas de hangul de KS X 1001 | 2350 |
| `zh` | los hanzi de nivel 1 de GB2312 que `ja` no trae (los simplificados) | 2044 |

Cubren el japonés corriente, el coreano de uso corriente y el chino simplificado corriente. Límites: las letras que comparten el chino y el japonés salen con la forma japonesa; el chino tradicional solo sale si sus letras están en `ja`; las letras raras (kanji de nivel 2, hanja, nombres propios poco comunes) no están, y el generador avisa cuáles. Para esas, o para otra fuente, valen los contornos propios de abajo, que mandan sobre los del paquete. El texto en estos alfabetos no se parte por palabras, así que una línea puede cortar con un signo de puntuación solo en la última. `herramientas/paquete-cjk.py` los arma (ver su cabecera). Ejemplo: `ejemplos/entradas/basho-oku-no-hosomichi.json`.

## Alfabetos sin fuente

Para lo que los paquetes no traen (o para una fuente distinta), meter en el repositorio una fuente de chino o de japonés pesaría decenas de megas. En su lugar, el proyecto saca los contornos de **una fuente que ya tengas** (por ejemplo Noto Sans CJK, de licencia libre), solo de las letras que tus libros usan:

```bash
pip install -r herramientas/requirements.txt
python3 herramientas/glifos-extra.py NotoSansTC-Regular.otf datos/extra/chino.json --lista libros.csv
php bin/generar.php --lista=libros.csv --trazos
```

`--lista` toma del CSV (o del JSON) las letras que las fuentes del proyecto no tienen; también vale `--texto "道德經"`. Con esos contornos el generador dibuja las letras (solo con `--trazos`: una fuente incrustada no se puede componer con ellas) y **mide el texto con su ancho real**, así que un título en chino no se sale de la portada. Los `.json` van en `datos/extra/` o en otra carpeta que pases con `--extra=carpeta` (útil si la licencia de tu fuente no permite redistribuir sus contornos). Sin ellos el generador avisa de las letras y las deja en blanco.

Sirve para los alfabetos que se escriben letra a letra y de izquierda a derecha (chino, japonés, coreano). Esto sirve para los alfabetos que se escriben letra a letra y de izquierda a derecha (chino, japonés, coreano). Para los demás, ver abajo.

### Árabe, hebreo y devanagari: palabras ya compuestas

En esos alfabetos una letra cambia de forma según las vecinas (árabe, devanagari) o se escribe de derecha a izquierda (hebreo, árabe): no basta con un contorno por letra. Para ellos, el mismo script compone **cada palabra de antemano con HarfBuzz** (el motor de formas de letras de los navegadores) y guarda la palabra entera, con sus letras ya colocadas:

```bash
pip install -r herramientas/requirements.txt
python3 herramientas/glifos-extra.py NotoSansArabic-Regular.otf datos/extra/arabe.formas.json --formas --lista libros.csv
python3 herramientas/glifos-extra.py NotoSansHebrew-Regular.otf datos/extra/hebreo.formas.json --formas --lista libros.csv
python3 herramientas/glifos-extra.py NotoSansDevanagari-Regular.otf datos/extra/hindi.formas.json --formas --lista libros.csv
php bin/generar.php --lista=libros.csv --trazos
```

El archivo se llama `*.formas.json`. Cada script toma de la lista las palabras que su fuente puede componer y deja las demás. Con ellas, el generador:

- dibuja la palabra tal cual (el árabe sale unido y en la forma de cada posición; el devanagari con sus conjuntos de letras) y la **mide** como es;
- encuentra la palabra aunque lleve signos pegados (`«كليلة»`, `الكتاب.`);
- coloca de derecha a izquierda una línea escrita solo con palabras así, y en una frase mezclada («…es una obra de ابن المقفع»), cada tramo seguido de ellas.

El orden sigue un bidi reducido (UAX nº 9 sin niveles de incrustación): la dirección del párrafo es la de su primera palabra con dirección, y un párrafo de derecha a izquierda invierte el orden de sus tramos y se alinea al borde derecho de su caja; un número toma la dirección de la palabra anterior y se escribe de izquierda a derecha en su sitio; un espacio o signo entre dos tramos iguales es de ese tramo, y los paréntesis, corchetes y comillas angulares se espejan dentro de un tramo de derecha a izquierda. No resuelve números con signos pegados (`-12`, `3,5%`) dentro de un tramo ni más de un nivel de mezcla, y una palabra que no esté en el archivo no se dibuja (hay que volver a correr el script cuando cambian los textos). Probado con Noto Sans Arabic, Hebrew y Devanagari en Chromium.

## El ancho del texto

El ajuste de títulos, subtítulos, rótulos y párrafos mide el texto con los anchos reales de cada letra, que están en `datos/tablas/anchos.json`. Suma además el kerning de los pares latinos, griegos y cirílicos (ver [Kerning](#kerning)); lo que no ajusta (los alfabetos sin fuente) hace que mida igual o algo más que un navegador, y un texto que cabe en la estimación cabe también al dibujarlo. Los títulos se reparten en líneas parejas, sin dejar una palabra suelta en la última.

## Volver a preparar las fuentes

`fuentes/*.woff2`, `datos/tablas/indice-de-fuentes.json` (qué letras trae cada trozo) y `datos/tablas/anchos.json` los genera `herramientas/preparar-fuentes.py` a partir de las fuentes variables de Fontsource. Solo hay que correrla si cambian las fuentes o los pesos que usan las plantillas:

```bash
pip install -r herramientas/requirements.txt
npm pack @fontsource-variable/source-serif-4@5.3.1 @fontsource-variable/inter@5.3.0
# extrae los dos .tgz, junta sus carpetas files/ en una y pásala:
python3 herramientas/preparar-fuentes.py carpeta/con/los/woff2
```

Una prueba compara la tabla de anchos con las medidas de un navegador.

## Kerning

`datos/tablas/kerning.json.gz` guarda el ajuste de los pares de letras latinas (con acentos, latín extendido y vietnamita), griegas y cirílicas dentro de una palabra («AV» se acerca, por ejemplo), calculado con HarfBuzz. Lo usan la medida del texto y el texto a trazos. Una letra con acento se ajusta como su base cuando la fuente lo hace así (el archivo no repite «á» y «a»), y los ajustes menores de 0,005 em no se guardan. No hay kerning entre escrituras distintas ni en los alfabetos sin fuente (ahí la medida sale igual o algo mayor que la real).

Se calcula con la fuente completa (no con los trozos de `fuentes/`, que no traen los pares entre trozos), de las instancias estáticas de `@expo-google-fonts/inter@0.4.2` y `@expo-google-fonts/source-serif-4@0.4.2`:

```bash
pip install -r herramientas/requirements.txt
npm pack @expo-google-fonts/inter@0.4.2 @expo-google-fonts/source-serif-4@0.4.2
for f in *.tgz; do d=${f%.tgz}; mkdir $d; tar xzf $f -C $d; done
python3 herramientas/kerning.py .                # escribe datos/tablas/kerning.json.gz
python3 herramientas/kerning.py . --comprobar    # falla si no está al día
```
