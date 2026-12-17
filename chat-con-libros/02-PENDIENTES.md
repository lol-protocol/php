# Pendientes · chat-con-libros

| Prioridad | Qué | Qué falta |
|---|---|---|
| 🔴 Alta | Probar el modo con IA contra la API real | Tu clave: `export ANTHROPIC_API_KEY=...` y `php bin/probar-ia.php` |
| 🔴 Alta | Probar un `.epub` real | Un `.epub` tuyo (hoy solo se prueba con uno armado en las pruebas) |
| 🔴 Alta | Reordenar los resultados por cobertura (cuántas palabras de la pregunta trae cada pasaje) | Está probado en la rama `ccr-chat-con-libros-cobertura`: mejora con las preguntas generadas y no se nota con las escritas a mano. Falta pasarlo a constantes, elegir el peso y abrir su PR (ver `docs/medicion.md`) |
| 🟡 Media | Callar mejor cuando el libro no responde | Un umbral relativo al reparto de puntajes: hoy callan 83 a 90 % de las preguntas sin respuesta, y el modo largo no mejora eso |
| 🟡 Media | Votación de capítulo adaptativa y realimentación de pseudo-relevancia | Probarlas con `bin/generar-preguntas.php` y `bin/medir.php` antes de dejarlas |
| 🟡 Media | BM25 | Poca esperanza: pesar los términos por capítulo no ayudó |
| 🟡 Media | Probar en Ubuntu 24.04 y 26.04 (la CI no corre PHP 8.5, que traerá la 26.04) | Una máquina o contenedor con esas versiones |
| 🟡 Media | Llenar `.env` y correr `despliegue/desplegar-vps.sh` | Usuario, host, puerto y ruta del VPS |
| 🟡 Media | Leer PDF y DOCX | Hoy solo `.txt`, `.epub` y Project Gutenberg |
| 🟢 Baja | Preparar a mano *紅樓夢* | Su edición de Gutenberg parte encabezados a mitad de oración |
| 🟢 Baja | Borrar las ramas auxiliares ya fusionadas (`ccr-chat-con-libros-*`) | Que lo decidas tú |
| 🟢 Baja | Nombres de variables cortos en las pruebas (`$cv`, `$c`, `$p`) | Solo estilo; sin urgencia |
