# Contexto para otra IA · chat-con-libros

## Qué es
Chat personal con un libro o con la obra de un autor. Responde citando pasajes (capítulo incluido).
Dos modos: sin IA (BM25 ordena los pasajes, el coseno TF-IDF decide si se cita o se calla, más sinónimos) y con IA opcional (Claude redacta usando solo los pasajes).

## Stack y dependencias
- PHP >= 8.1 sin dependencias (autoloader propio `src/cargar.php`). Port a Java 16 de la búsqueda (solo biblioteca estándar).
- Probado a mano en Ubuntu 24.04 (PHP 8.3, Java 21) y 26.04 (PHP 8.5, Java 25); la CI corre PHP 8.1, 8.3, 8.4 y 8.5.
- Opcionales: `zip` y `dom` para EPUB y Word; el programa `pdftotext` (`poppler-utils`) para PDF.
- Modo con IA: `anthropic-ai/sdk` + `guzzlehttp/guzzle`, **no** son dependencias del proyecto (se instalan aparte).
- Clave: variable de entorno `ANTHROPIC_API_KEY`, que se exporta en la terminal (PHP no lee `.env`; ese archivo es solo para `despliegue/`, ver `.env.ejemplo`); nunca va en código ni en logs.

## Arquitectura (`src/`, namespace `ChatLibros\<Carpeta>\<Clase>`)
- `Texto/` idiomas (9 perfiles en `datos/estaticos/idiomas/`), detección, raíz, CJK, intenciones.
- `Texto/Codificacion` reconoce un `.txt` que no está en UTF-8 (ruso, chino, japonés, Windows-1252, UTF-16) o que tiene bytes dañados; igual en Java.
- `Libros/` lectura de `.txt`, `.epub` (sin licencia, índice impreso, notas ni furigana), `.docx`, `.pdf` (con el programa `pdftotext`), Gutenberg; `Busqueda/` índice y buscador; `Chat/` conversación, reglas y preguntas de seguimiento (`Seguimiento`, también en Java).
- `Estilo/` paráfrasis (solo PHP); `Ia/` generador Claude; `Web/` API local; `Consola/`; `Manifiesto/`; `Vectores/`.
- `Medicion/` lo que usan `bin/medir.php` (mide el acierto con libros reales; sus preguntas están en `pruebas/datos/real/`) y `bin/generar-preguntas.php` (preguntas armadas del propio libro, y sin respuesta con `--fuera`). Resultados y límites en `docs/medicion.md`.
- Java: `java/src/chatlibros/` (paquete plano) con las mismas clases del núcleo (Raiz, Cjk, Intenciones, DetectorDeIdioma, TextoPlano, BuscadorDePasajes, RespuestasDeReglas…).
- Datos: `datos/estaticos/` (versionados), `datos/dinamicos/` (libros del usuario, ignorados), `pruebas/datos/` (vectores y evaluaciones).

## Decisiones
- Saludo, gracias, despedida, ayuda, autor, título y resumen se contestan con reglas (`Texto/Intenciones`, también en Java); «¿quién escribió la carta?» se busca en el libro. Sus casos: `pruebas/datos/intenciones.tsv`.
- La web es **solo local**: comprueba `Host` y `Origin`, solo POST JSON, lista fija de libros, tamaños acotados.
- El modo con IA envía solo la pregunta, los últimos 3 turnos y hasta 4 pasajes.
- Si el modo con IA falla por lo que sea, se muestra la búsqueda normal con un aviso (`GeneradorError`); una respuesta que llega al largo máximo dice que quedó cortada.
- El chat calla («no encuentro eso») si ningún pasaje pasa el coseno de 0,10, si el libro conoce menos del 40 % de las palabras de la pregunta, o si conoce la mitad o menos y ninguna está en el 2 ‰ de sus pasajes (`Conversador::UMBRAL`, `MIN_CONOCIDOS` y `MIN_PRESENCIA`; igual en Java).
- La caché guarda solo datos: una línea JSON y los índices en bytes (`IndiceCompacto`), con suma de comprobación; nunca `unserialize`. Carpeta 0700.
- PHP y Java deben dar lo mismo en el modo de párrafos: `pruebas/datos/vectores*.tsv` los genera `bin/vectores.php`. La búsqueda de libro largo también es igual (`vectores-largo.tsv`); la paráfrasis y la caché de índices son solo PHP. BM25 ordena siempre; en el libro largo, el orden se corrige por cobertura y por proximidad de las palabras (`Reordenador`, también en Java); el umbral para callar mira el coseno antes de reordenar. Medidas en `docs/medicion.md`.

## Comandos
- `php pruebas/ejecutar.php` · `php bin/vectores.php --comprobar` · `php bin/manifiesto.php --comprobar`
- Java: `javac -encoding UTF-8 -d /tmp/cl $(find java -name '*.java') && java -cp /tmp/cl chatlibros.EjecutarPruebas`
- Chat: `php bin/chat.php <libro>` · web: `php -S 127.0.0.1:8080 -t web`
- Medir: `php bin/generar-preguntas.php libro.txt --n=300 --salida=p.tsv && php bin/medir.php libro.txt p.tsv`
