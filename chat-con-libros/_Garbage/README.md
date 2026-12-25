# _Garbage

Código de `chat-con-libros/` que nadie usaba, que #1521 borró el 23 dic 2026. Se recuperó del historial y se guardó aquí el 25 dic a pedido de la persona. Las tres últimas filas se movieron ese mismo día, también a su pedido.

**No es parte del proyecto.** Nada lo carga ni lo analiza, así que puede quedar atrás respecto al resto. Cada archivo
tiene la ruta del que lo contenía: para reactivar algo, se devuelve ahí.

| Qué | Archivo | LOC | Por qué estaba sin uso |
|---|---|---|---|
| `mensaje.web.error-carga`, en los diez perfiles | `datos/estaticos/idiomas/error-carga.tsv` | 10 | La página no podía mostrarlo: si la lista de libros no carga, tampoco llegan los textos traducidos. |
| `Dialogo::libro()` | `src/Chat/Dialogo.php` | 4 | Nadie lo llamaba. |
| `Libro::TITULO_POR_DEFECTO` | `src/Libros/Libro.php` | 2 | El valor sale de `mensaje.sin-titulo` del perfil del idioma. |
| `GeneradorDeVectores::lineas()` | `src/Vectores/GeneradorDeVectores.php` | 8 | Es `Lineas::delArchivo()` con otro nombre. |
| `lineas_de()` | `pruebas/ejecutar.php` | 8 | Igual. |
| `TITULO_POR_DEFECTO` y `AUTOR_POR_DEFECTO`, en Java | `java/src/chatlibros/Libro.java` | 6 | Los valores salen del perfil del idioma. |
| `noEncuentro()` sin pregunta, en Java | `java/src/chatlibros/Conversador.java` | 3 | Se llama siempre con la pregunta. |
| `palabras()` y `terminos()` con idioma, en Java | `java/src/chatlibros/Normalizador.java` | 6 | Se llaman en `Idioma` directamente. |
| `XhtmlAPasajes::htmlADom()` y `limpiar()` | `src/Libros/XhtmlAPasajes.php` | 12 | Solo reenviaban a `TextoDeXhtml`; nadie las llamaba. |
| `Dialogo::iaActiva()` | `src/Chat/Dialogo.php` | 5 | Solo la usaba una prueba. |
| `Libro::AUTOR_POR_DEFECTO` | `src/Libros/Libro.php` | 2 | El valor sale de `mensaje.sin-autor` del perfil del idioma; solo lo usaban las pruebas. |

`quijote/` es otra cosa: el libro con que se probó la búsqueda en textos largos. Tiene su propio [README](quijote/README.md).
