# Cambios del pulido

## Primer pulido
- ✅ C4 · `java/src/chatlibros/TextoPlano.java` · numera los capítulos repetidos (`Capítulo I · 2`), como PHP.
- ✅ C4 · `java/pruebas/chatlibros/PruebasModulos.java` · prueba de esa numeración.
- ✅ D1 · `00-LEEME.md` · guía corta, de Windows al VPS.
- ✅ D2 · `00-CONTEXTO_IA.md` · stack, arquitectura, decisiones y comandos.
- ✅ D3 · `despliegue/desplegar-vps.sh` · simula por defecto, `--aplicar` respalda y copia, sin `--delete`.
- ✅ Java · `java/src/chatlibros/` · la búsqueda de libro largo (`Ventanas`, `AjustesDeBusqueda`, `PreparadorDeTerminos`, dos pasos y cobertura en `BuscadorDePasajes`/`Indice`) y `pruebas/datos/vectores-largo.tsv` para comprobar que PHP y Java dan lo mismo.
- ✅ D4 · `02-PENDIENTES.md` · lo que queda, con prioridad.
- ✅ `.env.ejemplo` · variables con `<<COMPLETAR_...>>`.
- ⏳ C2, C3, C5 · no aplicables sin tu clave, un `.epub` real o una máquina Ubuntu (ver `02-PENDIENTES.md`).

## Segundo pulido
- ✅ C1 · `despliegue/desplegar-vps.sh` · si el respaldo falla, el script se detiene en vez de copiar sin respaldo.
- ✅ C2 · `despliegue/desplegar-vps.sh` · lee `.env` quitando los `\r` de un archivo hecho en Windows.
- ✅ C3 · `.env.ejemplo` y `00-CONTEXTO_IA.md` · aclaran que PHP no lee `.env` y que la clave se exporta.
- ✅ C4 · `despliegue/desplegar-vps.sh` · el respaldo no copia `datos/dinamicos/` (tus libros), para no duplicar el disco en cada despliegue.
- ✅ C5 · `01-CAMBIOS.md` · quitada la cifra escrita a mano de pruebas de Java, que se queda vieja.
- ✅ D2 · `00-CONTEXTO_IA.md` · añade `Medicion/`, `bin/medir.php` y `bin/generar-preguntas.php`, y que el libro largo es solo PHP.
- ✅ D4 · `02-PENDIENTES.md` · añade cobertura, callar mejor, BM25, PDF y DOCX, *紅樓夢* y las ramas por borrar.

## Tercer pulido
- ✅ C1 · `00-LEEME.md` y `README.md` · dicen qué paquetes instalar en Ubuntu (`php-cli php-mbstring php-zip php-xml`): sin `mbstring` el código falla.
- ✅ C2 · `00-LEEME.md` · avisa que el VPS necesita `rsync` (el respaldo lo corre allá).
- ⏳ C3, C4 y C5 · no se pueden aplicar sin tu clave de Anthropic, un `.epub` real o una máquina Ubuntu 24.04/26.04: siguen en `02-PENDIENTES.md`.

## Prueba con un EPUB real
- ✅ `02-PENDIENTES.md` · quitado «Probar un `.epub` real»: se probó con *Pride and Prejudice* de Project Gutenberg (edición ilustrada de 24 MB y sin imágenes): título, autor e idioma bien, 1.462 pasajes, 65 capítulos, 0,1 s, y el chat cita pasajes relevantes con su capítulo. Anotado el defecto de los pies de ilustración en los títulos.
- ⏳ Modo con IA · sigue sin probarse con la API real: el entorno de la nube no permite guardar una clave para los servidores de Anthropic.

## Callar mejor
- ✅ `src/Busqueda/Indice.php` y `src/Chat/Conversador.php` · el chat calla si el libro conoce menos del 40 % de las palabras de la pregunta (`Indice::fraccionConocida`, `Conversador::MIN_CONOCIDOS`), aunque algún pasaje pase el umbral: de 654 a 698 de 700 sin respuesta en las preguntas generadas, sin perder ninguna de las 2.240 con respuesta ni de las 65 escritas a mano.
- ✅ `java/src/chatlibros/` · `Indice` y `Conversador` hacen lo mismo; `pruebas/datos/vectores-libros.tsv` trae filas `silencio` (y `pruebas/datos/preguntas-fuera-de-tema.tsv` las preguntas).
- ✅ `docs/medicion.md` · sección «Palabras desconocidas para callar»: qué señales se probaron (la cobertura del mejor pasaje no sirvió) y por qué 698 de 700 sobrestima (con 18 preguntas naturales fuera de tema, 5 callan).

## Revisión de errores
- 🐞 B1 · `src/Libros/XhtmlAPasajes.php` · un `<br>` dentro de un párrafo pegaba las palabras (`verso uno<br/>verso dos` daba «verso unoverso dos»): se usaba `textContent`. Ahora `textoDe()` pone un espacio.
- 🐞 B2 · `src/Libros/XhtmlAPasajes.php` · el texto de `script`, `style`, `math`, `svg`… dentro de un párrafo o encabezado se colaba en el pasaje (`OMITIR` solo valía al recorrer hijo por hijo). Ahora `textoDe()` los salta. Dos pruebas nuevas en `pruebas/secciones/08-libros.php`.

## Proximidad entre las palabras
- ✅ `src/Busqueda/Indice.php` y `java/src/chatlibros/Indice.java` · `reordenarPorProximidad`: el puntaje sube si las palabras de la pregunta están juntas en el pasaje (peso 3; apagada en chino y japonés, donde empeora). Capítulo 1° de 75 a 80 % con ruido y de 85 a 88 % sin él.
- ✅ `pruebas/datos/vectores-largo.tsv` · regenerado: el port a Java da las mismas citas y puntajes. Pruebas nuevas en `pruebas/secciones/17-cobertura.php` y `PruebasLargo.proximidad`.
- ✅ `README.md` · «Libros largos» describe la cobertura y la proximidad; `00-CONTEXTO_IA.md` y `docs/medicion.md`, igual.

## Voto del capítulo
- ✅ `src/Busqueda/BuscadorDePasajes.php` y `java/src/chatlibros/BuscadorDePasajes.java` · el capítulo se elige por su mejor pasaje entre los 5 primeros, no por la suma. Capítulo 1° de 80 a 84 % con ruido, de 88 a 90 % sin él, de 56 a 70 % en chino.
- ✅ `pruebas/datos/vectores-largo.tsv` · regenerado; prueba nueva en `pruebas/secciones/17-cobertura.php` (con la suma, la prueba falla).

## BM25
- ✅ `src/Busqueda/Indice.php` y `java/src/chatlibros/Indice.java` · `buscarBm25` (k1 1,2; b 0,75; índice invertido): en un libro largo elige los candidatos en vez del coseno, y el umbral para callar sigue mirando el coseno. Capítulo a la primera de 76 % a 79 % en 2.240 preguntas de 8 libros (de 82 % a 86 % sobre el voto por el mejor pasaje), y de 45 a 47 de 65 a mano.
- ✅ `AjustesDeBusqueda` (`bm25`) y `BuscadorDePasajes` · PHP y Java; `pruebas/datos/vectores-largo.tsv` regenerado, pruebas nuevas en `pruebas/secciones/17-cobertura.php` y `PruebasNucleo`.
- ✅ `docs/medicion.md`, `README.md` y `02-PENDIENTES.md` · sección «BM25 para elegir los candidatos»; quitada la fila «BM25» de los pendientes.

## EPUB ilustrado
- ✅ `src/Libros/XhtmlAPasajes.php` · `sinPieDeIlustracion`: el pie de una ilustración que algunas ediciones de Project Gutenberg dejan delante del título («I hope Mr. Bingley will like it. CHAPTER II.») ya no se pega al capítulo, ni en la tabla de contenido ni en el encabezado. Solo si el título termina en una palabra de capítulo en MAYÚSCULAS y un número, y lo de delante trae alguna minúscula. *Pride and Prejudice* (EPUB real) queda con 66 capítulos y todos con su nombre («CHAPTER II.», «CHAPTER XXVII.»), más la portada y la licencia.
- ✅ `pruebas/secciones/08-libros.php` · pruebas del pie, de lo que no se toca (`BOOK I CHAPTER 1`) y de otros idiomas.
- ✅ `02-PENDIENTES.md` · quitada la fila de los títulos del EPUB ilustrado.

## BM25 también por párrafos
- ✅ `src/Busqueda/BuscadorDePasajes.php` y `java/src/chatlibros/BuscadorDePasajes.java` · en el modo de párrafos (libros cortos) los pasajes se ordenan por BM25 y cada uno tiene que pasar el umbral con su coseno (`porBm25`); `AjustesDeBusqueda::parrafos()` trae `bm25: true`. Capítulo a la primera de 50 % a 76 % forzando ese modo en 8 libros (2.240 preguntas), y de 58 % a 68 % en las 65 a mano; lo que calla no cambia.
- ✅ `pruebas/datos/vectores-cruzados.tsv` · regenerado (una pregunta cruzada cambia de pasaje); Java da lo mismo.
- ✅ `docs/medicion.md` y `README.md` · lo describen.

## Índice invertido, comillas y fallo de la IA
- ✅ `src/Busqueda/Indice.php` y `java/src/chatlibros/Indice.java` · índice invertido: una pregunta solo mira los pasajes con alguna de sus palabras. Mismos puntajes en 2.940 preguntas de 8 libros; en el libro largo en chino, la primera pregunta baja de 1,1 s a 15 ms y la memoria de 1.051 a 545 MB.
- ✅ `src/Busqueda/BuscadorDePasajes.php` y `src/Chat/Conversador.php` · la búsqueda en dos pasos, en métodos con nombre (`candidatos`, `reordenar`, `capitulosDe`); fuera tres propiedades que solo usaba el constructor.
- ✅ `src/Libros/Ventanas.php` y `java/src/chatlibros/Ventanas.java` · la comilla o el paréntesis de cierre se queda con su oración (antes se perdía: `«Ya voy.`), y también se corta con comillas tipográficas (“ ” ‘ ’ „).
- ✅ `src/Chat/Dialogo.php` · si la IA falla, una pregunta corta se responde completada con la anterior, y el aviso (`mensaje.error.ia-fallo`) va en el idioma de la pregunta.

## Libros muy largos: el índice se guarda armado
- ✅ `src/Busqueda/IndiceCompacto.php` · los datos del índice en unas pocas cadenas de bytes, de las que cada pregunta lee solo sus palabras; `Indice` trabaja sobre él.
- ✅ `src/Busqueda/CacheDeTerminos.php` · guarda los índices armados (antes, solo los términos), con suma de comprobación. El libro largo en chino se abre en 0,13 s (antes 1,8 s) y con 87 MB (antes 632).
- ✅ `src/Busqueda/PreparadorDeTerminos.php` y `src/Texto/Idioma.php` · la primera vez ya cabe en los 128 MB que PHP da de fábrica (103 MB; antes 472, y la web fallaba).
- ✅ `src/Estilo/Parafraseador.php` y `ElectorDeOracion.php` · piden al índice el peso de cada palabra en vez de recibir el de todo el libro.
- ✅ Mismas citas y puntajes en 2.940 preguntas de 8 libros.

## Callar mejor: palabras dichas de paso
- ✅ `src/Busqueda/Indice.php`, `src/Chat/Conversador.php` y sus iguales en Java · calla si el libro conoce la mitad de las palabras o menos y ninguna está en el 2 ‰ de sus pasajes: de 76 a 101 de 248 preguntas fuera de tema.
- ✅ `pruebas/datos/real/fuera/` · esas 248 preguntas, en ocho idiomas, para `bin/medir.php`.

## Menos repeticiones
- ✅ `src/Chat/Dialogo.php` · `iaActiva` queda marcada `@deprecated`: no la usa la aplicación.
- ✅ `pruebas/secciones/05-libros-largos.php` · la prueba de `Parafraseador::comprobar` pasaba aunque fallara la mitad; ahora comprueba las dos frases y una que debe rechazar.
- ✅ `src/Libros/Libro.php` · `numerarRepetido`: la numeración de los capítulos repetidos, que estaba en `Epub` y en `TextoPlano`.
- ✅ `pruebas/` · `correr_script`, `$rechaza` y `$codigoCon`, para no repetir cómo se corre un script o se pide algo a la web.
- ✅ `src/Consola/Consola.php` · `intentar` (abrir un libro o decir por qué no) y `soloOpciones` (argumentos desconocidos), que repetían cinco scripts de `bin/`.
- ✅ `src/Texto/Lineas.php` y `Normalizador.php` · `opciones` y `palabrasTalCual`, copiadas en dos clases cada una.
- ✅ `src/Estilo/ElectorDeOracion.php`, `src/Libros/TablaDeContenido.php` y `src/Manifiesto/` · cada regla repetida, en un solo método.
- ✅ `java/src/chatlibros/BuscadorDePasajes.java` · los mismos pasos con nombre que en PHP (`candidatos`, `reordenar`, `capitulosDe`).
- ✅ `pruebas/` · `cuento_de` y `$pedirObra`. Nada cambia en las respuestas.

## Sangrías, comillas de las citas y despliegue
- ✅ `src/Texto/Lineas.php` y `java/src/chatlibros/Lineas.java` · `recortar` quita también los espacios de Unicode: un `.txt` chino o japonés sangrado con «　» perdía el título, los capítulos y los párrafos.
- ✅ `datos/estaticos/idiomas/` · «第２章» (cifras anchas) abre capítulo; `mensaje.comillas-de-cita` en chino y japonés, y las etiquetas de la web para lectores de pantalla en cada idioma.
- ✅ `src/Chat/Conversador.php` y `java/src/chatlibros/Conversador.java` · un libro corto se cita con las comillas de su idioma, como ya hacía uno largo.
- ✅ `despliegue/desplegar-vps.sh` · lee `.env` como datos: con un `<<COMPLETAR_…>>` sin completar fallaba con un error de sintaxis.
- ✅ `bin/preparar-gutenberg.php` · no pisa un libro corregido a mano, acorta los títulos larguísimos y avisa si sobra un argumento.

## PHP y Java, comparados con textos al azar
- ✅ `src/Libros/Ventanas.php`, `src/Texto/Lineas.php`, `src/Chat/Conversador.php` y sus ports a Java · los mismos espacios de los lados en los dos (`Lineas::recortar`).
- ✅ `java/src/chatlibros/TextoPlano.java` y `PreparadorDeTerminos.java` · un título con un separador de línea de Unicode, y el orden de los temas, como en PHP.
- ✅ `datos/estaticos/plegado.tsv` · `ς → σ`: una palabra griega se encuentra igual en mayúsculas y minúsculas, en cualquier versión de PHP.
- ✅ `bin/chat.php` y `java/src/chatlibros/Chat.java` · se entiende una pregunta escrita en una terminal en Windows-1252.

## Citas cortadas en «Mr.»
- ✅ `src/Libros/Ventanas.php`, `java/src/chatlibros/Ventanas.java` y `abreviaturas` en `datos/estaticos/idiomas/` · el punto de una abreviatura o de una inicial ya no cierra la oración: en *Pride and Prejudice*, 22 de 300 respuestas terminaban en «Mr.» o parecido. La búsqueda acierta lo mismo (1.200 preguntas: capítulo 1° 986 → 982, 3° 1.140 → 1.144).
- ✅ `src/Libros/Gutenberg.php` · «_cursiva_» y «--» se limpian al preparar un libro (los ya preparados hay que prepararlos otra vez).

## Una idea, un voto: elección del pasaje
- ✅ `src/Busqueda/Indice.php`, `src/Busqueda/BuscadorDePasajes.php`, `src/Chat/Conversador.php` (`ideasParaBuscar`) y sus ports a Java · una palabra y sus sinónimos o traducciones cuentan como una sola idea, y pesa más que el pasaje las traiga todas (cobertura de 4 a 12, salvo en chino y japonés). Capítulo a la primera, con 2.400 preguntas generadas: 2.097 → 2.133.
- ✅ `docs/medicion.md` («Una idea, un voto») · lo medido, y lo que se probó y no ayudó.

## Menos repetición de reglas (sin cambiar resultados)
- ✅ `src/Texto/Idioma.php` (`esCjk`, `espacio`) y `src/Libros/Libro.php` (`perfil`) · «¿es chino o japonés?», «¿espacio o nada?» y «el idioma de este libro» se preguntan en un solo sitio; en Java, `Idioma.esCjk` y `espacio`.
- ✅ `src/Texto/DetectorDeIdioma.php` (`porEscritura`) y su port · los umbrales de kana, ideogramas y cirílico, que estaban dos veces.
- ✅ `src/Chat/Conversador.php` (`traducciones`, `cita`) y su port · la traducción de la pregunta y la forma de citar; sin sinónimos se usa una lista vacía en vez de preguntar cada vez si la hay.
- ✅ `src/Medicion/Aciertos.php` (`contieneAlguna`), `src/Manifiesto/ClasificadorDeArchivos.php` (`extensionDe`, `esCodigo`), `src/Libros/ZipDeLibro.php` (`sinAvisosDeXml`), `java/src/chatlibros/Indice.java` (`idf`) y `web/app.js` (`ponerTextos`, `mostrarMensaje`) · lo mismo, en su módulo.

## Menos repetición, segunda pasada (sin cambiar resultados)
- ✅ `src/Texto/DetectorDeIdioma.php` (`deLaPregunta`) y su port · en qué idioma se contesta: estaba en `Conversador` y en la web.
- ✅ `src/Libros/TextoPlano.php` y su port · las etiquetas («título», «autor»…) de todos los idiomas se juntan de una sola vez.
- ✅ `src/Vectores/GeneradorDeVectores.php` (`primero`) · la misma búsqueda para los vectores en español y los de cada idioma; `lineas` queda `@deprecated`.
- ✅ `bin/chat.php`, `bin/medir.php` y `src/Manifiesto/` (`SIN_DESCRIPCION`) · condiciones, totales y textos que se repetían.
- ✅ Pruebas · `acierta_pasaje` en PHP; `conversadorDe`, `numeroDePasaje` y `aciertaPasaje` en Java.

## Código que no usaba nadie, borrado a pedido de la persona
- ✅ `pruebas/ejecutar.php` y `EjecutarPruebas.java` · importaciones sin uso y `lineas_de`.
- ✅ `datos/estaticos/idiomas/` · `mensaje.web.error-carga`: si la lista de libros no carga, la página no tiene textos traducidos que mostrar.
- ✅ `Dialogo::libro`, `GeneradorDeVectores::lineas` y `Libro::TITULO_POR_DEFECTO` en PHP; en Java, las dos constantes de `Libro`, `Conversador.noEncuentro()` sin pregunta, y `Normalizador.palabras` y `terminos` con idioma.

## Una sola forma de buscar
- ✅ `BuscadorDePasajes` y `AjustesDeBusqueda` (PHP y Java) · fuera la búsqueda ordenada solo por coseno, que la aplicación nunca activaba, y su interruptor `bm25`. BM25 ordena y el coseno decide si se cita o se calla, como hasta ahora. `Indice::buscar` se queda: con él se calculan los vectores.
- ✅ `pruebas/secciones/17-cobertura.php` y `PruebasNucleo.java` · adaptadas: ya no hay que pedir BM25. Las de `15-modulos.php`, que pasaban por la búsqueda vieja, prueban ahora la que usa la aplicación.

## EPUB probados con libros reales
Nueve EPUB de Project Gutenberg (en, es, fr, de, zh, ja), que no se guardan en el repo.
- ✅ `src/Libros/XhtmlAPasajes.php` · la licencia de Project Gutenberg ya no se cita como texto del libro, ni su índice impreso; las llamadas de nota, los números de página y la furigana no se pegan a las palabras; un título de más de 120 caracteres ya no deja su texto en el capítulo anterior (pasaba en el *Quijote*); «I» en un `h4`–`h6` abre capítulo; `<center>`, `<a>` o `<span>` con párrafos dentro no los juntan.
- ✅ `src/Libros/Epub.php` · si cada parte reinicia sus capítulos, se numeran («I · 2») en vez de fundirse: *War and Peace* pasa de 42 a 366.
- ✅ `src/Libros/TablaDeContenido.php` · la NCX se encuentra por su tipo si el spine no dice cuál es.
- ✅ `src/Libros/Gutenberg.php` · un título de varias líneas queda entero, y con varios idiomas vale el primero.
- ✅ `src/Libros/TextoPlano.php` y su port · sin la furigana ni las notas de Aozora Bunko.
- ✅ `src/Web/Api.php` · una pregunta que es solo el espacio ancho japonés cuenta como vacía.

## Cuarto pulido
- ✅ C1 · `src/Ia/GeneradorClaude.php` · una respuesta que llega al largo máximo dice que quedó cortada, en vez de parecer completa.
- ✅ C2 · `src/Ia/GeneradorClaude.php` · cualquier otra falla del modo con IA (sin Guzzle, una página web en vez de la respuesta) muestra la búsqueda con un aviso; antes cortaba la terminal y daba un 500 vacío en la web.
- ✅ C3 · `despliegue/desplegar-vps.sh` · rechaza `~`, `/` y `.` como `VPS_RUTA`: con `~` copiaba sobre la carpeta personal sin respaldo.
- ✅ C4 y D4 · `02-PENDIENTES.md` · Ubuntu 24.04 y 26.04 ya probados; quitada una afirmación sin probar sobre el modo con IA.
- ✅ D2 · `00-CONTEXTO_IA.md` · la regla para callar, qué pasa si falla la IA y las versiones probadas.
- ✅ Pruebas · `pruebas/secciones/02-ia.php` (C1 y C2) y `31-sangrias-y-citas.php` (C3).
- ➖ D1 y D3 · ya existían y estaban al día (D3 solo cambia por C3).

## Libros viejos que no están en UTF-8
- ✅ `src/Texto/Codificacion.php` y su port · un `.txt` en Windows-1251, KOI8-R, CP866 (ruso), GB18030, Big5 (chino), Shift_JIS o EUC-JP (japonés) se reconoce por las letras que más se repiten; antes se leía como Windows-1252 y salía basura. Probado con nueve libros reales en cada una de sus codificaciones; los de lenguas latinas siguen igual.
- ✅ `TextoPlano` (PHP y Java) · los ideogramas de la furigana van por rango: `\p{Han}` incluye signos como «《» en las versiones nuevas de PCRE y en Java no.

## Revisión con entradas dañadas y raras
- ✅ C1 · `src/Texto/Codificacion.php`, `Normalizador.php` y sus ports · unos pocos bytes dañados, o un archivo cortado, ya no estropean un `.txt` en UTF-8.
- ✅ C2 · `src/cargar.php`, `00-LEEME.md`, `README.md` · sin `mbstring` se dice qué instalar; pasos para activarla en Windows.
- ✅ C3 · `src/Libros/XhtmlAPasajes.php` · los capítulos de un EPUB en UTF-16, Windows-1251 u otra codificación declarada se leen bien, y un `<meta charset>` equivocado no los estropea.
- ✅ C4 · `despliegue/desplegar-vps.sh` · `VPS_RUTA` no admite `..` ni `$`.
- ✅ C5 · `src/Libros/TextoPlano.php` y su port · un `.txt` de Project Gutenberg sin preparar se lee sin encabezado ni licencia.
- ✅ C6 · `src/Texto/Codificacion.php` y su port · un `.txt` en UTF-16 sin marca inicial se reconoce.
- ✅ C7 · `README.md` · el port pide Java 16, no 17.
- ✅ D1 a D4 · `00-LEEME.md`, `00-CONTEXTO_IA.md` y `02-PENDIENTES.md` al día; `desplegar-vps.sh`, con C4.

## Letras partidas y espacios de más
- 🐞 `src/Estilo/ElectorDeOracion.php` · una oración larga recortada en «жить;» o «开会；» salía con la última letra rota: `rtrim` quita bytes, no signos.
- 🐞 `src/Texto/Lineas.php` (`unir`) y su port · en chino y japonés, juntar líneas u oraciones metía espacios que el libro no tiene, y una palabra partida entre dos líneas no se encontraba.
- 🐞 `src/Libros/TextoDeXhtml.php` y `TablaDeContenido.php` · «Chapter 1The start»: un bloque dentro de un encabezado, o un `<br>` en la tabla de contenido, pegaban las palabras.
- 🐞 `src/Libros/Libro.php` y `TextoPlano.java` · «Idioma: en-GB» vale en un `.txt` como ya valía en un EPUB.
- 🐞 `src/Libros/Gutenberg.php` · un título largo que parte en dos líneas la marca de inicio ya no deja el libro sin título, autor ni licencia quitada.
- 🐞 `src/Web/ListaDeLibros.php` y `Conversador::admiteEstilos` · la web ofrecía el estilo original en libros donde no hacía nada (cortos o en otro idioma).
- 🐞 `src/Busqueda/CarpetaDeCopias.php` · borra los archivos que dejó a medias un pedido interrumpido.
- 🧩 `src/Libros/TextoDeXhtml.php` · separado de `XhtmlAPasajes`; `Epub::leer`, en pasos con nombre; el número de capítulo y la marca de Gutenberg, en un solo sitio (`TextoPlano`).
- ✅ `pruebas/secciones/20-letras-partidas-y-espacios.php` · una prueba por error; en `vectores-largo.tsv`, mismos capítulos y puntajes: solo cambia el hash de los textos citados.

## Archivos que no son libros y colecciones con un libro roto
- 🐞 `src/Libros/Libro.php`, `src/Texto/Codificacion.php` y sus ports · un PDF, un Word, un Office antiguo o un RTF se leían como un libro y el chat respondía con basura: ahora se dice qué es. En Java, el chat lo dice sin volcar la traza.
- 🐞 `src/Libros/Biblioteca.php` · un libro roto tumbaba la colección entera: se salta, y la terminal y la lista de la web dicen cuál falta.
- 🐞 `src/Estilo/Modernizador.php` · una tabla escrita como lista, o con un número como palabra, cortaba la conversación con un error de PHP.
- 🐞 `src/Texto/Idioma.php`, `Idioma.java` y `web/app.js` · un título que diga «{autor}» salía cambiado en los mensajes.
- 🐞 `src/Libros/TextoPlano.php` y su port · si el título parte en dos líneas la marca de inicio de Gutenberg, la segunda quedaba como texto del libro.
- 🐞 `despliegue/desplegar-vps.sh` · aceptaba `/home/usuario` y `/root` (la carpeta personal, ya rechazada como `~`) y una comilla en la ruta, que rompía el comando del respaldo.
- 🐞 `web/app.js` · sin ningún libro legible, dejaba preguntar.
- 🐞 `src/Busqueda/CarpetaDeCopias.php` · en Windows, PHP da siempre permisos 0777 y la caché nunca se usaba (visto en el código; sin probar en un Windows).
- 🧩 `src/Chat/TerminosDeLaPregunta.php` y su port · los términos, sinónimos y traducciones de una pregunta, fuera de `Conversador`; `src/Medicion/Medidor.php`, fuera de `bin/medir.php`; en Java, `Libro.armar`, `idiomaDe` y `numerarRepetido`, como en PHP.
- 🧹 `datos/estaticos/idiomas/` · palabras vacías repetidas en francés, japonés y portugués.
- ✅ `pruebas/secciones/21-entradas-que-no-son-libros.php`, `31-sangrias-y-citas.php` y `PruebasModulos.java`.

## Lo que borró #1521, a `_Garbage/` (25 dic 2026)
- 📦 `_Garbage/README.md` · los métodos, constantes y textos sin uso vuelven del historial y se guardan como referencia, a pedido de la persona. La app no cambia.

## Leer más rápido un libro largo
Medido con un libro inventado de 1 MB (2.400 párrafos, 4.328 ventanas) y el índice ya guardado: una pregunta completa en un proceso nuevo, como en la web, baja de 87 a 44 ms. En uno de prueba en chino casi no cambia (27 ms).
- ⚡ `src/Libros/Ventanas.php` · la abreviatura se busca solo en el final de la oración, y el corte de chino y japonés, solo si el texto trae «。», «！» o «？».
- ⚡ `src/Texto/Lineas.php` · `recortar()` no recorre un texto que empieza y termina en un signo ASCII visible.
- ⚡ `src/Libros/TextoPlano.php` · para saber si una línea abre un capítulo se pliega su comienzo, no el párrafo entero.
- ⚡ `src/Busqueda/CacheDeTerminos.php` · la clave de la copia se calcula con `xxh128` en vez de SHA-256. Las copias de antes dejan de usarse y se borran solas.
- ✅ `pruebas/secciones/22-atajos-de-lectura.php`. Java no cambia: los resultados son los mismos.

## Saludos con pregunta y datos del libro en medio del texto
- 🐞 `src/Texto/Intenciones.php`, `src/Chat/TerminosDeLaPregunta.php` y sus ports · «Hola, ¿qué decía la carta?» solo recibía el saludo: ahora se responde la pregunta, y el saludo no cuenta como palabra buscada. «Hola, Ana» y «Hola, ¿cómo estás?» siguen siendo saludos (cortesías nuevas en los 9 idiomas).
- 🐞 `src/Texto/Intenciones.php`, su port y `intencion.resumen.libro` en los perfiles · «resumen de la carta» o «¿de qué trata la carta?» daba el resumen del libro entero: ahora se busca la carta. «Resumen», «resumen del libro» y «resumen de <título>» siguen dando el del libro, y se entiende «dame un resumen».
- 🐞 `src/Libros/TextoPlano.php` y su port · «Autor: no me obligues», dicho por un personaje, cambiaba el autor del libro y desaparecía del texto. Los datos del libro se leen solo al principio y una vez.
- 🐞 `bin/preparar-gutenberg.php` · convertía un PDF en un libro ilegible: lo rechaza, como el chat.
- 🐞 `src/Estilo/ElectorDeOracion.php` · ponía «(…)» entre dos cláusulas seguidas, donde no faltaba nada.
- 🐞 `web/app.js` · sin conexión con el servidor mostraba el mensaje del navegador, en inglés.
- 🧩 `src/Busqueda/Reordenador.php` y su port (fuera de `Indice`, que conserva sus métodos), `src/Libros/EtiquetasDeLibro.php` (fuera de `TextoPlano`), `src/Manifiesto/NotaDeCalidad.php` (fuera de `AnalizadorDeArchivo`) y `RespuestasDeReglas::intencion` (fuera de `Conversador`).
- ✅ `pruebas/secciones/23-saludos-y-datos-del-libro.php`, `16-generador-de-preguntas.php` y `PruebasModulos.java`.

## Libros en Word y PHP 8.5
- ➕ `src/Libros/Docx.php` y `EstilosDeDocx.php` · lee `.docx` en la terminal, la web y las colecciones: capítulos por estilo o por «Capítulo N», título y autor del texto o de las propiedades. Un `.docx` con contraseña o un `.doc` antiguo se rechazan y dicen qué hacer.
- 🧩 `src/Libros/ZipDeLibro.php` · abrir el zip y sus topes, en un solo sitio para EPUB y Word (`leerArchivo`).
- 🐞 `src/Libros/CarpetaDeLibros.php` · los «~$libro.docx» que Word deja con un documento abierto no son libros.
- ✅ `.github/workflows/pruebas-chat-con-libros.yml` · las pruebas corren también en PHP 8.5.
- ✅ `pruebas/secciones/24-word.php` y `PruebasTerminal.java`.

## Libros en PDF
- ➕ `src/Libros/Pdf.php`, `PaginasDePdf.php` y `ParrafosDePdf.php` · lee `.pdf` en la terminal, la web y las colecciones con el programa `pdftotext`, si está instalado: deduce párrafos y capítulos por la posición y el alto de las líneas. Si falta, o el PDF está escaneado o tiene contraseña, dice qué hacer.
- 🧩 `src/Libros/DocumentoATexto.php` · título, autor, portada y capítulos, en un solo sitio para Word y PDF (fuera de `Docx`).
- ✅ `pruebas/secciones/25-pdf.php` y `PruebasTerminal.java`; la CI instala `poppler-utils`.

## Contexto al día
- ✅ C5 · `00-CONTEXTO_IA.md` · la CI corre también PHP 8.5.

## Encabezados que no lo eran
- 🐞 `src/Libros/EtiquetasDeLibro.php` y su port · un párrafo largo que empieza por «Capítulo 3 de la ley…» se convertía entero en título y no se podía buscar; y en un `.txt` con líneas cortadas, «capítulo anterior, la casa…» a mitad de una oración abría un capítulo falso.
- 🐞 `datos/estaticos/idiomas/ja.tsv` y `zh.tsv` · «第四回中既將…» o «第一章では…», que son texto, ya no abren capítulo.
- 🐞 `src/Libros/DocumentoATexto.php` · en un Word o un PDF, un párrafo que empieza por «#1» es texto.
- 🐞 `src/Libros/AdornosDePagina.php` · en un PDF, un diálogo corto («—No.») arriba de tres páginas lejanas se borraba como si fuera un encabezado; y los números de página en romanos («xii») se quedaban en el texto.
- 🧩 `AdornosDePagina` (fuera de `ParrafosDePdf`), `src/Medicion/Azar.php` (fuera de `GeneradorDePreguntas`), `java/src/chatlibros/EtiquetasDeLibro.java` (fuera de `TextoPlano`, como en PHP) y `Docx::hijos`.
- 🏷️ `Indice::reordenarPorCobertura` y `reordenarPorProximidad` (PHP y Java) quedan `@deprecated`: solo los usan las pruebas.
- ✅ `pruebas/secciones/26-encabezados-que-no-lo-son.php` y `PruebasModulos.java`.

## Citas sin retoques
- 🐞 `src/Estilo/ElectorDeOracion.php` · al recortar una oración larga, «Juan 3:16» quedaba en «Juan 3: (…)» y «las 12:30», en «las 12 (…)»; y en chino se colaba un espacio entre dos cláusulas.
- 🐞 `src/Estilo/RayasDeDialogo.php` · «—¿Vienes? —preguntó Ana—. Es tarde.» salía como «¿Vienes?. Es tarde.».
- 🐞 `src/Libros/XhtmlAPasajes.php` · en un EPUB con el número y el nombre del capítulo en dos encabezados se perdía el número: se citaba «El relojero» y ahora «Capítulo 1: El relojero».
- 🐞 `src/Texto/Cjk.php` y su port · «々» y «〇» se buscan como los demás ideogramas: «佐々木» era «佐» y «木» sueltos.
- 🐞 `src/Libros/Ventanas.php` y su port, y `XhtmlAPasajes::unirCortos` · dos párrafos cortos en chino o japonés se unen sin espacio.
- 🧩 `src/Libros/BloquesDeXhtml.php` (fuera de `XhtmlAPasajes`) y `src/Manifiesto/VersionMinima.php` (fuera de `ClasificadorDeArchivos`).
- ✅ `pruebas/secciones/27-citas-sin-retoques.php`, `PruebasModulos.java` y una frase más en `pruebas/datos/frases-idiomas.tsv`.

## Separadores de escena y colecciones
- 🐞 `src/Texto/Lineas.php` (`esAdorno`) y su port · «# # #» entre dos escenas abría un capítulo sin nombre y el texto que seguía perdía el suyo; y «* * *» era un pasaje, o salía dentro de una cita. Ahora solo separan párrafos, en un texto, un Word, un PDF y un EPUB.
- 🐞 `src/Libros/Libro.php` (`coleccion`) · dos tomos con el mismo título en una carpeta se fundían en uno: el segundo es ahora «Obras · 2».
- 🐞 `src/Libros/Biblioteca.php` · un libro sin texto de una carpeta se saltaba sin avisar; y con `php bin/chat.php .` la colección se llamaba «.».
- 🧩 `src/Texto/PalabrasDeIdioma.php` (fuera de `Idioma`).
- ✅ `pruebas/secciones/28-separadores-y-colecciones.php` y `PruebasModulos.java`.

## Preguntas de seguimiento sin IA
- ✅ `Seguimiento` (PHP y Java) · «¿Y la hermana?» o «¿Por qué?» se buscan junto con la pregunta anterior, también sin IA: terminal, página web y Java. Solo se citan pasajes que hablen de lo nuevo; si no hay, se busca la pregunta sola.
- ✅ `datos/estaticos/idiomas/*.tsv` · `intencion.seguimiento.inicio`: con qué empieza una pregunta así en cada idioma.
- ✅ `Dialogo` · la pregunta anterior es la última con tema: un saludo, «¿quién lo escribió?» o «¿por qué?» no cuentan, tampoco con IA.
- ✅ `pruebas/datos/seguimientos.tsv` y `vectores-seguimiento.tsv` · 19 parejas en los 9 idiomas, iguales en PHP y Java; pruebas en `pruebas/secciones/29-preguntas-de-seguimiento.php`.

## Encabezados enormes y resúmenes que siguen a otra pregunta
- 🐞 `src/Libros/XhtmlAPasajes.php` · un EPUB mal cerrado, con el capítulo entero dentro de un encabezado, rompía una expresión regular con un aviso de PHP; y un título así en la tabla de contenido pasaba a ser el nombre del capítulo.
- 🐞 `Intenciones` (PHP y Java) · «¿Y un resumen?» respondía «No encuentro eso», y «¿Y un resumen de la carta?» buscaba también la palabra «resumen».
- 🐞 `Seguimiento` (PHP y Java) · el «allora» de «Allora la sorella?» contaba como lo nuevo de la pregunta, y valía un pasaje que solo dijera «allora»; y «Allora?» no encontraba nada.
- 🧩 `src/Chat/RedactorDeCitas.php` (fuera de `Conversador`) · de los pasajes al texto de la respuesta.
- ✅ `pruebas/secciones/30-encabezados-enormes-y-resumenes.php` y tres parejas más en `seguimientos.tsv`.

## Nombres que dicen lo que son
- 🐞 `src/Libros/Docx.php` · un Word con el documento en la raíz del zip se leía sin sus estilos: ningún «Título 1» abría capítulo.
- 🐞 `src/Libros/Pdf.php` · la copia de un PDF ya convertido no se rehacía al cambiar `Lineas` o `EtiquetasDeLibro`, que también deciden su texto.
- 🏷️ `ZipDeEpub` → `ZipDeLibro` (también abre los Word) y `17-sangrias-y-citas.php` → `31-sangrias-y-citas.php` (había dos secciones 17). Una prueba revisa que no se repita un número.
- 🏷️ Variables de una letra con su nombre en 18 archivos de `src/`, 2 de `bin/` y 2 de Java (`$i` → `$idioma`, `$p` → `$parrafo`, `a` → `analisis`…).
- 🧩 `Cjk::preferirPares` (PHP y Java), `Codificacion::primerosBytes` y `CarpetaDeCopias::temporal` · tres cosas que se hacían por duplicado.
- 📝 `README.md`, `00-CONTEXTO_IA.md` y `docs/*.mmd` · ya hablan de Word, PDF, BM25 y las preguntas de seguimiento.

## Comillas de cierre y turnos anteriores
- 🐞 `Ventanas` (PHP y Java) · una oración que cierra con comillas alemanas («“» o ««») o con el «»» francés tras un espacio se pegaba a la que sigue: en *Buddenbrooks* salen 880 oraciones más, y las citas son más cortas. El acierto no cambia (265 de 300 preguntas; antes 266).
- 🐞 `java/src/chatlibros/Chat.java` · presentaba en español un libro de cualquier idioma; ahora usa los mismos textos que PHP.
- 🐞 `src/Chat/Conversador.php` · un «/original» en el historial cambiaba el estilo de la pregunta de ahora (`tieneTema`, también en Java).
- 🐞 `src/Chat/Dialogo.php` · si fallaba la IA, la respuesta se presentaba según las dos preguntas juntas y no según la de ahora.
- 🐞 `src/Estilo/Modernizador.php` y `Parafraseador.php` · las palabras que la garantía permite se acumulaban de una respuesta a otra.
- 🐞 `extracto` (PHP y Java) · en chino y japonés una cita cortada terminaba en «，…».
- 🐞 `src/Web/PedidoDePregunta.php` · la web no quitaba de la pregunta los espacios de Unicode; la terminal, sí. Y `--estilo=` sin valor dice que falta el valor.
- 🧩 `PedidoDePregunta` y `PedidoRechazado` (fuera de `Api`), `src/Consola/ArgumentosDeChat.php` (fuera de `bin/chat.php`), y en piezas con nombre `ParrafosDePdf::armar` y `AnalizadorDeArchivo::analiza`.
- 🧩 `Intenciones::esCorta` y `esPregunta`, `Lineas::sinPausaFinal` y `tieneTema` (PHP y Java) · reglas que estaban escritas dos o tres veces. `Intenciones::coincide` pierde un parámetro que siempre valía `false` y se llama `contiene`.
- ✅ `pruebas/secciones/32-comillas-de-cierre-y-turnos.php`, `PruebasTerminal.java`, `PruebasIdiomas.java` y cinco textos más en `frases-oraciones.txt`.

## Signos invisibles y títulos de Word
- 🐞 `src/Texto/Lineas.php`, `src/Libros/TextoPlano.php`, `src/Libros/TextoDeXhtml.php` (y Java) · un guion opcional o un espacio de ancho cero dentro de una palabra la partían («ca-mi-no»), y no se encontraba; una marca de inicio en medio de un archivo escondía el capítulo que la seguía.
- 🐞 `src/Libros/DocumentoATexto.php` · en un Word cuyo título era «Capítulo 1: …» (Word propone la primera línea) se perdía ese capítulo; «Capítulo 2» con el estilo del título se tomaba por título; y un capítulo entero con estilo de encabezado quedaba como título.
- 🐞 `src/Estilo/RayasDeDialogo.php` · «Es un «no»» perdía la última comilla, y «—dijo Ana. —Y tú» dejaba una raya suelta.
- 🐞 `despliegue/desplegar-vps.sh` · con dos barras al final de `VPS_RUTA`, el respaldo caía dentro de la propia carpeta.
- ✅ `datos/estaticos/plegado.tsv` · letras unidas («ﬁn» → «fin») y de ancho completo («ＡＢ１» → «ab1»).
- ✅ `Sinonimos` y `Cjk` (PHP y Java) · los grupos se separan también con «，» y «、»; los ideogramas de las extensiones G en adelante cuentan como chinos.

## Respuestas de cortesía
- ✅ `src/Texto/Intenciones.php`, `src/Chat/RespuestasDeReglas.php` (y Java) · «gracias» y «adiós» tienen su respuesta en los 9 idiomas; antes, «No encuentro eso». «Gracias, ¿quién es Ana?» responde la pregunta, y «adiós a las armas» se busca en el libro.
- ✅ `datos/estaticos/idiomas/*.tsv` · `intencion.gracias.inicio`, `intencion.despedida.inicio`, `intencion.cortesia.inicio` (lo que puede acompañarlas: «por todo», «ok»), `mensaje.gracias` y `mensaje.despedida`.
- ✅ `pruebas/datos/intenciones.tsv` · los mensajes que comprueban PHP y Java.

## Preguntas por el libro y por lo que pasa en él
- 🐞 `src/Texto/Intenciones.php` (y Java) · «¿Cómo se llama el relojero?» contestaba el título del libro, «¿Quién escribió la carta?», su autor, y «¿Quién ayuda a Tomás?», la ayuda, en los 9 idiomas. Ahora se buscan: tras la frase solo puede hablarse del libro entero.
- ✅ `datos/estaticos/idiomas/*.tsv` · `intencion.ayuda.sola`, `intencion.autor.sola` e `intencion.titulo.sola` («autor», «título»: antes no se entendían), más formas de preguntarlo («¿cómo se titula?») y «no, gracias».
- ✅ `pruebas/datos/intenciones.tsv` · reemplaza a `cortesia.tsv`: también los casos de autor, título y ayuda.

## Guía del VPS y dependencias
- ✅ C1 · `00-LEEME.md` · pasos para activar el modo con IA en el VPS (el despliegue no copia `vendor/`); Word, junto a EPUB, entre lo que necesita `zip` y `xml`.
- ✅ C2 · `composer.json` y `README.md` · nombran Word y PDF (`pdftotext`).
- ✅ D1 · `00-LEEME.md` · actualizado con C1.
- ✅ D2 · `00-CONTEXTO_IA.md` · dependencias opcionales y qué se contesta con reglas.
- ⏭️ D3 · `despliegue/desplegar-vps.sh` · sin cambios: ya cumple.
- ✅ D4 · `02-PENDIENTES.md` · preguntas por capítulo y sobre el propio chat.

## Guía de Windows y del modo con IA
- ✅ C1 · `00-LEEME.md` · en Windows, `zip` sirve para EPUB y Word.
- ✅ C2 · `00-LEEME.md` · pasos del modo con IA en PowerShell.
- ✅ C3 · `00-LEEME.md` · en el VPS el SDK se instala una sola vez.
- ✅ D1 · `00-LEEME.md` · actualizado con C1, C2 y C3.

