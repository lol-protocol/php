# Contexto para otra IA · chat-con-libros

## Qué es
Chat personal con un libro o con la obra de un autor. Responde citando pasajes (capítulo incluido).
Dos modos: sin IA (TF-IDF + coseno + sinónimos) y con IA opcional (Claude redacta usando solo los pasajes).

## Stack y dependencias
- PHP >= 8.1 sin dependencias (autoloader propio `src/cargar.php`). Port a Java 16 de la búsqueda (solo biblioteca estándar).
- Modo con IA: `anthropic-ai/sdk` + `guzzlehttp/guzzle`, **no** son dependencias del proyecto (se instalan aparte).
- Clave: variable de entorno `ANTHROPIC_API_KEY` (ver `.env.ejemplo`); nunca va en código ni en logs.

## Arquitectura (`src/`, namespace `ChatLibros\<Carpeta>\<Clase>`)
- `Texto/` idiomas (9 perfiles en `datos/estaticos/idiomas/`), detección, raíz, CJK, intenciones.
- `Libros/` lectura de `.txt`, `.epub`, Gutenberg; `Busqueda/` índice y buscador; `Chat/` conversación y reglas.
- `Estilo/` paráfrasis (solo PHP); `Ia/` generador Claude; `Web/` API local; `Consola/`; `Manifiesto/`; `Vectores/`; `Medicion/`.
- Java: `java/src/chatlibros/` (paquete plano) con las mismas clases del núcleo (Raiz, Cjk, Intenciones, DetectorDeIdioma, TextoPlano, BuscadorDePasajes, RespuestasDeReglas…).
- Datos: `datos/estaticos/` (versionados), `datos/dinamicos/` (libros del usuario, ignorados), `pruebas/datos/` (vectores y evaluaciones).

## Decisiones
- La web es **solo local**: comprueba `Host` y `Origin`, solo POST JSON, lista fija de libros, tamaños acotados.
- El modo con IA envía solo la pregunta, los últimos 3 turnos y hasta 4 pasajes.
- La caché guarda solo JSON (nunca `unserialize`), carpeta 0700.
- PHP y Java deben dar lo mismo: `pruebas/datos/vectores*.tsv` los genera `bin/vectores.php`.

## Comandos
- `php pruebas/ejecutar.php` · `php bin/vectores.php --comprobar` · `php bin/manifiesto.php --comprobar`
- Java: `javac -encoding UTF-8 -d /tmp/cl $(find java -name '*.java') && java -cp /tmp/cl chatlibros.EjecutarPruebas`
- Chat: `php bin/chat.php <libro>` · web: `php -S 127.0.0.1:8080 -t web`
