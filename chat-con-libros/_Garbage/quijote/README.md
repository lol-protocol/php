# _Garbage/quijote

El *Quijote* era el libro con que se desarrolló la búsqueda para libros largos. Como `chat-con-libros/` sirve para cualquier libro en cualquier idioma, el texto y lo que es solo suyo salieron del árbol principal y se conservan aquí como referencia (ver «Carpetas `_Garbage/`» en el `README.md` raíz: no se borra). El código genérico (`src/Ventanas.php`, `src/Parafrasea.php`, `src/Modernizador.php`, `src/Gutenberg.php`) no sabe nada de este libro.

| Archivo | Qué es |
|---|---|
| `preparar-quijote.php` | Arma `datos/dinamicos/mis-libros/quijote.txt` desde el eBook #2000 de Project Gutenberg: 126 capítulos, nombrados «Parte I, cap. VIII» porque las dos partes numeran los suyos desde el I (el script genérico `bin/preparar-gutenberg.php` también saca los 126, pero con los números repetidos). `--comprobar` verifica que el archivo coincide. |
| `quijote.sinonimos.tsv` | Alias de personajes y cosas («Rocinante, rocín, caballo»; «yelmo, bacía, celada»). |
| `quijote.modernizar.json` | Tablas del estilo moderno para el español de Cervantes (`Modernizador`). |
| `preguntas.tsv` | 53 preguntas con el capítulo que las responde y una palabra clave del pasaje; las 16 últimas son de cosas que no salen en los títulos. |

## Cómo usarlo

El libro no está en el repositorio: se baja de https://www.gutenberg.org/ebooks/2000 («Plain Text UTF-8»).

```bash
php _Garbage/quijote/preparar-quijote.php pg2000.txt        # escribe datos/dinamicos/mis-libros/quijote.txt
cp _Garbage/quijote/quijote.sinonimos.tsv _Garbage/quijote/quijote.modernizar.json datos/dinamicos/mis-libros/
php bin/chat.php datos/dinamicos/mis-libros/quijote.txt
php bin/chat.php --estilo=original datos/dinamicos/mis-libros/quijote.txt
```

Los dos archivos junto al libro se leen solos porque se llaman como él.

Para medirlo:

```bash
CHAT_LIBRO_LARGO=datos/dinamicos/mis-libros/quijote.txt CHAT_LIBRO_LARGO_PREGUNTAS=_Garbage/quijote/preguntas.tsv php pruebas/ejecutar.php
```

## Referencia

Con el libro preparado, el primer resultado cae en el capítulo correcto en 43 de 53 preguntas y trae la palabra clave en 38, contra 28 y 31 de la búsqueda por párrafos. Lo que falla es de búsqueda: una palabra parecida en otro capítulo («¿Quién venció a don Quijote en Barcelona?» cae en la fanfarronada del Caballero del Bosque) o el capítulo bueno con otro pasaje. Armar el índice tarda menos de un segundo y cada pregunta, unos 20 ms.

El texto original y el moderno, por ejemplo:

```text
> ¿Qué pasó con los molinos de viento?
Según «Parte I, cap. VIII»: Sancho respondió: «Mire usted, que aquellos que allí se parecen no son gigantes, sino molinos de viento…»
```
