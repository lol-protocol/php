# Medición con libros reales

Hasta ahora la búsqueda solo se había medido con el cuento inventado de `ejemplos/` (en los 9 idiomas) y con el *Quijote*. Esta es la primera medición con libros reales de varios idiomas, hecha con `bin/medir.php` y las preguntas de `pruebas/real/`. Los libros no están en el repositorio (`mis-libros/` está en `.gitignore`): se bajan de Project Gutenberg y se preparan con `bin/preparar-gutenberg.php`.

## Cómo se mide

```bash
php bin/preparar-gutenberg.php pg1342.txt mis-libros/medicion/en-1342.txt        # y los demás
php bin/medir.php mis-libros/medicion/en-1342.txt pruebas/real/en-1342.tsv [más pares…] [--modo=auto|parrafos|largo] [--detalle]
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

Con las 66 preguntas válidas, **la búsqueda por párrafos acierta el capítulo a la primera en 36 (55 %), y la de libros largos en 44 (67 %)**; a la tercera, 50 (76 %) contra 55 (83 %); y el pasaje con la clave a la primera, 29 (44 %) contra 33 (50 %). Armar el índice tarda de 0,2 a 1,1 s (3,8 s el chino), y cada pregunta, de 4 a 15 ms (53 ms el chino en modo largo).

Son muestras chicas (4 a 12 preguntas por libro, escritas por quien programó la búsqueda): sirven para ver hacia dónde van las cosas y para notar si un cambio empeora algo, no como medida general.

## Qué se encontró

1. **La búsqueda para libros largos ayuda, pero no donde más hace falta.** Mejora 12 puntos el capítulo a la primera. Pero el umbral de «libro largo» cuenta pasajes (1.000), y *紅樓夢* tiene 2,5 MB en solo 383 párrafos (de unos 6 KB cada uno): el chat lo trata como libro corto y acierta 3 de 8. Forzando el modo largo acierta 7 de 8 (con 53 ms por pregunta). **Arreglado:** `Ajustes::esLargo` mira también el tamaño (200.000 caracteres); con eso *紅樓夢* acierta 7 de 8.
2. **Los números de capítulo que se repiten por partes se mezclan.** En *Madame Bovary* y *Buddenbrooks* cada parte empieza otra vez en «Capítulo I»: el libro tiene 35 y 97 capítulos y el chat ve 15 y 15, porque identifica los capítulos por su etiqueta. Lo mismo pasa con el *Quijote*. La cita sale con un capítulo equivocado y el voto por capítulo suma pasajes de partes distintas. **Arreglado:** una etiqueta repetida se numera («Chapter I · 2»); ahora se ven 35 y 97 capítulos.
<<<<<<< HEAD
3. **El chino pone mal los títulos.** En *紅樓夢* los capítulos tienen el título pegado al texto sin línea en blanco, y `Gutenberg::convertir` pega hasta 4 líneas al título: en el archivo, el «título» del capítulo 4 es el primer párrafo entero. Se leen 43 capítulos y el libro tiene unos 120. **Mejorado, no resuelto:** un encabezado chino que ya trae su título no se come las líneas de abajo, el separador de guiones se ignora y «第三回» pegado a la línea de arriba abre capítulo; se leen 51. Esa edición tiene además encabezados partidos a mitad de oración («…第四回» al final de una línea), que se toman por capítulo: hace falta preparar ese libro a mano.
4. **La ortografía anterior a 1918 en ruso no se encuentra con una pregunta moderna.** «Герберштейн» no está en el libro; sí «Герберштейнъ».
5. **El inglés va mal con nombres propios que están en todas partes.** En *Pride and Prejudice* (`cap 1°` 2/12) casi todas las preguntas mencionan a Elizabeth, Darcy o Mr. Bennet, que aparecen en los 61 capítulos: no distinguen nada y gana lo demás. Es un caso donde BM25 o un peso mayor a las palabras raras debería ayudar.
=======
3. **El chino pone mal los títulos.** En *紅樓夢* los capítulos tienen el título pegado al texto sin línea en blanco, y `Gutenberg::convertir` pega hasta 4 líneas al título: en el archivo, el «título» del capítulo 4 es el primer párrafo entero. Se leen 43 capítulos y el libro tiene unos 120.
4. **La ortografía anterior a 1918 en ruso no se encuentra con una pregunta moderna.** «Герберштейн» no está en el libro; sí «Герберштейнъ». **Arreglado:** `datos/plegado.tsv` pliega ѣ, ѳ, ѵ e і, y la terminación «ъ» se quita como un sufijo; con eso el capítulo a la primera pasa de 2/4 a 3/4 y entre los tres primeros de 3/4 a 4/4.
5. **El inglés va mal con nombres propios que están en todas partes.** En *Pride and Prejudice* (`cap 1°` 2/12) casi todas las preguntas mencionan a Elizabeth, Darcy o Mr. Bennet, que aparecen en los 61 capítulos: no distinguen nada y gana lo demás. Se probó pesar cada término de la pregunta por cuántos capítulos lo tienen (1 + ln((capítulos + 1) / (capítulos con el término + 1)), también con exponentes 0,5, 2 y 3) al elegir el capítulo: en los ocho libros el capítulo a la primera quedó entre −3 y +1 preguntas de las 66, y el capítulo entre los tres primeros bajó en varios (hasta 8 de 10 a 7 de 10 en francés y de 8/8 a 6/8 en italiano). No se incorporó: con tan pocas preguntas no se distingue de ruido y empeora más libros de los que mejora.
>>>>>>> origin/master
6. **Arreglado en este cambio:** el alemán de Gutenberg escribe «Erstes Kapitel» (la palabra va antes de «Kapitel»): no se detectaba ningún capítulo (0 de 97). Ahora `datos/idiomas/de.tsv` trae un `capitulo-regex` para eso.

## Qué sigue

En orden de lo que más se espera ganar: (1) BM25 (el peso por capítulo ya se probó y no ayudó); (2) el chino de *紅樓夢*, cuya edición parte encabezados a mitad de oración. Más libros y más preguntas, de otras personas, mejorarían la medición.
