# Pendientes · chat-con-libros

| Prioridad | Qué | Qué falta |
|---|---|---|
| 🔴 Alta | Probar el modo con IA contra la API real | Tu clave: `export ANTHROPIC_API_KEY=...` y `php bin/probar-ia.php` |
| 🟡 Media | Mirar la proximidad entre las palabras de la pregunta, además de la cobertura (que ya está, ver `docs/medicion.md`) | Probarlo con `bin/generar-preguntas.php` y `bin/medir.php` |
| 🟡 Media | Callar mejor cuando el libro no responde | El umbral relativo al reparto de puntajes ya se probó y no ayuda (ver `docs/medicion.md`); hoy callan 83 a 90 % de las preguntas sin respuesta. Haría falta otra señal, no más umbral |
| 🟡 Media | Votación de capítulo adaptativa y realimentación de pseudo-relevancia | Probarlas con `bin/generar-preguntas.php` y `bin/medir.php` antes de dejarlas |
| 🟡 Media | BM25 | Poca esperanza: pesar los términos por capítulo no ayudó |
| 🟡 Media | Probar en Ubuntu 24.04 y 26.04 (la CI no corre PHP 8.5, que traerá la 26.04) | Una máquina o contenedor con esas versiones |
| 🟡 Media | Llenar `.env` y correr `despliegue/desplegar-vps.sh` | Usuario, host, puerto y ruta del VPS |
| 🟡 Media | Leer PDF y DOCX | Hoy solo `.txt`, `.epub` y Project Gutenberg |
| 🟢 Baja | Limpiar los títulos de capítulo de un EPUB ilustrado de Gutenberg | En *Pride and Prejudice* (EPUB real, ya probado: 1.462 pasajes, 65 capítulos, 0,1 s) unos 35 capítulos salen con el pie de una ilustración delante («I hope Mr. Bingley will like it. CHAPTER II.»). Viene así de la tabla de contenido del libro; una heurística lo limpiaría, pero cambiaría lo que se muestra |
| 🟢 Baja | Preparar a mano *紅樓夢* | Su edición de Gutenberg parte encabezados a mitad de oración |
| 🟢 Baja | Borrar las ramas auxiliares ya fusionadas (`ccr-chat-con-libros-*`) | Que lo decidas tú |
| 🟢 Baja | Nombres de variables cortos en las pruebas (`$cv`, `$c`, `$p`) | Solo estilo; sin urgencia |
