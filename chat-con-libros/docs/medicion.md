# Medición con libros reales

Hasta ahora la búsqueda solo se había medido con el cuento inventado de `datos/estaticos/ejemplos/` (en los 9 idiomas) y con el *Quijote*. Esta es la primera medición con libros reales de varios idiomas, hecha con `bin/medir.php` y las preguntas de `pruebas/datos/real/`. Los libros no están en el repositorio (`datos/dinamicos/mis-libros/` está en `.gitignore`): se bajan de Project Gutenberg y se preparan con `bin/preparar-gutenberg.php`.

## Cómo se mide

```bash
php bin/preparar-gutenberg.php pg1342.txt datos/dinamicos/mis-libros/medicion/en-1342.txt        # y los demás
php bin/medir.php datos/dinamicos/mis-libros/medicion/en-1342.txt pruebas/datos/real/en-1342.tsv [más pares…] [--modo=auto|parrafos|largo] [--detalle]
```

Cada pregunta trae **claves**: palabras que solo salen en el pasaje que la responde (`pregunta<TAB>clave|clave`). De las claves sale la respuesta correcta: los capítulos donde aparece alguna. Si son 1, 2 o 3, la pregunta es válida; si no aparece o está en más de 3, no distingue nada y se descarta (el script lo dice). Las claves casi nunca están en la pregunta, así que no se mide una coincidencia de palabras sino si la búsqueda llega al pasaje por lo que la pregunta describe. Se cuenta:

- **cap 1°**: el primer resultado es de un capítulo correcto.
- **cap 3°**: alguno de los tres primeros lo es.
- **clave**: el primer resultado trae una clave en su texto (es el pasaje que responde, no solo el capítulo).

## Los libros

| Libro | Idioma | Gutenberg | Preguntas válidas |
|---|---|---|---|
| *Pride and Prejudice* (Austen) | en | #1342 | 12 |
| *Madame Bovary* (Flaubert) | fr | #14155 | 10 |
| *Dom Casmurro* (Machado de Assis) | pt | #55752 | 8 |
| *Le avventure di Pinocchio* (Collodi) | it | #52484 | 8 |
| *Noli me tángere* (Rizal) | es | #47584 | 8 |
| *Buddenbrooks* (Mann) | de | #34811 | 8 |
| *紅樓夢* (曹雪芹) | zh | #24264 | 8 |
| *Московия в представлении иностранцев* (Апостол) | ru | #30774 | 4 |

El japonés quedó fuera: en Gutenberg solo hay cuentos cortos y poemas, sin la estructura de capítulos que esta medición necesita. El ruso es el más débil: casi no hay novelas en texto UTF-8, y la que se midió es prosa histórica de 80 KB en ortografía anterior a 1918 (con «ѣ» y «ъ»).

## Resultados

Cada fila de la tabla es un libro, medido por el modo que usa el chat (`auto`). Entre paréntesis, el mismo libro en el otro modo.

| Libro | Pasajes | Modo del chat | cap 1° | cap 3° | clave |
|---|---|---|---|---|---|
| en-1342 | 2.310 | largo | 2/12 | 6/12 | 1/12 |
| fr-14155 | 2.997 | largo | 7/10 | 9/10 | 6/10 |
| pt-55752 | 1.573 | largo | 5/8 | 7/8 | 5/8 |
| it-52484 | 1.910 | largo | 6/8 | 8/8 | 1/8 |
| es-47584 | 4.278 | largo | 7/8 | 7/8 | 6/8 |
| de-34811 | 3.514 | largo | 7/8 | 7/8 | 7/8 |
| zh-24264 | 383 | **párrafos** (3/8, 4/8, 3/8) | 3/8 | 4/8 | 3/8 |
| ru-30774 | 172 | párrafos (3/4, 3/4, 1/4 en largo) | 2/4 | 3/4 | 2/4 |

Con las 66 preguntas válidas, **la búsqueda por párrafos acierta el capítulo a la primera en 36 (55 %), y la de libros largos en 44 (67 %)**; a la tercera, 50 (76 %) contra 55 (83 %); y el pasaje con la clave a la primera, 29 (44 %) contra 33 (50 %). Armar el índice tardaba de 0,2 a 1,1 s (3,8 s el chino; hoy, con Idioma que recuerda las palabras ya vistas, de 0,1 a 0,4 s y 2,6 s el chino), y cada pregunta, de 4 a 15 ms (53 ms el chino en modo largo).

Son muestras chicas (4 a 12 preguntas por libro, escritas por quien programó la búsqueda): sirven para ver hacia dónde van las cosas y para notar si un cambio empeora algo, no como medida general.

## Qué se encontró

1. **La búsqueda para libros largos ayuda, pero no donde más hace falta.** Mejora 12 puntos el capítulo a la primera. Pero el umbral de «libro largo» cuenta pasajes (1.000), y *紅樓夢* tiene 2,5 MB en solo 383 párrafos (de unos 6 KB cada uno): el chat lo trata como libro corto y acierta 3 de 8. Forzando el modo largo acierta 7 de 8 (con 53 ms por pregunta). **Arreglado:** `AjustesDeBusqueda::esLargo` mira también el tamaño (200.000 caracteres); con eso *紅樓夢* acierta 7 de 8.
2. **Los números de capítulo que se repiten por partes se mezclan.** En *Madame Bovary* y *Buddenbrooks* cada parte empieza otra vez en «Capítulo I»: el libro tiene 35 y 97 capítulos y el chat ve 15 y 15, porque identifica los capítulos por su etiqueta. Lo mismo pasa con el *Quijote*. La cita sale con un capítulo equivocado y el voto por capítulo suma pasajes de partes distintas. **Arreglado:** una etiqueta repetida se numera («Chapter I · 2»); ahora se ven 35 y 97 capítulos.
3. **El chino pone mal los títulos.** En *紅樓夢* los capítulos tienen el título pegado al texto sin línea en blanco, y `Gutenberg::convertir` pega hasta 4 líneas al título: en el archivo, el «título» del capítulo 4 es el primer párrafo entero. Se leen 43 capítulos y el libro tiene unos 120. **Mejorado, no resuelto:** un encabezado chino que ya trae su título no se come las líneas de abajo, el separador de guiones se ignora y «第三回» pegado a la línea de arriba abre capítulo; se leen 51. Esa edición tiene además encabezados partidos a mitad de oración («…第四回» al final de una línea), que se toman por capítulo: hace falta preparar ese libro a mano.
4. **La ortografía anterior a 1918 en ruso no se encuentra con una pregunta moderna.** «Герберштейн» no está en el libro; sí «Герберштейнъ». **Arreglado:** `datos/estaticos/plegado.tsv` pliega ѣ, ѳ, ѵ e і, y la terminación «ъ» se quita como un sufijo; con eso el capítulo a la primera pasa de 2/4 a 3/4 y entre los tres primeros de 3/4 a 4/4.
5. **El inglés va mal con nombres propios que están en todas partes.** En *Pride and Prejudice* (`cap 1°` 2/12) casi todas las preguntas mencionan a Elizabeth, Darcy o Mr. Bennet, que aparecen en los 61 capítulos: no distinguen nada y gana lo demás. Se probó pesar cada término de la pregunta por cuántos capítulos lo tienen (1 + ln((capítulos + 1) / (capítulos con el término + 1)), también con exponentes 0,5, 2 y 3) al elegir el capítulo: en los ocho libros el capítulo a la primera quedó entre −3 y +1 preguntas de las 66, y el capítulo entre los tres primeros bajó en varios (hasta 8 de 10 a 7 de 10 en francés y de 8/8 a 6/8 en italiano). No se incorporó: con tan pocas preguntas no se distingue de ruido y empeora más libros de los que mejora.
6. **Arreglado en este cambio:** el alemán de Gutenberg escribe «Erstes Kapitel» (la palabra va antes de «Kapitel»): no se detectaba ningún capítulo (0 de 97). Ahora `datos/estaticos/idiomas/de.tsv` trae un `capitulo-regex` para eso.

## Preguntas generadas del propio libro

Con 4 a 12 preguntas por libro, un cambio de algoritmo no se distingue del ruido (pasó al probar el peso por capítulos). `bin/generar-preguntas.php` arma cientos de preguntas por libro:

```
php bin/generar-preguntas.php libro.txt --n=300 --semilla=1 --fuera=100 --de=otro-libro.txt --salida=preguntas.tsv
php bin/medir.php libro.txt preguntas.tsv
```

- **Con respuesta:** se toma una oración al azar, su palabra más rara (en uno o dos capítulos) es la clave y la pregunta son entre dos y cuatro de las demás palabras de esa oración. La respuesta correcta son los capítulos con la clave, como en las preguntas escritas a mano.
- **Sin respuesta (`--fuera`):** tres palabras de otro libro que no están en este. `bin/medir.php` las cuenta aparte: el chat acierta si no cita nada.
- **Determinista:** la misma semilla da las mismas preguntas (generador propio, igual en toda versión de PHP).
- **Límite:** las palabras de la pregunta salen del propio pasaje, y una persona usa menos vocabulario del libro, así que el acierto absoluto es optimista. Sirve para comparar variantes del algoritmo entre sí, no para prometer un porcentaje. Tampoco hay palabras de pregunta («quién», «cuándo»…), solo palabras clave.

### Base de partida (modo del chat, 300 preguntas con respuesta y 100 sin ella por libro)

| Libro | Modo | válidas | cap 1° | cap 3° | clave |
|---|---|---|---|---|---|
| en-1342 | largo | 300 | 201 (67 %) | 262 (87 %) | 201 (67 %) |
| fr-14155 | largo | 300 | 205 (68 %) | 284 (95 %) | 198 (66 %) |
| pt-55752 | largo | 300 | 186 (62 %) | 267 (89 %) | 181 (60 %) |
| it-52484 | largo | 300 | 200 (67 %) | 286 (95 %) | 187 (62 %) |
| es-47584 | largo | 300 | 223 (74 %) | 281 (94 %) | 214 (71 %) |
| de-34811 | largo | 300 | 202 (67 %) | 275 (92 %) | 194 (65 %) |
| zh-24264 | largo | 300 | 102 (34 %) | 215 (72 %) | 88 (29 %) |
| ru-30774 | párrafos | 140 | 133 (95 %) | 140 (100 %) | 123 (88 %) |
| **Total** | | **2.240** | **1.452 (65 %)** | **2.010 (90 %)** | **1.386 (62 %)** |

Callan (no citan nada) en 717 de las 800 preguntas sin respuesta (90 %).

Para comparar, con `--modo=parrafos` en inglés, francés y español (900 preguntas): capítulo 1° 543 (60 %) contra 629 (70 %) del modo largo en esos tres libros, y en los dos modos callan 249 de 300 preguntas sin respuesta (83 %): el modo largo ayuda a acertar, pero no a callar. Aquí está el hueco de «cuándo callar».

Lo que dice: con estas preguntas, cuando el capítulo acierta, casi siempre el primer pasaje trae la clave. Eso contrasta con las preguntas escritas a mano (50 % de pasajes contra 83 % de capítulos), y lo más probable es que sea por el vocabulario: estas preguntas salen del propio pasaje y las escritas a mano, no. Por eso conviene mirar los dos conjuntos al probar un cambio del ranking dentro del capítulo. El chino es el más flojo (34 %): sus pares de caracteres discriminan menos, y la edición de Gutenberg parte encabezados. El libro ruso es de un solo cuento, por eso acierta casi todo. Estas cifras son la referencia para medir los cambios que siguen.

## Reordenar por cobertura

El coseno premia las palabras en común, pero no que estén todas: un pasaje que repite una palabra de la pregunta puede ganarle a otro que trae las tres. En la búsqueda de libro largo (solo PHP; la de párrafos y el puerto a Java no cambian), `Indice::reordenarPorCobertura` multiplica el puntaje de cada candidato por 1 + peso × (la parte del idf de los términos de la pregunta que el pasaje contiene). Se aplica a los 30 mejores del índice con título, antes de votar el capítulo, y a los 90 mejores del índice de texto, antes de elegir el pasaje. El umbral para callar sigue mirando el coseno puro, así que callar no cambia.

Seis libros (inglés, francés, portugués, italiano, español y alemán), 300 preguntas generadas por libro (1.800), con dos palabras corrientes de ruido por pregunta:

| Peso | cap 1° | cap 3° | clave |
|---|---|---|---|
| 0 (antes) | 59 % | 85 % | 56 % |
| 1 | 69 % | 89 % | 67 % |
| 2 | 72 % | 90 % | 71 % |
| **4 (elegido)** | **75 %** | **91 %** | **74 %** |
| 8 | 77 % | 91 % | 76 % |
| 16 | 78 % | 91 % | 77 % |

- **Sin ruido** (las palabras de la pregunta salen todas del pasaje, lo que favorece la cobertura): de 68 % a 85 % en el capítulo a la primera.
- **Cuántos candidatos:** con 15, 30 o 60 el resultado es el mismo (75 %).
- **Chino** (*紅樓夢*, 300 preguntas con ruido, 51 capítulos): de 38 % a 56 % en el capítulo a la primera, de 72 % a 83 % entre los tres primeros.
- **Preguntas escritas a mano** (54, seis libros): el capítulo a la primera queda igual (32 de 54 contra 33) y el pasaje correcto sube de 26 a 28. Con tan pocas no se distingue de ruido, pero tampoco hay señal de que ayude.
- **Por qué 4** (después se subió a 12: ver «Una idea, un voto»): pesos mayores siguen subiendo con las preguntas generadas, pero cada paso rinde menos y no hay forma de comprobar que sigan ayudando con preguntas de verdad.

## Umbral relativo para callar (no ayudó)

Se midió, en 6 libros, el puntaje coseno del mejor pasaje (`s1`) de 1.800 preguntas con respuesta (con 2 palabras de ruido) y de 600 sin respuesta (3 palabras de otro libro cada una). El umbral fijo de hoy (0,10) calla 529 de las 600 (88 %) y ninguna de las 1.800 con respuesta. Probado sobre esos mismos puntajes, sin tocar el código:

| Regla para callar | Sin respuesta que callan | Con respuesta que callarían | De ellas, aciertos perdidos |
|---|---|---|---|
| s1 < 0,10 (hoy) | 88 % | 0 | 0 |
| s1 < 0,20 | 89 % | 89 (4,9 %) | 53 |
| s1 < 0,10 o s1/s2 < 1,1 (el mejor apenas gana al segundo) | 92 % | 501 (28 %) | 320 |
| s1 < 0,10 o s1/s2 < 1,3 | 94 % | 1.024 (57 %) | 671 |
| s1 < 0,10 o s1/s5 < 1,5 (el mejor apenas gana al quinto) | 91 % | 560 (31 %) | 309 |

Las 71 preguntas sin respuesta que no callan tienen un `s1` típico de 0,31, igual que el de las preguntas con respuesta bien contestadas (0,29): comparten palabras sueltas con el libro y se ven igual que una pregunta real. Cualquier regla que separe más (por el reparto de puntajes o por un umbral más alto) calla más preguntas con respuesta de las que gana en las que no la tienen, así que **no se cambió el código**. Un número de términos mínimo «separa» el 100 %, pero solo porque el generador hace las preguntas sin respuesta de exactamente 3 palabras: es un artefacto de la medición, no una regla útil.

## Palabras desconocidas para callar (sí ayudó)

Otra señal para callar: no el puntaje de los pasajes, sino cuántas de las palabras de la pregunta conoce el libro (`Indice::fraccionConocida`: las que aparecen en algún pasaje, contando una palabra como conocida si el libro tiene ella o algún sinónimo suyo). Si conoce menos del 40 % (`Conversador::MIN_CONOCIDOS`), `pasajesPara` calla aunque algún pasaje pase el umbral. Se mide sobre las palabras propias de la pregunta y solo cuando parece estar en el idioma del libro (`DetectorDeIdioma::candidatas` vacía): los sinónimos suman palabras que el libro no tiene sin que eso diga nada, y las traducciones del diccionario de una pregunta en otro idioma tampoco.

Ocho libros (inglés, francés, portugués, italiano, español, alemán, chino y ruso), 2.240 preguntas con respuesta (con 2 palabras de ruido) y 700 sin ella (3 palabras de otro libro cada una), más las 65 preguntas escritas a mano de `pruebas/datos/real/`:

| Regla | Sin respuesta que callan | Con respuesta que callarían |
|---|---|---|
| s1 < 0,10 (antes) | 654 de 700 (93 %) | 11 de 2.240, ninguna acertada |
| **s1 < 0,10 o conocidas < 40 % (ahora)** | **698 de 700 (99,7 %)** | **0 de 2.240 ni de las 65 a mano** |
| s1 < 0,10 o cobertura del mejor < 0,5 | 654 | 821 (406 acertadas perdidas) |

- **Qué no sirvió:** la cobertura del mejor pasaje. Las preguntas sin respuesta que no callan comparten una palabra rara con el libro, y esa palabra ya está en el pasaje: su cobertura es 1,0 (la mediana de las que sí tienen respuesta es 0,61).
- **Qué sí:** las que no callaban tenían solo un tercio de sus palabras en el libro (las preguntas con respuesta, todas o casi: el mínimo en las 65 a mano es 50 %). Con 40 % no se pierde ni una pregunta de las medidas.
- **Una advertencia:** las 700 sin respuesta son de 3 palabras ajenas, así que 698 de 700 sobrestima. Con 18 preguntas naturales fuera de tema en inglés sobre *Pride and Prejudice* («What is the capital of France?», «Who painted the Mona Lisa?»…), la regla calla 5 (antes, 0 de 18: el umbral de 0,10 no calla nada que comparta una palabra suelta). Las demás tienen la mitad o más de sus palabras en una novela larga («capital», «many», «system»…). No es todo lo que se podría callar; es lo que se puede callar sin perder respuestas.
- **Una primera versión falló:** medir la fracción sobre todos los términos de búsqueda (sinónimos y traducciones incluidos) hacía callar la pregunta «mensaje» sobre el libro que dice «carta» y las preguntas en otro idioma: 82 fallos de las pruebas. Por eso se miden las palabras propias y por grupos.
- **En Java:** `Conversador.pasajesPara` hace lo mismo; `pruebas/datos/vectores-libros.tsv` trae las filas `silencio` (64 preguntas que citan y 14 que callan, 6 de ellas solo por esta regla).

## Palabras dichas de paso (sí ayudó)

«¿Cuál es la capital de Francia?» a *Pride and Prejudice*: el libro conoce una de las dos palabras (50 %), así que la regla del 40 % no la calla. Subir ese 40 % callaría también «¿Es Darcy millonario?», que conoce una de dos y sí es sobre el libro. La diferencia está en **cuánto habla el libro de lo que conoce**: «Darcy» está en 431 de sus 2.754 pasajes y «capital» en 5.

La regla (`Indice::presenciaMaxima`, `Conversador::MIN_PRESENCIA`): si el libro conoce la mitad de las palabras o menos, y la más presente de ellas (con sus sinónimos) está en menos del 2 ‰ de los pasajes, calla.

Se midió con preguntas naturales, no generadas: 248 fuera de tema (`pruebas/datos/real/fuera/`, ocho libros) y 422 sobre los libros (las 165 de `pruebas/datos/real/` y otras 257 cortas, sin nombres propios o de detalles raros, que son las que más fácil se callan por error).

| | Antes | Ahora |
|---|---|---|
| Fuera de tema, con las que se eligió la regla: callan | 50 de 176 (28 %) | 65 de 176 (37 %) |
| Fuera de tema, escritas después: callan | 26 de 72 (36 %) | 36 de 72 (50 %) |
| Sobre el libro: callan por error | 4 de 422 | 5 de 422 |
| Generadas con respuesta (2.193): claves acertadas | 1.973 | 1.973 |

La única que se pierde es «¿Dónde entierran el tesoro?» a *Noli me tángere*: lo que se citaba («orgulloso con su tesoro», de una planta) no la respondía.

- **Por qué 2 ‰ y no más:** con 4 ‰ callan 12 fuera de tema más, pero también «Wie verläuft die Revolution?» a *Buddenbrooks* (la palabra está en 13 de 5.149 pasajes), cuya cita sí respondía, y «Quem reza na capela?» a *Dom Casmurro*. El 2 ‰ se fijó después de ver los dos grupos de preguntas, así que el segundo no es una validación del todo ajena.
- **Qué se probó y se descartó:** callar con la mitad o menos de las palabras conocidas sin mirar más (52 fuera de tema más, pero 39 preguntas buenas calladas de más); salvar solo las que traen un nombre propio del libro (47 más, 17 buenas de más); pesar cada palabra por su idf con un corte de 0,65 (calla 10 de las 153 hechas a mano en seis libros, 4 de ellas bien contestadas).
- **Lo que sigue sin callar:** las que tienen todas sus palabras en la novela («What is the speed of light?», «¿Por qué el cielo es azul?»). Contando palabras no se distinguen de una pregunta sobre el libro.
- **Límites:** en un libro de 500 pasajes o menos la regla no actúa (una sola aparición ya supera el 2 ‰). Las preguntas las escribió quien hizo la regla.
- **En Java:** igual. Las 505 preguntas nuevas dan la misma decisión en PHP y en Java con los ocho libros.
- **Cómo repetirlo:** `php bin/medir.php libro.txt pruebas/datos/real/fuera/<libro>.tsv`.

## Premiar la proximidad entre las palabras

Dos pasajes pueden traer las mismas palabras de la pregunta, uno con ellas pegadas y otro con una al principio y otra al final. `Indice::reordenarPorProximidad` multiplica el puntaje por 1 + peso × k / tramo, con k las palabras distintas de la pregunta que el pasaje tiene (al menos 2) y tramo la menor cantidad de términos seguidos que las contiene a todas: vale 1 si están pegadas. Va después de la cobertura, sobre los mismos candidatos, y solo en la búsqueda de libro largo (PHP). El umbral para callar no cambia, porque mira el coseno antes de reordenar.

Sobre 6 libros y 1.800 preguntas con respuesta (peso 0 = sin proximidad):

| Preguntas | Peso | cap 1° | cap 3° | clave |
|---|---|---|---|---|
| con 2 palabras de ruido | 0 | 75 % | 91 % | 74 % |
| con 2 palabras de ruido | 1 | 79 % | 94 % | 78 % |
| con 2 palabras de ruido | 3 | 80 % | 95 % | 78 % |
| con 2 palabras de ruido | 6 | 79 % | 95 % | 77 % |
| con 2 palabras de ruido | 12 | 77 % | 94 % | 75 % |
| sin ruido | 0 | 85 % | 97 % | 84 % |
| sin ruido | 3 | 88 % | 98 % | 86 % |

Se eligió el peso 3. **En chino empeora** (300 preguntas con ruido: capítulo 1° 56 % → 48 %), porque los bigramas se solapan y el tramo no mide cercanía; por eso `AjustesDeBusqueda::largo` la apaga en chino y japonés (`proximidad: !$cjk`) y el chino queda como antes. En japonés no se midió: se apagó por la misma razón. Las preguntas se generan de una sola oración del libro, así que las palabras de la pregunta suelen estar juntas en su pasaje: con preguntas escritas por una persona la ganancia puede ser menor.

## BM25 para elegir los candidatos (sí ayudó)

El coseno TF-IDF no satura la frecuencia (un pasaje que repite una palabra diez veces gana demasiado) y normaliza por la norma del vector, no por el largo. `Indice::buscarBm25` puntúa por BM25 (k1 = 1,2; b = 0,75; idf `ln(1 + (N − df + 0,5) / (df + 0,5))`) con un índice invertido. En un libro largo (`AjustesDeBusqueda::largo`, `bm25: true`) reemplaza al coseno al elegir los 30 candidatos de cada paso, y la cobertura y la proximidad se aplican encima, igual que antes. **El umbral para callar sigue mirando el coseno**: el puntaje de BM25 no está acotado y no tiene un 0,10 con sentido.

Ocho libros (inglés, francés, portugués, italiano, español, alemán, chino y ruso), 2.240 preguntas con 2 palabras de ruido, sobre la base de la proximidad:

| Candidatos por | cap 1° | cap 3° | clave |
|---|---|---|---|
| coseno (antes) | 76 % | 94 % | 74 % |
| **BM25 (ahora)** | **79 %** | **95 %** | **78 %** |
| coseno, sin cobertura | 66 % | 90 % | 63 % |
| BM25, sin cobertura | 69 % | 94 % | 67 % |

- **Con el voto por el mejor pasaje** (#1170, fusionado después de esta medición) la ganancia es mayor: sobre esa base, de 1.826 (82 %) a 1.922 (86 %) en el capítulo a la primera, y sube en los siete libros por capítulos (inglés 225 → 242, portugués 250 → 267, alemán 249 → 261, chino 211 → 247, francés 274 → 278, español 265 → 269, italiano 249 → 255).
- **Por libro, antes de ese voto** (cap 1°, de 300 preguntas): inglés 210 → 224, francés 262 → 265, portugués 235 → 243, español 254 → 256, alemán 235 → 242, chino 169 → 208 y italiano 239 → 235 (el único que baja). El ruso, de 3 capítulos, va por párrafos y no cambia.
- **Preguntas escritas a mano** (65): el capítulo a la primera pasa de 45 a 47.
- **Parámetros:** k1 entre 0,8 y 2 y b entre 0,5 y 1 dan lo mismo (79 a 80 %); se dejaron los estándar.
- **Velocidad:** el índice invertido hace cada pregunta algo más rápida que el coseno (inglés: de 13 a 8 ms).
- **También por párrafos:** en el modo de párrafos (libros cortos) BM25 ordena y cada pasaje tiene que pasar el umbral con su coseno (`BuscadorDePasajes::porBm25`). Forzando ese modo en los 8 libros, el capítulo a la primera pasa de 50 % a 76 % (1.119 → 1.706 de 2.240; el ruso, que va por párrafos de verdad, de 103 a 134 de 140) y, con las 65 preguntas a mano, de 58 % a 68 % (38 → 44). El coseno de un párrafo corto le ganaba a uno largo que sí respondía; BM25 pesa la longitud. Lo que calla no cambia (699 de 700). El modo de libro largo sigue por delante (86 %).
- **En Java** hace lo mismo (`Indice.buscarBm25`); `pruebas/datos/vectores-largo.tsv` se regeneró y las dos versiones dan las mismas citas y puntajes.

## Realimentación de pseudo-relevancia (no ayudó)

La idea: tomar los primeros pasajes de la búsqueda, sacar de ellos las palabras de más peso que la pregunta no traía y volver a buscar con la pregunta ampliada. Se probó en el primer paso del libro largo (el que elige el capítulo), sobre los mismos 6 libros y 1.800 preguntas con respuesta:

| Pasajes usados | Palabras añadidas | Peso | cap 1° | cap 3° | clave |
|---|---|---|---|---|---|
| 0 (sin realimentación, hoy) | - | - | 80 % | 95 % | 78 % |
| 1 | 3 | 0,2 | 80 % | 95 % | 79 % |
| 3 | 5 | 0,5 | 78 % | 94 % | 77 % |
| 3 | 10 | 0,3 | 79 % | 95 % | 77 % |
| 5 | 5 | 0,5 | 79 % | 94 % | 77 % |
| 3 | 5 | 1,0 | 77 % | 94 % | 76 % |
| 3 (sin ruido) | 5 | 0,5 | 87 % contra 88 % sin realimentación | 98 % | 86 % |

Con ruido, la única configuración que no baja es la más tímida (un pasaje, tres palabras, peso 0,2), y su ganancia (+8 de 1.800 preguntas en capítulo 1°) está dentro del ruido de la medición. Más realimentación empeora, y empeora más cuanto más pesa. Una razón probable: el primer resultado equivocado arrastra palabras del capítulo equivocado, y entonces la segunda búsqueda lo refuerza. **No se cambió el código.** Una advertencia: las preguntas generadas salen de una sola oración, así que la realimentación no tiene vocabulario nuevo que encontrar; con preguntas escritas por una persona, que suelen traer menos palabras del pasaje, podría comportarse distinto, y eso no se midió.

## Voto del capítulo: el mejor pasaje, no la suma

En el primer paso del libro largo, cada capítulo recibía la **suma** del puntaje de sus pasajes entre los 5 primeros. Eso favorece al capítulo que reúne varios pasajes mediocres sobre el que tiene uno solo muy bueno. Se probó, sobre los mismos 6 libros y 1.800 preguntas con respuesta (con 2 palabras de ruido):

| Voto | cap 1° | cap 3° | clave |
|---|---|---|---|
| suma de los 5 primeros (antes) | 80 % | 95 % | 78 % |
| suma de los 3 primeros | 82 % | 94 % | 80 % |
| suma de los 10 primeros | 78 % | 94 % | 77 % |
| suma de los 10 primeros que llegan a la mitad del mejor | 81 % | 94 % | 79 % |
| suma de los que llegan al 70 % del mejor (de 5) | 84 % | 92 % | 82 % |
| puntaje dividido por el rango, de 10 | 84 % | 95 % | 83 % |
| **máximo por capítulo, de 5 (ahora)** | **84 %** | **95 %** | **83 %** |

Con el máximo da igual cuántos pasajes voten (3, 5, 10 o 30): el capítulo de la primera cita es siempre el del mejor pasaje, y solo cambia el orden de los siguientes (capítulo 3° baja a 94 % con 3). Sin ruido, de 88 a 90 % en capítulo 1°; en chino (300 preguntas con ruido), de 56 a 70 %. El umbral para callar no cambia (mira el coseno antes de votar), y el port a Java hace lo mismo (`vectores-largo.tsv` regenerado: los puntajes de las citas cambian porque ahora son los del mejor pasaje, no la suma).

## Una idea, un voto (sinónimos y peso de la cobertura)

Cada sinónimo de una palabra puntuaba por su cuenta: un pasaje con «boda» y «enlace» le ganaba a otro con «boda» y «carta» aunque la pregunta fuera por la carta de la boda. Ahora una palabra con sus sinónimos (y sus traducciones, si la pregunta está en otro idioma) es **una idea**: en BM25, en la cobertura y en la proximidad cuenta como una sola palabra. Con eso se volvió a medir el peso de la cobertura (900 preguntas generadas con 2 palabras de ruido, 6 libros):

| Peso | 4 (antes) | 6 | 8 | **12 (ahora)** | 16 | 30 | 100 |
|---|---|---|---|---|---|---|---|
| cap 1° | 793 | 800 | 803 | **807** | 807 | 809 | 810 |
| cap 3° | 872 | 872 | 871 | **871** | 871 | 873 | 873 |

Los dos cambios juntos, con preguntas que no se usaron para elegir el peso (400 por libro, otra semilla):

| Libro | cap 1° antes | cap 1° ahora | cap 3° antes | cap 3° ahora |
|---|---|---|---|---|
| alemán | 368 | 373 | 390 | 389 |
| inglés | 330 | 336 | 378 | 381 |
| español | 356 | 365 | 391 | 394 |
| francés | 358 | 364 | 392 | 393 |
| italiano | 344 | 349 | 387 | 387 |
| portugués | 341 | 346 | 376 | 376 |
| **total (2.400)** | **2.097** | **2.133** | **2.314** | **2.320** |

- **Chino:** con 12 baja de 720 a 712 de 1.208 (cuatro semillas), así que en chino y japonés se queda en 4 (`PESO_COBERTURA_CJK`).
- **Preguntas escritas a mano: no se nota.** Con las de `pruebas/datos/real/` (61, siete libros), capítulo 1° 39 → 38 y 3° 48 → 50. Con las de `pruebas/datos/real/mas/`, escritas para esto (63 válidas si se admiten hasta 5 capítulos con la clave, seis libros), 30 → 30 y 39 → 41.

Lo que se probó y **no** se dejó:

- **Listas de sinónimos** nuevas de francés, alemán, italiano y portugués, y más grupos en inglés y español (morir, casarse, robar, cárcel, veneno…): con las 27 preguntas escritas a mano que se apartaron para probar, capítulo 1° igual (13) y 3° de 18 a 16.
- **Sumar el puntaje de las ventanas vecinas:** con las 36 de ajuste sube de 17 a 19, pero con las 900 generadas baja de 793 a 776.
- **Que el vecino aporte solo las palabras que faltan:** nada con las escritas a mano y entre 0 y 7 menos con las generadas.
- **Ventanas de 5 o 7 oraciones** en vez de 3: de 17 a 15 con las escritas a mano.

Lo que falla en las preguntas de verdad es el vocabulario: se pregunta con una palabra y el libro lo cuenta con otras («¿Cómo se declaró Darcy?» y «how ardently I admire and love you»). Eso no lo arregla el orden de los resultados.

## Paridad entre PHP y Java con libros reales

Los vectores de `pruebas/datos/` comparan PHP y Java sobre los cuentos de muestra. Para ver si la paridad aguanta con libros de verdad, corrí las mismas preguntas por las dos implementaciones (`Conversador::pasajesPara` en PHP y `Conversador.pasajesPara` en Java, 3 citas cada una) sobre 7 libros de la medición: 300 preguntas con respuesta de cada uno y otras 300 con 2 palabras de ruido (el chino, solo las 300 con ruido). Se comparó, por cita, el capítulo, el puntaje con 4 decimales y el largo del texto.

| Libro | Preguntas | Citas distintas |
|---|---|---|
| inglés (*Pride and Prejudice*) | 600 | 0 |
| francés | 600 | 0 |
| portugués | 600 | 0 |
| italiano | 600 | 0 |
| español | 600 | 0 |
| alemán | 600 | 0 |
| chino (*紅樓夢*) | 300 | 0 |

Ninguna diferencia en 3.900 preguntas, cada libro en el modo que el chat elige para él. El único tropiezo fue del script de prueba: la salida de Java necesita `-Dstdout.encoding=UTF-8` para no romper los caracteres que no son ASCII.

## Qué sigue

Con las preguntas generadas ya se pueden probar cambios de ranking. La cobertura, la proximidad, BM25 y el voto por el mejor pasaje ya están (la realimentación de pseudo-relevancia ya se probó y no ayuda; el umbral relativo para callar tampoco; callar cuando el libro conoce menos del 40 % de las palabras de la pregunta, o la mitad y solo de paso, sí: ver arriba). En orden de lo que más se espera ganar: (1) BM25 (el peso por capítulo ya se probó y no ayudó); (2) el chino de *紅樓夢*, cuya edición parte encabezados a mitad de oración. Más libros y más preguntas, de otras personas, mejorarían la medición.

## Corrección: el ruido en chino

Hasta diciembre de 2026, `--ruido` no hacía nada en chino ni en japonés: el generador pedía palabras de cuatro letras o más, y allí los términos son pares de caracteres. Las cifras de *紅樓夢* «con ruido» de las secciones anteriores son, por tanto, **sin** ruido, y los totales que lo incluyen quedan algo optimistas. No se rehicieron. Con el generador corregido (300 preguntas, semilla 1):

| Configuración | ruido | cap 1° | cap 3° | clave |
|---|---|---|---|---|
| La de hoy (BM25, sin proximidad) | 0 | 247 (82 %) | 268 (89 %) | 246 (82 %) |
| La de hoy (BM25, sin proximidad) | 2 | 190 (63 %) | 222 (74 %) | 182 (61 %) |
| Con proximidad | 2 | 177 (59 %) | 221 (74 %) | 172 (57 %) |
| Con coseno en vez de BM25 | 2 | 170 (57 %) | 214 (71 %) | 163 (54 %) |

Las dos decisiones que se tomaron con aquellas cifras se sostienen: en chino conviene BM25 y conviene apagar la proximidad.
