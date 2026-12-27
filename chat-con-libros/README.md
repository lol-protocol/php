# chat-con-libros

Un chat personal para «hablar» con un libro o con la obra de un autor. Le das el libro (un `.txt`,
`.epub`, `.docx` o `.pdf`), o una carpeta con varios libros de un autor, y responde a tus preguntas **citando
los pasajes**, con el libro y el capítulo de donde salen. Se usa en la terminal o en una página
web local, y tiene dos modos:

- **Sin IA (por defecto):** busca en el texto los párrafos más parecidos a tu pregunta
  (BM25 los ordena y el coseno TF-IDF decide si se citan, más sinónimos) y los muestra. No hay modelo de lenguaje ni
  conexión a internet, y no inventa nada: si el libro no habla de algo, lo dice.
- **Con IA (opcional):** la misma búsqueda encuentra los pasajes y Claude, el modelo de
  Anthropic, redacta la respuesta en lenguaje natural usando solo esos pasajes.

Sirve para **cualquier libro y en cualquier idioma**: tiene perfil propio para español, inglés,
francés, portugués, italiano, alemán, ruso, chino y japonés (ver «Idiomas»), y cualquier otro
idioma se busca igual, sin palabras vacías ni raíz de palabras. El idioma lo dice el libro o se
detecta solo, y el chat entiende las preguntas y responde en ese idioma.

La pregunta puede ir en otro idioma que el del libro, con un diccionario pequeño de términos comunes.

El núcleo está en PHP sin dependencias, con un port a Java de la búsqueda que da las mismas
respuestas, en los mismos idiomas. La web y el modo con IA son solo PHP.

> **Lo que es y lo que no.** Sin IA no sintetiza ni razona: te muestra lo que el libro dice.
> Con IA puede resumir y explicar, pero un modelo de lenguaje puede equivocarse: el prompt le
> exige responder solo con los pasajes y citar el capítulo, y si la búsqueda no encuentra nada
> ni siquiera se le pregunta, pero conviene verificar lo importante en la cita.

## Qué puedes preguntar

Los ejemplos están en español; en cada idioma valen las preguntas equivalentes (`who wrote this
book?`, `qui a écrit ce livre ?`, `谁写了这本书？`…).

| Pregunta | Qué responde |
|---|---|
| `hola` | Un saludo con el título y el autor. |
| `gracias`, `adiós` | Una respuesta de cortesía. `Gracias, ¿quién es Ana?` responde la pregunta, y `adiós a las armas` se busca en el libro. |
| `¿quién escribió esto?`, `¿cómo se llama?` | El autor y el título, tal como están en el archivo. `¿Quién escribió la carta?` y `¿cómo se llama el relojero?` se buscan en el libro. |
| `¿de qué trata?`, `resumen` | Las palabras más repetidas del libro y el inicio del primer párrafo. |
| `¿qué pasa con el reloj de la plaza?` | Los pasajes que más se parecen (hasta dos), con su capítulo; con IA, una respuesta redactada. |
| `¿y la hermana?`, `¿por qué?` | Sigue a la pregunta anterior: se buscan las dos juntas, con IA o sin ella. |
| `¿hay dragones?` | «No encuentro eso»: ninguna palabra de la pregunta (ni sus sinónimos) aparece en el libro. |

Los saludos, las gracias, las despedidas y las preguntas de autor, título y resumen se responden con reglas, también en el modo
con IA: no gastan una llamada.

## Formato del libro

Un archivo de texto. Lo normal es UTF-8, pero también se leen solos los de **Windows-1252** (Latin-1,
lo común en libros viejos), los de **UTF-16** (el «Unicode» del Bloc de notas) y los viejos en ruso (Windows-1251, KOI8-R,
CP866), chino (GBK/GB18030, Big5) y japonés (Shift_JIS, EUC-JP): se detecta la codificación y no hace falta convertir nada.
Con menos de unas cien letras puede equivocarse; entonces, guárdalo como UTF-8. Si un archivo en UTF-8 tiene unos pocos bytes
dañados, solo se pierden esas letras («�»). Un RTF o un Word antiguo (`.doc`) no se leen, y un PDF, solo con su extensión `.pdf`
(no con el nombre cambiado a `.txt`): el chat dice qué es y qué hacer. Los `.epub`, los `.docx` de Word y los `.pdf` tienen su apartado más abajo. Así:

```text
Título: Las horas de Tomás
Autor: Elena Varela
Idioma: es

# Capítulo 1: El relojero

En el pueblo de Arenal había un solo relojero…

Los niños se burlaban de él…

# Capítulo 2: La carta

…
```

- `Título:` y `Autor:` van al principio, antes del texto del primer capítulo (más adentro son texto del libro), y se escriben en el idioma del libro (`Title:`,
  `Titre :`, `Titel:`, `Название:`, `标题：`, `タイトル：`…; vale el espacio antes de los dos puntos y
  los dos puntos de ancho completo). Si faltan, se usan los de «sin título» y «autor
  desconocido» del idioma del libro.
- `Idioma:` es opcional: un código como `es`, `en`, `fr`, `zh`. Si falta o no es de un idioma con
  perfil, se detecta por el texto.
- Una línea que empieza con `#`, o con la palabra «capítulo» de algún idioma (`Capítulo`,
  `Chapter`, `Chapitre`, `Kapitel`, `Capitolo`, `Глава`, `第一章`…) seguida de un número, un
  espacio o dos puntos, abre un capítulo nuevo.
- Cada párrafo es un pasaje; los párrafos se separan con una línea en blanco.

`datos/estaticos/ejemplos/muestra.txt` es un cuento corto **inventado** (de una autora ficticia) que sirve para
probar, y `datos/estaticos/ejemplos/muestra-<código>.txt` es el mismo cuento en cada uno de los otros ocho idiomas.
Tus propios libros guárdalos en `datos/dinamicos/mis-libros/`, que está en `.gitignore`: no los subas al
repositorio, porque la mayoría tiene derechos de autor.

## Idiomas

| Código | Idioma | Escritura | Palabras vacías | Raíz de palabras |
|---|---|---|---|---|
| `es` `en` `fr` `pt` `it` `de` | español, inglés, francés, portugués, italiano, alemán | latina | sí | plural y terminaciones frecuentes |
| `ru` | ruso | cirílica | sí | casos, reflexivos y pasado |
| `zh` `ja` | chino, japonés | sin espacios | caracteres sueltos | no hay: se indexa cada carácter y cada par de caracteres seguidos |
| `und` | cualquier otro | la que sea | no | no |

- **Qué trae un perfil** (`datos/estaticos/idiomas/<código>.tsv`): sus palabras vacías, las terminaciones
  para la raíz, cómo se escriben «Título», «Autor» y «Capítulo», las frases con que se pregunta
  por el saludo, las gracias, la despedida, la ayuda, el autor, el título o el resumen, y los mensajes de respuesta. PHP y
  Java leen los mismos archivos.
- **Letras:** `datos/estaticos/plegado.tsv` dice cómo se pliega cada letra (é → e, ñ → n, ß → ss, ё → е, ς → σ, y ѣ → е, ѳ → ф, ѵ e і → и de la ortografía rusa anterior a 1918), sin
  depender de la extensión `intl` de PHP. Todo lo que sea letra o cifra Unicode se indexa, así que
  el cirílico, el griego o el hangul también (sin perfil, pero con sus palabras enteras).
- **Detección:** por la escritura (kana → japonés, ideogramas → chino, cirílico → ruso) y, en
  alfabeto latino, por cuál de los seis idiomas tiene más palabras vacías en las primeras 3.000
  palabras (con un mínimo del 12 %; si ninguno llega, es `und`).
- **Es una raíz sencilla, no un lematizador:** junta las formas comunes. En ruso, por ejemplo, no
  junta «болен» con «больна» (la vocal cambia dentro de la palabra), y `datos/estaticos/sinonimos/ru.tsv`
  lo resuelve a mano. En japonés, el hiragana corta el texto, así que una palabra escrita solo
  en hiragana no se indexa.
- **Sinónimos:** hay por idioma (`datos/estaticos/sinonimos/<código>.tsv`; por ahora de es, en y ru) y por
  libro (`<libro>.sinonimos.tsv`).
- **La pregunta puede ir en otro idioma que el del libro:** ver «Preguntar en otro idioma».
- **Para agregar un idioma:** copia un perfil de `datos/estaticos/idiomas/`, tradúcelo, agrega su código a
  `CODIGOS` en `src/Texto/Idioma.php` y en `Idioma.java`, y escribe el cuento y las preguntas de ejemplo
  (`datos/estaticos/ejemplos/muestra-<código>.txt` y `pruebas/datos/evaluacion-idiomas.tsv`), `pruebas/datos/frases-idiomas.tsv` y
  regenera `php bin/vectores.php --escribir`.

### EPUB

`php bin/chat.php datos/dinamicos/mis-libros/mi.epub` (o elígelo en la web). `src/Libros/Epub.php` lee EPUB 2 y 3: el
título y el autor salen de sus metadatos, los capítulos de su tabla de contenido (si no la tiene,
de sus encabezados, y si no, «Sección N» en el idioma del libro; si cada parte empieza de nuevo en «Capítulo I», se
numeran: «Capítulo I · 2»), y cada párrafo es un pasaje; los muy cortos (un
diálogo de frases de tres palabras) se unen con el siguiente para poder buscarlos. Necesita las
extensiones `zip` y `dom` de PHP.

Un EPUB es un zip de otra persona, así que se lee con cuidado: no se extrae nada a disco, las
rutas internas no pueden salirse del archivo, hay topes de tamaño y no se cargan entidades
externas ni se abre la red. Un EPUB **con DRM** (cifrado) no se puede leer y lo dice. Solo lee el
texto: sin imágenes, fórmulas, llamadas de nota, la lectura de los ideogramas japoneses (furigana) ni la licencia de
Project Gutenberg.

### Word (`.docx`)

`php bin/chat.php datos/dinamicos/mis-libros/mi-novela.docx` (o elígelo en la web). `src/Libros/Docx.php` lee el formato de
Word (probado con archivos de LibreOffice y pandoc): son capítulos los párrafos con estilo «Título 1» a «Título 3» (o un estilo propio basado en ellos) y, como en un
`.txt`, los que empiezan por «Capítulo N». El título y el autor son los que diga el texto (`Título:`, `Autor:`); si no los dice, el
párrafo con estilo «Título» y las propiedades del documento, y si tampoco, el nombre del archivo.

No lee imágenes, notas al pie, encabezados y pies de página, comentarios, lo borrado con control de cambios ni el índice. Uno con
contraseña, o un `.doc` antiguo, se rechaza y dice cómo arreglarlo. Se abre con los mismos cuidados que un EPUB, y necesita también
`zip` y `dom`.

### PDF

`php bin/chat.php datos/dinamicos/mis-libros/mi-libro.pdf` (o elígelo en la web). PHP no sabe leer un PDF: hace falta el programa
gratuito **`pdftotext`** (en Ubuntu, `sudo apt install poppler-utils`; en otro sistema, Poppler). Si no está en el `PATH`, pon su ruta
en la variable `PDFTOTEXT`. Todo lo demás funciona sin él.

Un PDF no guarda párrafos ni capítulos, solo dónde va cada palabra, así que `src/Libros/ParrafosDePdf.php` los deduce: un párrafo
empieza con sangría, tras un espacio más alto o después de una línea corta que termina en punto; un capítulo es una línea corta con
letra más grande que la del texto o un «Capítulo N». `AdornosDePagina.php` quita los encabezados y pies que se repiten, los números de página y las líneas
del índice; además une las palabras cortadas con guion y lee dos columnas en su orden. **Puede equivocarse:** si tienes el mismo libro en
EPUB o Word, usa ese.

- Uno **escaneado** (fotos de las páginas) no trae texto: pásalo antes por un programa de reconocimiento de texto (OCR).
- Uno con contraseña, o que no permite copiar, se rechaza y lo dice. Hay un tope de 60 segundos y otro de tamaño.
- Las notas al pie, los pies de ilustración y las tablas quedan mezclados con el texto.
- Una palabra compuesta partida justo en su guion lo pierde («franco-/español» queda «francoespañol»).
- El texto se guarda en una carpeta temporal tuya para no releer el PDF en cada pregunta (los 12 últimos).

### Varios libros: la obra de un autor

Una **carpeta con varios libros** (`.txt`, `.epub`, `.docx` o `.pdf`) se consulta como un solo libro, y cada cita
dice de cuál viene: `[La balsa — Capítulo 2: El pescador]`. Sirve para preguntarle a toda la obra
de un autor o a una saga. Pon la carpeta en `datos/dinamicos/mis-libros/` (el título de la colección es el nombre
de la carpeta) y elígela en la web, o pásala a la terminal:

```bash
php bin/chat.php "datos/estaticos/ejemplos/Obra de Elena Varela"
> ¿Cómo se llama?
Esta colección se llama «Obra de Elena Varela» y reúne: «El jardín de la señora Ibarra» y «La balsa».
> ¿Quién ayudó al pescador?
Esto dice el libro: — [La balsa — Capítulo 2: El pescador] «…»
```

Si uno de los libros de la carpeta no se puede leer, la colección se arma con los demás, y la terminal y la lista de la web dicen cuál falta.

Los sinónimos de la colección van en un `sinonimos.tsv` dentro de su carpeta. Si en conjunto
suma 1.000 pasajes o más, se busca como un libro largo (ver «Libros largos»).

`datos/estaticos/ejemplos/Obra de Elena Varela/` trae dos cuentos inventados de la autora ficticia para probar.

## Uso en la terminal

En PHP 8.1 o superior (probado con 8.3), desde esta carpeta. En Ubuntu, `php-cli` no trae `mbstring` (que el proyecto exige) ni `zip` y `xml` (para leer EPUB y Word; el PDF necesita además `poppler-utils`): `sudo apt install php-cli php-mbstring php-zip php-xml`. En Windows se activan en `php.ini`: los pasos están en `00-LEEME.md`.

```bash
php bin/chat.php                       # usa datos/estaticos/ejemplos/muestra.txt
php bin/chat.php datos/dinamicos/mis-libros/mi.txt     # tu libro (.txt)
php bin/chat.php datos/dinamicos/mis-libros/mi.epub    # un EPUB
php bin/chat.php datos/dinamicos/mis-libros/Un-autor   # una carpeta con varios libros
php bin/chat.php --ia datos/dinamicos/mis-libros/mi.txt  # además redacta con Claude (ver «Modo con IA»)
php bin/chat.php --ayuda               # todas las opciones
```

Escribe una pregunta y Enter; `salir` termina. En la terminal, una pregunta corta como «¿y la
hermana?» o «¿por qué?» se busca junto con la anterior, con IA o sin ella y también en la página web y
en Java. Sin IA solo se citan pasajes que hablen de lo nuevo («¿y los dragones?» no repite la respuesta
anterior), y una pregunta que se entiende sola, como «¿quién es Lucía?», no se mezcla.

En Java 16 o superior (solo la versión sin IA, y solo un `.txt` a la vez: ni EPUB, ni Word, ni PDF, ni carpetas):

```bash
javac -encoding UTF-8 -d /tmp/chat-libros $(find java -name '*.java')
java -cp /tmp/chat-libros chatlibros.Chat datos/dinamicos/mis-libros/mi.txt
```

## Página web

```bash
php -S 127.0.0.1:8080 -t web
```

y abre <http://127.0.0.1:8080>. Elige el libro (los `.txt`, `.epub`, `.docx` y `.pdf` de `datos/estaticos/ejemplos/` y `datos/dinamicos/mis-libros/`, o una
carpeta con varios libros, que se consulta como una colección),
escribe tu pregunta y, si el modo con IA está disponible, marca la casilla. Cada respuesta dice
cómo se obtuvo (reglas, pasajes del libro, o IA) y, con IA, deja ver los pasajes usados.

**La página habla el idioma del libro.** Al elegir un libro cambian el título, los botones, el saludo, las
etiquetas y el idioma de la página (`<html lang>`): el chino para un libro en chino, el ruso para uno en ruso, y
en inglés para un idioma sin perfil o que no se reconoce. Los textos están en `datos/estaticos/idiomas/<código>.tsv`
(`mensaje.web.*`) y la API los manda con la lista de libros (`textos`, por idioma); cada libro de la lista
trae además su `idioma` y si tiene `estilos`, y la casilla de «texto como lo escribió el autor» solo aparece en
los que tienen tabla de modernización. Los errores de la API por una pregunta o un libro (libro no disponible,
pregunta demasiado larga, IA no disponible, libro ilegible o vacío) salen en el idioma de la pregunta, o en el
del libro si no se distingue, y los de la terminal al arrancar (la cabecera, el aviso del modo con IA y el del
estilo), en el del libro. Lo que no se traduce: los errores técnicos del protocolo (`Host` ajeno, cuerpo que no
es JSON, método incorrecto…), el motivo que da el SDK de Anthropic y el texto de `--ayuda` y de las opciones de la terminal.

Está pensada para tu propio computador, no para publicarla en internet: no tiene cuentas ni
límites de uso, y el modo con IA gasta el saldo de tu clave. Por eso, la API (`src/Web/Api.php`):

- solo atiende si el `Host` es `localhost`, `127.0.0.1` o `[::1]`, y si el pedido trae `Origin`,
  que sea el mismo sitio (para que otra página abierta en tu navegador no pueda usar tu servidor);
- exige `application/json` en el POST y no manda cabeceras CORS;
- deja elegir el libro solo de la lista de `datos/estaticos/ejemplos/` y `datos/dinamicos/mis-libros/`, nunca por una ruta;
- limita el tamaño de la pregunta (500 caracteres), del historial y del pedido;
- la página no usa scripts ni estilos en línea (política `Content-Security-Policy` estricta) y
  pone todo el texto con `textContent`.

Si necesitas abrirla desde otra máquina, ponle delante un proxy con autenticación: no la expongas
tal cual.

**Libros largos y velocidad.** El servidor de PHP arranca un proceso por pedido, así que sin ayuda cada pregunta volvía a
normalizar todo el libro y a armar su índice. `src/Busqueda/CacheDeTerminos.php` guarda en la carpeta temporal del sistema
(`chat-con-libros-<resumen de la ruta>/`, con permisos `0700`) los índices ya armados de los libros de 500 unidades o más, como
datos y nunca como objetos serializados: abrir una novela tarda unas centésimas de segundo, y un libro muy largo en chino (5.697
ventanas), 0,13 s en vez de 2,5 s o más. Esa copia pesa 39 MB; la de una novela, unos pocos. Todo cabe en los 128 MB que PHP da de
fábrica. La copia se identifica por un
resumen del texto, de los ajustes y del código y los datos que lo normalizan, así que cambiar el libro, un perfil de idioma o la
tabla de plegado la deja sin uso; si la carpeta no es tuya, si otras cuentas pueden escribir en ella o si la copia está dañada,
se ignora y todo se calcula como siempre. Guarda 16 copias como máximo. Se borra sin miedo (`rm -r /tmp/chat-con-libros-*`), y
la terminal no la usa.

## Modo con IA (opcional)

El SDK de Anthropic no es una dependencia del proyecto: se instala solo si quieres este modo.

```bash
composer require anthropic-ai/sdk guzzlehttp/guzzle   # Guzzle: el SDK necesita un cliente HTTP PSR-18
export ANTHROPIC_API_KEY=...                          # tu clave de https://console.anthropic.com
php bin/probar-ia.php                                 # una sola pregunta de prueba contra la API real
php bin/chat.php --ia datos/dinamicos/mis-libros/mi.txt               # o marca la casilla en la web
```

`php bin/probar-ia.php` hace **una** llamada de pocos cientos de tokens (céntimos) sobre el cuento
de ejemplo, muestra el modelo, el tiempo y la respuesta, y sale con 0 si la redactó el modelo o con
1 (diciendo por qué) si no pudo. Córrelo antes de usar `--ia` con tus libros.

- **Modelo.** Por defecto `claude-opus-5-5`. Para algo más rápido y barato:
  `export ANTHROPIC_MODEL=claude-haiku-5-5` (o `claude-sonnet-5-5`).
- **Qué se envía.** A la API de Anthropic le llegan tu pregunta, los últimos 3 turnos y los
  hasta 4 pasajes que encontró la búsqueda: **nunca el libro entero**. Aun así son fragmentos
  de tu libro: no uses este modo con textos que no puedas compartir con un tercero.
- **Cuándo se llama.** Solo si la pregunta es sobre el contenido y la búsqueda encontró
  pasajes. Un saludo, el autor o «no encuentro eso» no hacen ninguna llamada.
- **Si falla** (clave mala, sin red, límite de uso, negativa del modelo), se muestra la búsqueda
  normal con un aviso, en vez de un error.
- **Contra instrucciones escondidas en el libro.** Los pasajes van dentro de `<pasajes>`, con el
  marcado escapado, y el prompt de sistema le dice al modelo que es texto del libro y no órdenes.
  No es una garantía absoluta: un archivo que no controlas puede traer frases que intenten
  manipular al modelo.
- **Lo que no probé.** Verifiqué el modo con IA contra el SDK real apuntando a un servidor local que
  imita la API (la petición que sale, la respuesta, los errores de clave, de conexión y la negativa
  del modelo), pero **no contra la API real de Anthropic**: no tuve una clave. La primera vez, revisa
  que responda bien. Tampoco activé el reintento automático con otro modelo ante una negativa
  (`fallbacks`): el SDK de PHP lo permite, pero su forma exacta no está documentada aquí.

## Preguntar en otro idioma

Una pregunta no tiene que estar en el idioma del libro: `What did the letter say?` sobre un libro en español, `信上说了什么？`
sobre uno en inglés, `Что говорилось в письме?` sobre uno en francés. `datos/estaticos/equivalencias.tsv` es un **diccionario pequeño de
términos comunes** (personas, lugares, objetos, naturaleza, ideas y unos pocos verbos, en los 9 idiomas): la pregunta se busca con
sus palabras tal como las lee el idioma del libro (sirven para los nombres de los personajes) más lo que el diccionario dice de
las suyas.

- **No traduce.** Una palabra que no está en el diccionario no se traduce, y los sinónimos no la alcanzan. El
  diccionario es chico a propósito: para tu libro, los nombres propios se buscan tal cual y lo demás depende de que su palabra
  esté. Para ampliarlo, agrega una fila (un concepto, con sus palabras en cada idioma); las palabras pasan por la raíz de su idioma.
- **Cómo se sabe el idioma de la pregunta:** por la escritura y, en alfabeto latino, por las palabras vacías. Como una pregunta
  corta se confunde con un idioma parecido (portugués con español, italiano con español) y unos ideogramas solos son igual de chinos
  que de japoneses, se traduce desde los dos o tres idiomas más probables y no solo desde uno.
- **Se responde en el idioma de la pregunta:** el saludo, el autor, el título, el resumen, «no encuentro» y la cabecera de las citas.
  Las citas son del libro y siguen en su idioma. «hola» a un libro en inglés es un saludo y se contesta en español.
- **Cuánto acierta:** `pruebas/datos/evaluacion-cruzada.tsv` hace las mismas 8 preguntas de siempre sobre el cuento de otro idioma (cada
  idioma pregunta sobre el siguiente: es → en → fr → pt → it → de → ru → zh → ja → es), 72 en total. Hoy el primer o el segundo
  resultado es un pasaje correcto en 70. Los que fallan: «¿por qué se paraba el reloj?» sobre el libro en alemán (el verbo es
  «bleibe stehen», separado) y la misma pregunta en chino sobre el libro en japonés. Es un diccionario de lo más común, no un
  traductor: un libro con vocabulario raro necesita sus propios sinónimos.

## Libros largos

Un libro de 1.000 pasajes o más (`AjustesDeBusqueda::PASAJES_LIBRO_LARGO`) o de 200.000 caracteres o más
(`AjustesDeBusqueda::CARACTERES_LIBRO_LARGO`, para el de pocos párrafos enormes; 50 caracteres en vez de 150 en chino
y japonés, que escriben más por carácter) se busca distinto, porque en una novela un párrafo ocupa una
página y un párrafo largo gana solo por tener muchas palabras. Vale para cualquier idioma:

1. **Ventanas** (`src/Libros/Ventanas.php`): cada párrafo largo se parte en ventanas de tres oraciones que
   se solapan en una, y un párrafo corto («Y dijo él:») se une con el siguiente.
2. **Título del capítulo**: sus palabras se suman a cada ventana (en muchas novelas el título resume
   el capítulo).
3. **Dos pasos**: primero el capítulo (el del mejor de los 5 pasajes que más se parecen, con el título), y
   después, dentro de él, el pasaje que más se parece por su texto solo.
4. **BM25, cobertura y proximidad** (`Indice::buscarBm25`, `Reordenador::porCobertura` y
   `Reordenador::porProximidad`): los candidatos salen de BM25 (el umbral para callar sigue mirando el coseno), y antes
   de votar el capítulo, y otra vez al elegir el pasaje, el puntaje de los mejores sube si traen todas las palabras
   de la pregunta y si las traen juntas. La proximidad no se usa en chino ni en japonés. Las cifras, en
   `docs/medicion.md`.

En un libro largo la respuesta no es solo la cita: `src/Estilo/Parafraseador.php` elige la oración que
responde (la que más palabras raras de la pregunta tiene; una pregunta vale la mitad, y si se elige
una se le suma la respuesta que sigue) y la presenta con una frase según el tipo de pregunta
(«por qué», «quién», «dónde» u otra), en el idioma de la pregunta: «Según «Capítulo 3»:»,
«According to “Chapter 3”:». Las frases están en el perfil de cada idioma (`datos/estaticos/idiomas/`).

**No inventa nada.** Cada palabra de la respuesta tiene que salir del pasaje o de la frase de
presentación; si una regla produce otra, se descarta la paráfrasis y se muestra la cita tal cual
(`Parafraseador::comprobar`). Lo que **no** hace: pasar el diálogo a estilo indirecto, juntar ideas de
varios capítulos ni responder preguntas globales («¿cómo cambia el protagonista?»): ante esas,
responde con los pasajes más cercanos.

> **Paráfrasis solo PHP.** El port a Java hace la misma búsqueda de libro largo (ventanas, título del capítulo,
> dos pasos y cobertura: `pruebas/datos/vectores-largo.tsv` comprueba que dé las mismas citas), pero no
> parafrasea ni guarda la caché de términos: cita el pasaje tal cual. Si quieres la búsqueda por párrafos también
> en un libro largo: `new Conversador($libro, $sinonimos, AjustesDeBusqueda::parrafos())` (en Java, `AjustesDeBusqueda.parrafos()`).

### Moderno y original (opcional, para libros en español antiguo)

Si junto al libro hay un `<libro>.modernizar.json` (o `modernizar.json` dentro de la carpeta de una
colección), el libro tiene dos estilos y se cambia de uno a otro en medio de la conversación con
`/original` y `/moderno`, o al empezar con `--estilo=original` (por defecto, moderno):

- **Original**: el texto como lo escribió el autor.
- **Moderno**: actualiza el español con las tablas del archivo (`frases`, `palabras`, `sinonimos` e
  `infinitivos`: «vuestra merced» → «usted», «mesmo» → «mismo», «decille» → «decirle»), pasa los
  pronombres pegados al verbo a su lugar («díjole» → «le dijo») y convierte el diálogo con raya en
  «Sancho respondió: «…»». Deja el texto original debajo.

Solo vale para un libro largo (ver «Libros largos») y en español: uno corto se cita tal cual. Sin ese archivo no hay estilos: `/original` y `/moderno` lo explican y la respuesta es la cita. En la
web, la casilla del estilo original solo aparece en un libro que los tiene. Las reglas de
`src/Estilo/Modernizador.php` no inventan palabras: las tablas definen las que pueden salir
(`Modernizador::permitidas`), y `pruebas/datos/modernizar-ejemplo.json` es una tabla chica para probar.
Una tabla completa para el *Quijote*, su lista de sinónimos y una evaluación están en
[`_Garbage/quijote/`](_Garbage/quijote/README.md).

### Preparar un libro de Project Gutenberg

```bash
php bin/preparar-gutenberg.php pg2000.txt            # escribe datos/dinamicos/mis-libros/<título>.txt
php bin/chat.php "datos/dinamicos/mis-libros/<título>.txt"
```

`bin/preparar-gutenberg.php` toma el «Plain Text UTF-8» de cualquier idioma, quita el encabezado y la
licencia, saca título, autor e idioma, y arma los capítulos (`Capítulo`, `Chapter`, `Chapitre`,
`Kapitel`, `Глава`, `第…章`… o solo el número romano o arábigo en su línea; descarta el índice y los
preliminares). Un `.txt` de Gutenberg cargado sin prepararlo también se lee sin su encabezado ni su licencia, pero con el
índice y los preliminares. No es perfecto: si un libro numera sus partes desde el I, los capítulos se repiten
(el aviso lo dice), y conviene revisar el resultado. `datos/dinamicos/mis-libros/` está en `.gitignore`: no subas
libros al repositorio.

### Probar con un libro real (opcional)

Las pruebas usan un libro largo sintético (40 capítulos, en español y en inglés). Para medir sobre
uno real, prepáralo y dale al runner un archivo de preguntas con `pregunta<TAB>capítulos<TAB>claves`
(capítulos separados por `;`, claves por `|`):

```bash
CHAT_LIBRO_LARGO=datos/dinamicos/mis-libros/libro.txt CHAT_LIBRO_LARGO_PREGUNTAS=datos/dinamicos/mis-libros/preguntas.tsv php pruebas/ejecutar.php
```

Pasa si el primer resultado cae en el capítulo correcto en el 70 % o más. Los números de referencia
con el *Quijote* (126 capítulos, 53 preguntas) están en `_Garbage/quijote/README.md`.

Para medir varios libros a la vez, con la respuesta correcta sacada de unas palabras clave y no de capítulos
escritos a mano, usa `bin/medir.php` (`php bin/medir.php libro.txt preguntas.tsv […] [--modo=parrafos|largo]`). Las
preguntas de ocho libros reales de Project Gutenberg, en ocho idiomas, están en `pruebas/datos/real/`, y sus resultados y
lo que se aprendió, en [`docs/medicion.md`](docs/medicion.md). Con tan pocas preguntas un cambio de algoritmo no se
distingue del ruido: `bin/generar-preguntas.php` arma cientos por libro a partir del propio texto, más preguntas que el
libro no responde para ver si el chat calla (`php bin/generar-preguntas.php libro.txt --n=300 --fuera=100 --de=otro.txt`).

## Cómo funciona

1. **Idioma** (`src/Libros/Libro.php`, `src/Texto/DetectorDeIdioma.php`, `src/Texto/Idioma.php`): el libro dice su idioma o se detecta (ver
   «Idiomas»), y con su perfil se normaliza y se divide el texto en palabras.
2. **Normalizar** (`src/Texto/Idioma.php`, `src/Texto/Plegado.php`): minúsculas, sin acentos, sin palabras
   vacías («de», «la», «que»…) y con una raíz simple: quita el plural («relojeros» → «relojero») y
   terminaciones frecuentes («esperaban» → «esper», «claramente» → «clara»). No es un
   lematizador: junta las formas comunes, no todas. Tampoco cuentan los verbos del molde de las
   preguntas («¿qué pasó con…?», «¿qué hizo…?»): «pasó» no dice de qué se pregunta (en español).
3. **Otro idioma** (`src/Texto/Equivalencias.php`, `datos/estaticos/equivalencias.tsv`): si la pregunta parece estar en otro idioma, se le
   suman los términos que el diccionario da en el del libro (ver «Preguntar en otro idioma»).
4. **Sinónimos** (`src/Texto/Sinonimos.php`, `datos/estaticos/sinonimos/<código>.tsv`): grupos como «carta, mensaje,
   misiva». La pregunta se amplía con los demás miembros del grupo, así «¿qué decía el mensaje?»
   encuentra la carta aunque el libro nunca diga «mensaje». Para un libro concreto, pon un
   `<libro>.sinonimos.tsv` junto al `.txt`: se suma al de su idioma.
5. **Índice** (`src/Busqueda/Indice.php`): cada pasaje es un vector de pesos TF-IDF normalizado. Una
   pregunta se convierte al mismo espacio, y el puntaje es el coseno entre los dos. El coseno es lo que decide si
   se cita o se calla (el umbral); el orden de los pasajes lo da BM25 (`Indice::buscarBm25`), que pesa la longitud.
6. **Libros largos** (`src/Busqueda/AjustesDeBusqueda.php`, `src/Libros/Ventanas.php`): ver «Libros largos».
7. **Respuesta** (`src/Chat/Conversador.php`, `src/Chat/Dialogo.php`): si el puntaje de un pasaje pasa el
   umbral de 0,10, se cita (hasta dos; con IA, hasta cuatro se le dan al modelo). Si ninguno lo
   pasa, o si el libro conoce menos del 40 % de las palabras de la pregunta (o la mitad, y solo las dice de paso), se
   dice que el libro no habla de eso.
8. **Redacción con IA** (`src/Ia/GeneradorClaude.php`): solo en el modo con IA.

Antes de todo eso, `src/Libros/Biblioteca.php` decide qué libros hay (los `.txt`, `.epub`, `.docx` y `.pdf` de `datos/estaticos/ejemplos/`
y `datos/dinamicos/mis-libros/`, y cada subcarpeta con libros como una colección) y `src/Libros/Epub.php` lee los EPUB, y `src/Libros/Docx.php`, los Word.
Las colecciones, los EPUB, los Word y la web son solo PHP: el port a Java lee `.txt` de a uno.

## Documentación de arquitectura

Diagramas en [Mermaid](https://mermaid.js.org/) (`.mmd`) en `docs/`; GitHub y la mayoría de los
editores los dibujan, y `mmdc` (mermaid-cli) los convierte a SVG o PNG.

| Diagrama | Qué muestra |
|---|---|
| [`docs/contexto.mmd`](docs/contexto.mmd) | El sistema visto desde fuera: quién lo usa y qué datos lee. |
| [`docs/arquitectura.mmd`](docs/arquitectura.mmd) | Capas y componentes de PHP y de Java, y cómo `vectores.tsv` los mantiene iguales. |
| [`docs/clases.mmd`](docs/clases.mmd) | Clases del núcleo y sus relaciones. |
| [`docs/flujo-carga-e-indexado.mmd`](docs/flujo-carga-e-indexado.mmd) | Del libro (`.txt`, `.epub`, `.docx`, `.pdf` o una carpeta) al índice al arrancar. |
| [`docs/flujo-pregunta.mmd`](docs/flujo-pregunta.mmd) | Qué pasa desde que preguntas hasta que recibes la respuesta, con y sin IA. |
| [`docs/pruebas-y-ci.mmd`](docs/pruebas-y-ci.mmd) | Las pruebas, la CI y la paridad entre PHP y Java. |

## Pruebas

```bash
php pruebas/ejecutar.php              # el núcleo, los 9 idiomas, los libros largos y su paráfrasis, Gutenberg, los EPUB, las colecciones, la API web y el modo con IA (con un cliente falso)
php bin/vectores.php --comprobar      # que pruebas/datos/vectores*.tsv estén al día
php bin/manifiesto.php --comprobar    # que manifiesto.tsv esté al día
phpstan analyse --no-progress        # análisis estático, nivel 6 (phpstan.neon.dist); la CI usa PHPStan 2.1
```

`pruebas/ejecutar.php` solo trae los ayudantes y carga, en orden, los temas de `pruebas/secciones/*.php` (comparten sus
variables, porque se cargan con `require`). En Java, `EjecutarPruebas` reparte lo mismo en `PruebasNucleo`, `PruebasBusqueda`,
`PruebasIdiomas`, `PruebasLargo`, `PruebasModulos` y `PruebasTerminal`; cada sección corre dentro de un `try`, así que una excepción cuenta como una FALLA con
su mensaje y el resto sigue. `PruebasTerminal` corre `Chat` en otro proceso de Java, porque termina con `System.exit`.

No necesitan el SDK ni red. Seis archivos guardan lo que PHP y Java tienen que dar igual, y los genera
`bin/vectores.php` (si cambias las palabras vacías, la raíz, los sinónimos, los perfiles o el índice,
regéneralos con `php bin/vectores.php --escribir`):

- `pruebas/datos/vectores.tsv`: para cada consulta de `pruebas/datos/consultas.txt`, el pasaje que queda primero
  en el cuento en español y su puntaje con seis decimales (con los sinónimos de `datos/estaticos/sinonimos/es.tsv`).
- `pruebas/datos/vectores-idiomas.tsv`: para cada frase de `pruebas/datos/frases-idiomas.tsv` (29, en los 9
  idiomas y en uno sin perfil), los términos de búsqueda que salen.
- `pruebas/datos/vectores-libros.tsv`: de cada cuento de `datos/estaticos/ejemplos/`, su idioma, título, autor y pasajes; y
  de cada pregunta de `pruebas/datos/evaluacion-idiomas.tsv` (64), el pasaje que queda primero y su puntaje.
- `pruebas/datos/vectores-cruzados.tsv`: de cada pregunta de `pruebas/datos/evaluacion-cruzada.tsv` (72, hechas sobre
  un libro en otro idioma), los términos con que se busca, el pasaje que queda primero y su puntaje.
- `pruebas/datos/vectores-largo.tsv`: la búsqueda de libro largo, forzada sobre los cuentos de muestra (un párrafo por
  capítulo, para que haya ventanas): cómo se parten las oraciones de `pruebas/datos/frases-oraciones.txt`, cuántas
  unidades salen de cada libro y, de cada pregunta de `evaluacion-idiomas.tsv`, sus dos citas (capítulo, puntaje y huella del texto).
- `pruebas/datos/vectores-seguimiento.tsv`: de cada pareja de `pruebas/datos/seguimientos.tsv` (22, en los 9 idiomas), si la
  segunda pregunta sigue a la primera y qué pasajes responden a las dos juntas.

El port de Java lee los mismos archivos y debe dar lo mismo:

```bash
javac -encoding UTF-8 -d /tmp/chat-libros $(find java -name '*.java')
java -cp /tmp/chat-libros chatlibros.EjecutarPruebas   # las pruebas del port (la parte sin IA, con la búsqueda para libros largos)
```

`pruebas/datos/evaluacion.tsv` (en español) y `pruebas/datos/evaluacion-idiomas.tsv` (en los otros ocho) tienen
preguntas de ejemplo con los pasajes que las responden, sobre el mismo cuento inventado. Las pruebas
miden en cuántas acierta la búsqueda: en español, con y sin sinónimos (8 de 8 contra 4 de 8); en los
otros ocho idiomas, 8 de 8 en cada uno (el ruso, 7 de 8 sin sus sinónimos). Es una evaluación
pequeña, sobre un solo texto inventado: sirve para notar si un cambio empeora la búsqueda, no como
medida general de calidad. Para tus libros, escribe tus propias preguntas.

Los EPUB se prueban con archivos que las propias pruebas arman al vuelo (EPUB 2 con NCX, EPUB 3 con
`nav`, entidades de HTML, DRM, rutas hostiles, entradas enormes, archivos que no son zip): no hay
ningún libro real en el repo, y necesitan `zip` y `dom`. Aparte, a mano, se leyeron nueve EPUB
reales de Project Gutenberg en seis idiomas. Lo que **no** se probó es uno de una librería: con el tuyo, si algo sale raro,
es un caso para agregar.

Con un libro largo sintético se comprueba que la búsqueda para libros largos encuentre el capítulo
(también cuando la palabra solo sale en el título) y supere a la de párrafos, en español y en inglés.
Con la paráfrasis, que ninguna ventana produzca una palabra inventada, cada regla de modernización,
los dos estilos y las frases de presentación por idioma. Con Gutenberg, encabezados, licencias y
capítulos en varios idiomas.

El workflow `pruebas-chat-con-libros.yml` corre las dos y comprueba que los `vectores*.tsv` coincidan.

## Convenciones de código

- **Lo que se repite 3 o más veces va a un ayudante** (DRY). Los que ya hay: `Lineas` (partir un texto en líneas y en
  filas con tabuladores, de un texto o de un archivo), `Normalizador::leer` (un archivo como UTF-8), `Biblioteca::conversadorDeRuta`
  (el conversador de un libro o carpeta, con sus sinónimos y su modernización), `Parafraseador::esEstilo`, `Consola::fallar`
  (decirlo por STDERR y salir, en `bin/chat.php` y `bin/probar-ia.php`) y, en Java, los mismos `Lineas`, `Normalizador.leer` y `Chat.fallar`.
  Las formas de datos que se repiten en los docblocks son tipos compartidos: `Pasaje` (en `Libro`), `Turno` y
  `Respuesta` (en `Dialogo`), `Cita` (en `Conversador`) y `RespuestaHttp` (en `Api`), que se traen con
  `@phpstan-import-type`. Dos repeticiones no se unifican: casi siempre cuesta más leer el ayudante que la copia.
- **Las pruebas** comparten `Lineas::filasDelArchivo` (los TSV), `carpeta_temporal` (se borra sola al terminar) y
  `crear_arbol` (los archivos de un libro de prueba); una aserción de una línea no se factoriza.
- **El código que queda sin uso se marca `@deprecated`** y se deja donde está (regla del repo); pasarlo a `_Garbage/` lo decide la persona.
- **Una variable pegada a un carácter no ASCII se escribe `{$variable}`** (`"«{$titulo}»"`, no `"«$titulo»"`: PHP lee la
  segunda como una variable llamada `titulo»`). Una prueba revisa todo el código.

## Carpetas

Cada cosa está donde se espera, separada por lo que es:

| Carpeta | Qué hay | Cambia con el uso |
|---|---|---|
| `src/` | El código PHP, un módulo por carpeta: `Texto/` (idiomas y su raíz, intenciones, plegado, sinónimos, equivalencias, mayúsculas, chino y japonés), `Libros/` (libro, texto plano, EPUB, Word y el zip de los dos, PDF, Gutenberg y sus capítulos, biblioteca y su carpeta, ventanas), `Busqueda/` (índice, buscador, ajustes, términos y su caché con su carpeta segura), `Chat/` (conversador, diálogo, respuestas de reglas, preguntas de seguimiento, redacción de las citas), `Estilo/` (paráfrasis, elección de la oración, modernización), `Ia/` (el modo con IA y sus instrucciones), `Web/` (la API, la lista de libros y sus defensas), `Consola/`, `Manifiesto/` (lo que arma `manifiesto.tsv`), `Vectores/` (los vectores de paridad con Java) y `Medicion/` (cuándo acierta una cita en `bin/medir.php`). `Rutas.php` dice dónde están los datos | no |
| `java/` | El port a Java de la búsqueda (un solo paquete, `chatlibros`) y sus pruebas | no |
| `bin/` | Los programas de la línea de comandos | no |
| `web/` | La página y su `api.php` | no |
| `datos/estaticos/` | Lo que hace falta para que funcione: perfiles de idioma, sinónimos, plegado, equivalencias y los libros de ejemplo | no |
| `datos/dinamicos/` | Lo tuyo: tus libros (`mis-libros/`). Está en `.gitignore` | sí |
| `pruebas/` | Las pruebas (`secciones/`) y sus datos (`datos/`: vectores, evaluaciones, consultas, libros reales) | no |
| `docs/` | Diagramas y notas | no |

La caché de términos no está en la carpeta: va al directorio temporal del sistema. Ver `datos/README.md`.

## Manifiesto

`manifiesto.tsv` es el inventario de todo lo que hay en esta carpeta (antes, la sección «Estructura» de este README):
un renglón por archivo y uno por carpeta, con lo que hace, su lenguaje y versión mínima, sus líneas, su calidad y
unas banderas. Ábrelo en una hoja de cálculo, o con `column -s$'\t' -t manifiesto.tsv`. No se edita a mano salvo la
columna `descripcion`: lo demás lo escribe `php bin/manifiesto.php`, y `php bin/manifiesto.php --comprobar` (que corre la CI)
falla si no coincide con los archivos o si una fila queda «(sin descripción)». Un archivo nuevo entra con la primera frase de
su comentario de cabecera; retócala. El manifiesto no se lista a sí mismo.

| Columna | Qué es |
|---|---|
| `ruta`, `nombre`, `tipo` | dónde está, cómo se llama y qué es: `codigo`, `prueba`, `dato`, `documento`, `diagrama`, `web`, `ejemplo`, `configuracion`, `archivo` (lo de `_Garbage/`) o `carpeta` |
| `emoji` | de un vistazo: 🐘 PHP, ☕ Java, 🛠️ script de `bin/`, 🧪 prueba, 🗂️ dato, 📖 ejemplo, 🧭 diagrama, 🌐 web, 📝 documento, ⚙️ configuración, 🚧 `_Garbage/`, 📁 carpeta |
| `descripcion` | qué hace (la única columna que se escribe a mano) |
| `lenguaje`, `version_minima` | PHP, Java, JavaScript, TSV…; en PHP, la mayor entre 8.1 (lo que pide `composer.json` y prueba la CI, de 8.1 a 8.5) y la que piden sus rasgos (`match`, `readonly`, enums…); en Java, la que piden sus rasgos (`record`, `instanceof` con variable…: en conjunto, 16; `javac --release 16` compila todo y `--release 15`, no); en JavaScript, ES2015 o ES2020. Es una detección por patrones, no un compilador |
| `lineas`, `loc`, `comentarios`, `bytes` | líneas totales; líneas de código (sin vacías ni comentarios); líneas de comentario; tamaño. En una carpeta, la suma de lo que contiene |
| `calidad`, `puntaje` | letra y nota de 0 a 100 (A ≥ 90, B ≥ 75, C ≥ 60, D); ver abajo. En una carpeta, el promedio de su código |
| `tiene_comentarios` | 💬 si el código trae comentarios |
| `datos_en_duro` | 🗃️ si el código lleva 8 o más líneas de tabla escrita en el propio código (pares `'clave' => …`, listas de textos) |
| `deprecated` | ⚠️ si algo está marcado `@deprecated` (regla del repo: lo sin uso se marca, no se borra) |
| `usa_red`, `lee_archivos` | 🔌 si pide algo por la red (`fetch`, `curl`…); 📂 si lee archivos |
| `probado` | 🧪 si el nombre de la clase sale en las pruebas de PHP o de Java; 🚫 si no (solo para `src/` y `java/src/`) |
| `contiene_emoji` | 😀 si el texto del archivo lleva emoji |
| `pendientes`, `linea_mas_larga` | cuántos `TODO`, `FIXME`, `XXX` o `HACK` hay (📌 si hay); la línea más larga, en caracteres |
| `marcas` | las banderas de arriba juntas, y 🏆 si la calidad es A o 🩹 si es D |

La nota del **código** (PHP, Java y JavaScript) suma: comentario de cabecera o de clase, 20; `declare(strict_types=1)` en PHP,
clase `final`, `record` o interfaz en Java, y ni un `var` en JavaScript, 15; sin pendientes, 10; ninguna línea de más de 140
caracteres, 15 (hasta 200, 7); hasta 400 líneas de código, 20 (hasta 600, 10); y que las pruebas la nombren, 20
(los archivos sin pruebas posibles, como `bin/` y `web/`, lo reciben). Para el **resto** parte de 100 y resta 25 por cada falta de
forma: no termina en salto de línea, trae retornos de carro (`\r`), empieza con BOM o no es UTF-8 válido, más 50 si un `.json` no
se puede leer o un `.mmd` no empieza con un tipo de diagrama de Mermaid. La nota mide forma, no si el código es correcto: de eso
se encargan las pruebas.
