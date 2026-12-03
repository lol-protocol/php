# chat-con-libros

Un chat personal para «hablar» con un libro o con la obra de un autor. Le das el libro (un `.txt`
o un `.epub`), o una carpeta con varios libros de un autor, y responde a tus preguntas **citando
los pasajes**, con el libro y el capítulo de donde salen. Se usa en la terminal o en una página
web local, y tiene dos modos:

- **Sin IA (por defecto):** busca en el texto los párrafos más parecidos a tu pregunta
  (TF-IDF con similitud coseno, más sinónimos) y los muestra. No hay modelo de lenguaje ni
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
| `¿quién escribió esto?`, `¿cómo se llama?` | El autor y el título, tal como están en el archivo. |
| `¿de qué trata?`, `resumen` | Las palabras más repetidas del libro y el inicio del primer párrafo. |
| `¿qué pasa con el reloj de la plaza?` | Los pasajes que más se parecen (hasta dos), con su capítulo; con IA, una respuesta redactada. |
| `¿hay dragones?` | «No encuentro eso»: ninguna palabra de la pregunta (ni sus sinónimos) aparece en el libro. |

Las preguntas de saludo, autor, título y resumen se responden con reglas, también en el modo
con IA: no gastan una llamada.

## Formato del libro

Un archivo de texto. Lo normal es UTF-8, pero también se leen solos los de **Windows-1252** (Latin-1,
lo común en libros viejos) y **UTF-16** (el «Unicode» del Bloc de notas): se detecta la codificación y
no hace falta convertir nada. Así:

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

- `Título:` y `Autor:` van en cualquier línea y se escriben en el idioma del libro (`Title:`,
  `Titre :`, `Titel:`, `Название:`, `标题：`, `タイトル：`…; vale el espacio antes de los dos puntos y
  los dos puntos de ancho completo). Si faltan, se usan los de «sin título» y «autor
  desconocido» del idioma del libro.
- `Idioma:` es opcional: un código como `es`, `en`, `fr`, `zh`. Si falta o no es de un idioma con
  perfil, se detecta por el texto.
- Una línea que empieza con `#`, o con la palabra «capítulo» de algún idioma (`Capítulo`,
  `Chapter`, `Chapitre`, `Kapitel`, `Capitolo`, `Глава`, `第一章`…) seguida de un número, un
  espacio o dos puntos, abre un capítulo nuevo.
- Cada párrafo es un pasaje; los párrafos se separan con una línea en blanco.

`ejemplos/muestra.txt` es un cuento corto **inventado** (de una autora ficticia) que sirve para
probar, y `ejemplos/muestra-<código>.txt` es el mismo cuento en cada uno de los otros ocho idiomas.
Tus propios libros guárdalos en `mis-libros/`, que está en `.gitignore`: no los subas al
repositorio, porque la mayoría tiene derechos de autor.

## Idiomas

| Código | Idioma | Escritura | Palabras vacías | Raíz de palabras |
|---|---|---|---|---|
| `es` `en` `fr` `pt` `it` `de` | español, inglés, francés, portugués, italiano, alemán | latina | sí | plural y terminaciones frecuentes |
| `ru` | ruso | cirílica | sí | casos, reflexivos y pasado |
| `zh` `ja` | chino, japonés | sin espacios | caracteres sueltos | no hay: se indexa cada carácter y cada par de caracteres seguidos |
| `und` | cualquier otro | la que sea | no | no |

- **Qué trae un perfil** (`datos/idiomas/<código>.tsv`): sus palabras vacías, las terminaciones
  para la raíz, cómo se escriben «Título», «Autor» y «Capítulo», las frases con que se pregunta
  por el saludo, la ayuda, el autor, el título o el resumen, y los mensajes de respuesta. PHP y
  Java leen los mismos archivos.
- **Letras:** `datos/plegado.tsv` dice cómo se pliega cada letra (é → e, ñ → n, ß → ss, ё → е), sin
  depender de la extensión `intl` de PHP. Todo lo que sea letra o cifra Unicode se indexa, así que
  el cirílico, el griego o el hangul también (sin perfil, pero con sus palabras enteras).
- **Detección:** por la escritura (kana → japonés, ideogramas → chino, cirílico → ruso) y, en
  alfabeto latino, por cuál de los seis idiomas tiene más palabras vacías en las primeras 3.000
  palabras (con un mínimo del 12 %; si ninguno llega, es `und`).
- **Es una raíz sencilla, no un lematizador:** junta las formas comunes. En ruso, por ejemplo, no
  junta «болен» con «больна» (la vocal cambia dentro de la palabra), y `datos/sinonimos/ru.tsv`
  lo resuelve a mano. En japonés, el hiragana corta el texto, así que una palabra escrita solo
  en hiragana no se indexa.
- **Sinónimos:** hay por idioma (`datos/sinonimos/<código>.tsv`; por ahora de es, en y ru) y por
  libro (`<libro>.sinonimos.tsv`).
- **La pregunta puede ir en otro idioma que el del libro:** ver «Preguntar en otro idioma».
- **Para agregar un idioma:** copia un perfil de `datos/idiomas/`, tradúcelo, agrega su código a
  `CODIGOS` en `src/Idioma.php` y en `Idioma.java`, y escribe el cuento y las preguntas de ejemplo
  (`ejemplos/muestra-<código>.txt` y `pruebas/evaluacion-idiomas.tsv`), `pruebas/frases-idiomas.tsv` y
  regenera `php bin/vectores.php --escribir`.

### EPUB

`php bin/chat.php mis-libros/mi.epub` (o elígelo en la web). `src/Epub.php` lee EPUB 2 y 3: el
título y el autor salen de sus metadatos, los capítulos de su tabla de contenido (si no la tiene,
del primer encabezado, y si no, «Sección N»), y cada párrafo es un pasaje; los muy cortos (un
diálogo de frases de tres palabras) se unen con el siguiente para poder buscarlos. Necesita las
extensiones `zip` y `dom` de PHP.

Un EPUB es un zip de otra persona, así que se lee con cuidado: no se extrae nada a disco, las
rutas internas no pueden salirse del archivo, hay topes de tamaño y no se cargan entidades
externas ni se abre la red. Un EPUB **con DRM** (cifrado) no se puede leer y lo dice. Solo lee el
texto: sin imágenes, notas al pie enlazadas ni fórmulas. PDF no está soportado.

### Varios libros: la obra de un autor

Una **carpeta con varios libros** (`.txt` o `.epub`) se consulta como un solo libro, y cada cita
dice de cuál viene: `[La balsa — Capítulo 2: El pescador]`. Sirve para preguntarle a toda la obra
de un autor o a una saga. Pon la carpeta en `mis-libros/` (el título de la colección es el nombre
de la carpeta) y elígela en la web, o pásala a la terminal:

```bash
php bin/chat.php "ejemplos/Obra de Elena Varela"
> ¿Cómo se llama?
Esta colección se llama «Obra de Elena Varela» y reúne: «El jardín de la señora Ibarra» y «La balsa».
> ¿Quién ayudó al pescador?
Esto dice el libro: — [La balsa — Capítulo 2: El pescador] «…»
```

Los sinónimos de la colección van en un `sinonimos.tsv` dentro de su carpeta. Si en conjunto
suma 1.000 pasajes o más, se busca como un libro largo (ver «Libros largos»).

`ejemplos/Obra de Elena Varela/` trae dos cuentos inventados de la autora ficticia para probar.

## Uso en la terminal

En PHP 8.1 o superior (probado con 8.3), desde esta carpeta:

```bash
php bin/chat.php                       # usa ejemplos/muestra.txt
php bin/chat.php mis-libros/mi.txt     # tu libro (.txt)
php bin/chat.php mis-libros/mi.epub    # un EPUB
php bin/chat.php mis-libros/Un-autor   # una carpeta con varios libros
php bin/chat.php --ia mis-libros/mi.txt  # además redacta con Claude (ver «Modo con IA»)
php bin/chat.php --ayuda               # todas las opciones
```

Escribe una pregunta y Enter; `salir` termina. En la terminal, una pregunta corta como «¿y la
hermana?» se completa con la anterior (solo con IA).

En Java 17 o superior (solo la versión sin IA, y solo un `.txt` a la vez: ni EPUB ni carpetas):

```bash
javac -encoding UTF-8 -d /tmp/chat-libros $(find java -name '*.java')
java -cp /tmp/chat-libros chatlibros.Chat mis-libros/mi.txt
```

## Página web

```bash
php -S 127.0.0.1:8080 -t web
```

y abre <http://127.0.0.1:8080>. Elige el libro (los `.txt` y `.epub` de `ejemplos/` y `mis-libros/`, o una
carpeta con varios libros, que se consulta como una colección),
escribe tu pregunta y, si el modo con IA está disponible, marca la casilla. Cada respuesta dice
cómo se obtuvo (reglas, pasajes del libro, o IA) y, con IA, deja ver los pasajes usados.

Está pensada para tu propio computador, no para publicarla en internet: no tiene cuentas ni
límites de uso, y el modo con IA gasta el saldo de tu clave. Por eso, la API (`src/Api.php`):

- solo atiende si el `Host` es `localhost`, `127.0.0.1` o `[::1]`, y si el pedido trae `Origin`,
  que sea el mismo sitio (para que otra página abierta en tu navegador no pueda usar tu servidor);
- exige `application/json` en el POST y no manda cabeceras CORS;
- deja elegir el libro solo de la lista de `ejemplos/` y `mis-libros/`, nunca por una ruta;
- limita el tamaño de la pregunta (500 caracteres), del historial y del pedido;
- la página no usa scripts ni estilos en línea (política `Content-Security-Policy` estricta) y
  pone todo el texto con `textContent`.

Si necesitas abrirla desde otra máquina, ponle delante un proxy con autenticación: no la expongas
tal cual.

## Modo con IA (opcional)

El SDK de Anthropic no es una dependencia del proyecto: se instala solo si quieres este modo.

```bash
composer require anthropic-ai/sdk guzzlehttp/guzzle   # Guzzle: el SDK necesita un cliente HTTP PSR-18
export ANTHROPIC_API_KEY=...                          # tu clave de https://console.anthropic.com
php bin/probar-ia.php                                 # una sola pregunta de prueba contra la API real
php bin/chat.php --ia mis-libros/mi.txt               # o marca la casilla en la web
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
sobre uno en inglés, `Что говорилось в письме?` sobre uno en francés. `datos/equivalencias.tsv` es un **diccionario pequeño de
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
- **Cuánto acierta:** `pruebas/evaluacion-cruzada.tsv` hace las mismas 8 preguntas de siempre sobre el cuento de otro idioma (cada
  idioma pregunta sobre el siguiente: es → en → fr → pt → it → de → ru → zh → ja → es), 72 en total. Hoy el primer o el segundo
  resultado es un pasaje correcto en 70. Los que fallan: «¿por qué se paraba el reloj?» sobre el libro en alemán (el verbo es
  «bleibe stehen», separado) y la misma pregunta en chino sobre el libro en japonés. Es un diccionario de lo más común, no un
  traductor: un libro con vocabulario raro necesita sus propios sinónimos.

## Libros largos: el Quijote

`ejemplos/quijote.txt` es *El ingenioso hidalgo don Quijote de la Mancha* completo: 126 capítulos
(52 de la primera parte y 74 de la segunda, nombrados «Parte I, cap. VIII»: las dos partes
numeran los suyos desde el I). Es de dominio público; el texto sale del eBook #2000 de Project
Gutenberg, sin su encabezado ni su licencia, y `bin/preparar-quijote.php` lo arma a partir de él
(`php bin/preparar-quijote.php pg2000.txt`; con `--comprobar` verifica que el archivo guardado
sigue al día).

```bash
php bin/chat.php ejemplos/quijote.txt
php bin/chat.php --estilo=original ejemplos/quijote.txt
```

Con un libro de 1.000 pasajes o más (`Ajustes::PASAJES_LIBRO_LARGO`) la búsqueda cambia,
porque un párrafo del Quijote ocupa una página y un párrafo largo gana solo por tener muchas
palabras:

1. **Ventanas** (`src/Ventanas.php`): cada párrafo largo se parte en ventanas de tres oraciones que
   se solapan en una, y un párrafo de menos de 150 caracteres («Y dijo don Quijote:») se une con el
   siguiente.
2. **Título del capítulo**: sus palabras se suman a cada ventana. Los títulos del Quijote resumen
   el capítulo («…la espantable y jamás imaginada aventura de los molinos de viento»).
3. **Dos pasos**: primero el capítulo (por los 5 pasajes que más se parecen, con el título), y
   después, dentro de él, el pasaje que más se parece por su texto solo.

Los alias de personajes y cosas («Rocinante, rocín, caballo»; «yelmo, bacía, celada») están en
`ejemplos/quijote.sinonimos.tsv`, que se suma a los de su idioma porque se llama como el libro.

`pruebas/quijote.tsv` tiene 53 preguntas con el capítulo que las responde y una palabra clave del
pasaje (las 16 últimas son de cosas que **no** salen en los títulos, para no medir solo el truco
del título). Hoy el primer resultado cae en el capítulo correcto en 43 de 53, y trae la palabra
clave en 38, contra 28 y 31 de la búsqueda por párrafos. Lo que falla es de búsqueda: una palabra
parecida en otro capítulo («¿Quién venció a don Quijote en Barcelona?» cae en la fanfarronada del
Caballero del Bosque) o el capítulo bueno con otro pasaje. Armar el índice tarda menos de un
segundo y cada pregunta, unos 20 ms.

### Moderno y original

En un libro largo la respuesta no es solo la cita: `src/Parafrasea.php` elige la oración que
responde y la presenta con una frase según la pregunta («Lo cuenta la primera parte, capítulo
VIII:»). Hay dos estilos, y se cambia de uno a otro en medio de la conversación con `/original` y
`/moderno`, o al empezar con `--estilo=original` (por defecto, moderno):

```text
> ¿Qué pasó con los molinos de viento?
Lo cuenta la primera parte, capítulo VIII: Sancho respondió: «Mire usted, que aquellos que allí se parecen no son gigantes, sino molinos de viento…»
   Texto original: «— Mire vuestra merced —respondió Sancho— que aquellos que allí se parecen no son gigantes, sino molinos de viento…»

> /original
> ¿Qué pasó con los molinos de viento?
Lo cuenta la primera parte, capítulo VIII: «— Mire vuestra merced —respondió Sancho— que aquellos que allí se parecen no son gigantes, sino molinos de viento…»
```

- **Original**: solo elige la oración (la que más palabras raras de la pregunta tiene; una pregunta
  vale la mitad, y si se elige una se le suma la respuesta que sigue) y la presenta. El texto es el de Cervantes.
- **Moderno**: además actualiza el español con las tablas de `datos/modernizar.json` («vuestra
  merced» → «usted», «mesmo» → «mismo», «agora» → «ahora», «decille» → «decirle», «yelmo» → «casco»),
  pasa los pronombres pegados al verbo a su lugar («díjole» → «le dijo», «llegóse» → «se llegó») y
  convierte el diálogo con raya en «Sancho respondió: «…»». Deja el texto original debajo.

**No inventa nada.** Cada palabra de la respuesta tiene que salir del pasaje, de las tablas o de
la frase de presentación; si una regla produce otra, se descarta la paráfrasis y se muestra la
cita tal cual (`Parafrasea::comprobar`). Las pruebas lo verifican sobre las 5.018 ventanas del
Quijote. Lo que **no** hace: pasar el diálogo a estilo indirecto, juntar ideas de varios
capítulos ni responder preguntas globales («¿cómo cambia Sancho?»): ante esas, responde con los
pasajes más cercanos.

Para ampliar las tablas, edita `datos/modernizar.json` (una palabra por entrada, con la misma
concordancia). Los pronombres pegados («díjole») son una regla y no una tabla: cuidado con los
falsos amigos («sólo», «Euríalo», los imperativos de «guiar», «enviar»): están excluidos a mano
en `Parafrasea` y comprobados en las pruebas. En la web hay una casilla para ver el texto como lo escribió el autor (el pedido lleva
`estilo: "moderno"|"original"`).

> **Solo PHP.** El port a Java busca por párrafos, así que no da lo mismo que PHP con un libro
> largo. Con la muestra y con cualquier libro de menos de 1.000 pasajes, las dos dan lo mismo.
> Si quieres la búsqueda por párrafos también en un libro largo:
> `new Conversador($libro, $sinonimos, Ajustes::parrafos())`.

## Cómo funciona

1. **Idioma** (`src/Libro.php`, `src/Idioma.php`): el libro dice su idioma o se detecta (ver
   «Idiomas»), y con su perfil se normaliza y se divide el texto en palabras.
2. **Normalizar** (`src/Idioma.php`, `src/Plegado.php`): minúsculas, sin acentos, sin palabras
   vacías («de», «la», «que»…) y con una raíz simple: quita el plural («relojeros» → «relojero») y
   terminaciones frecuentes («esperaban» → «esper», «claramente» → «clara»). No es un
   lematizador: junta las formas comunes, no todas. Tampoco cuentan los verbos del molde de las
   preguntas («¿qué pasó con…?», «¿qué hizo…?»): «pasó» no dice de qué se pregunta (en español).
3. **Otro idioma** (`src/Equivalencias.php`, `datos/equivalencias.tsv`): si la pregunta parece estar en otro idioma, se le
   suman los términos que el diccionario da en el del libro (ver «Preguntar en otro idioma»).
4. **Sinónimos** (`src/Sinonimos.php`, `datos/sinonimos/<código>.tsv`): grupos como «carta, mensaje,
   misiva». La pregunta se amplía con los demás miembros del grupo, así «¿qué decía el mensaje?»
   encuentra la carta aunque el libro nunca diga «mensaje». Para un libro concreto, pon un
   `<libro>.sinonimos.tsv` junto al `.txt`: se suma al de su idioma.
5. **Índice** (`src/Indice.php`): cada pasaje es un vector de pesos TF-IDF normalizado. Una
   pregunta se convierte al mismo espacio, y el puntaje es el coseno entre los dos.
6. **Libros largos** (`src/Ajustes.php`, `src/Ventanas.php`): ver «Libros largos».
7. **Respuesta** (`src/Conversador.php`, `src/Dialogo.php`): si el puntaje de un pasaje pasa el
   umbral de 0,10, se cita (hasta dos; con IA, hasta cuatro se le dan al modelo). Si ninguno lo
   pasa, se dice que el libro no habla de eso.
8. **Redacción con IA** (`src/GeneradorClaude.php`): solo en el modo con IA.

Antes de todo eso, `src/Biblioteca.php` decide qué libros hay (los `.txt` y `.epub` de `ejemplos/`
y `mis-libros/`, y cada subcarpeta con libros como una colección) y `src/Epub.php` lee los EPUB.
Las colecciones, los EPUB y la web son solo PHP: el port a Java lee `.txt` de a uno.

## Documentación de arquitectura

Diagramas en [Mermaid](https://mermaid.js.org/) (`.mmd`) en `docs/`; GitHub y la mayoría de los
editores los dibujan, y `mmdc` (mermaid-cli) los convierte a SVG o PNG.

| Diagrama | Qué muestra |
|---|---|
| [`docs/contexto.mmd`](docs/contexto.mmd) | El sistema visto desde fuera: quién lo usa y qué datos lee. |
| [`docs/arquitectura.mmd`](docs/arquitectura.mmd) | Capas y componentes de PHP y de Java, y cómo `vectores.tsv` los mantiene iguales. |
| [`docs/clases.mmd`](docs/clases.mmd) | Clases del núcleo y sus relaciones. |
| [`docs/flujo-carga-e-indexado.mmd`](docs/flujo-carga-e-indexado.mmd) | Del libro (`.txt`, `.epub` o una carpeta) al índice TF-IDF al arrancar. |
| [`docs/flujo-pregunta.mmd`](docs/flujo-pregunta.mmd) | Qué pasa desde que preguntas hasta que recibes la respuesta, con y sin IA. |
| [`docs/pruebas-y-ci.mmd`](docs/pruebas-y-ci.mmd) | Las pruebas, la CI y la paridad entre PHP y Java. |

## Pruebas

```bash
php pruebas/ejecutar.php              # el núcleo, los 9 idiomas, el Quijote y su paráfrasis, los EPUB, las colecciones, la API web y el modo con IA (con un cliente falso)
php bin/vectores.php --comprobar      # que pruebas/vectores*.tsv estén al día
```

No necesitan el SDK ni red. Cuatro archivos guardan lo que PHP y Java tienen que dar igual, y los genera
`bin/vectores.php` (si cambias las palabras vacías, la raíz, los sinónimos, los perfiles o el índice,
regéneralos con `php bin/vectores.php --escribir`):

- `pruebas/vectores.tsv`: para cada consulta de `pruebas/consultas.txt`, el pasaje que queda primero
  en el cuento en español y su puntaje con seis decimales (con los sinónimos de `datos/sinonimos/es.tsv`).
- `pruebas/vectores-idiomas.tsv`: para cada frase de `pruebas/frases-idiomas.tsv` (28, en los 9
  idiomas y en uno sin perfil), los términos de búsqueda que salen.
- `pruebas/vectores-libros.tsv`: de cada cuento de `ejemplos/`, su idioma, título, autor y pasajes; y
  de cada pregunta de `pruebas/evaluacion-idiomas.tsv` (64), el pasaje que queda primero y su puntaje.
- `pruebas/vectores-cruzados.tsv`: de cada pregunta de `pruebas/evaluacion-cruzada.tsv` (72, hechas sobre
  un libro en otro idioma), los términos con que se busca, el pasaje que queda primero y su puntaje.

El port de Java lee los mismos archivos y debe dar lo mismo:

```bash
javac -encoding UTF-8 -d /tmp/chat-libros $(find java -name '*.java')
java -cp /tmp/chat-libros chatlibros.EjecutarPruebas   # las pruebas del port (la parte sin IA, sin la búsqueda para libros largos)
```

`pruebas/evaluacion.tsv` (en español) y `pruebas/evaluacion-idiomas.tsv` (en los otros ocho) tienen
preguntas de ejemplo con los pasajes que las responden, sobre el mismo cuento inventado. Las pruebas
miden en cuántas acierta la búsqueda: en español, con y sin sinónimos (8 de 8 contra 4 de 8); en los
otros ocho idiomas, 8 de 8 en cada uno (el ruso, 7 de 8 sin sus sinónimos). Es una evaluación
pequeña, sobre un solo texto inventado: sirve para notar si un cambio empeora la búsqueda, no como
medida general de calidad. Para tus libros, escribe tus propias preguntas.

Los EPUB se prueban con archivos que las propias pruebas arman al vuelo (EPUB 2 con NCX, EPUB 3 con
`nav`, entidades de HTML, DRM, rutas hostiles, entradas enormes, archivos que no son zip): no hay
ningún libro real en el repo, y necesitan `zip` y `dom`. Lo que **no** se probó es un EPUB real de
una librería (Project Gutenberg no responde desde donde se escribió esto): con el tuyo, si algo sale
raro, es un caso para agregar.

Con el Quijote se comprueba, además, que el archivo tenga sus 126 capítulos y nada de Gutenberg,
y que la búsqueda para libros largos acierte al menos 40 de 53 capítulos y supere por 8 a la de
párrafos (`pruebas/quijote.tsv`). Con la paráfrasis se comprueba que ninguna ventana del libro
produzca una palabra inventada, cada regla de modernización, los dos estilos y que la respuesta
principal traiga la palabra clave en al menos 36 de 53 (hoy 38).

El workflow `pruebas-chat-con-libros.yml` corre las dos y comprueba que los `vectores*.tsv` coincidan.

## Estructura

```text
src/          núcleo en PHP: Idioma, Plegado, Normaliza, Equivalencias, Sinonimos, Libro, Epub, Biblioteca, Ventanas, Ajustes,
              Parafrasea, Indice, Conversador, Dialogo, Api, Generador (interfaz), GeneradorClaude (modo con IA)
              y GeneradorError
bin/          chat.php (la conversación en la terminal), vectores.php (genera los vectores*.tsv), probar-ia.php
              (una pregunta de prueba contra la API real) y preparar-quijote.php (arma ejemplos/quijote.txt)
web/          la página (index.html, estilo.css, app.js) y api.php, la entrada de src/Api.php
composer.json  solo declara lo opcional (el SDK de Anthropic para el modo con IA; zip y dom para EPUB)
datos/        idiomas/ (un perfil por idioma), plegado.tsv, equivalencias.tsv (términos comunes entre idiomas),
              sinonimos/ (por idioma) y modernizar.json (las tablas del estilo moderno)
java/src/     port a Java de la búsqueda (con Idioma y Plegado), con Chat.java para la terminal
java/pruebas/ pruebas del port a Java
pruebas/      pruebas en PHP, consultas.txt, vectores*.tsv, evaluacion*.tsv (por idioma y cruzada), frases-idiomas.tsv y quijote.tsv
ejemplos/     muestra.txt (un cuento inventado para probar), el mismo en otros ocho idiomas (muestra-<código>.txt),
              quijote.txt (con sus sinónimos) y Obra de Elena Varela/ (una colección de dos cuentos inventados)
docs/         diagramas de arquitectura en Mermaid (.mmd)
```
