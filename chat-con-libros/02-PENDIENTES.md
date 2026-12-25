# Pendientes · chat-con-libros

| Prioridad | Qué | Qué falta |
|---|---|---|
| 🔴 Alta | Probar el modo con IA contra la API real | Tu clave: `export ANTHROPIC_API_KEY=...` y `php bin/probar-ia.php` |
| 🟡 Media | Llenar `.env` y correr `despliegue/desplegar-vps.sh` | Usuario, host, puerto y ruta del VPS |
| 🟡 Media | Leer PDF | Un PDF guarda letras en posiciones, no párrafos ni capítulos: hace falta un programa externo (`pdftotext`) o una dependencia. Que lo decidas tú |
| 🟢 Baja | Callar aún mejor cuando el libro no responde | Ya calla si el libro conoce menos del 40 % de las palabras, o la mitad y solo de paso (ver `docs/medicion.md`). Falta la pregunta fuera de tema con todas sus palabras en el libro («¿Por qué el cielo es azul?»): contando palabras no se distingue. Falta comprobar si el modo con IA lo resuelve |
| 🟢 Baja | Preparar a mano *紅樓夢* | Su edición de Gutenberg parte encabezados a mitad de oración |
| 🟢 Baja | Borrar las ramas auxiliares ya fusionadas (`ccr-chat-con-libros-*`) | Que lo decidas tú |
| 🟢 Baja | Nombres de variables cortos en las pruebas (`$r`, `$s`, `$i`…) | Ya se renombraron los que cambiaban de sentido (`$c`, `$cv`, `$pf`, `$pm`, `$pp`, `$bm`); los demás son locales de pocas líneas. Solo estilo; sin urgencia |
| 🟢 Baja | Probar en Windows, con un EPUB comprado y con un `.docx` guardado por Word o Google Docs | Los pasos de Windows de `00-LEEME.md` no se han probado en un Windows; los EPUB reales probados son de Project Gutenberg, y los `.docx`, de LibreOffice y pandoc |
