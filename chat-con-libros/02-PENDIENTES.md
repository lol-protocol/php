# Pendientes · chat-con-libros

| Prioridad | Qué | Qué falta |
|---|---|---|
| 🔴 Alta | Probar el modo con IA contra la API real | Tu clave: `export ANTHROPIC_API_KEY=...` y `php bin/probar-ia.php` |
| 🟡 Media | Llenar `.env` y correr `despliegue/desplegar-vps.sh` | Usuario, host, puerto y ruta del VPS |
| 🟡 Media | Preguntar por un capítulo («resumen del capítulo 2», «capítulo 3») | Responde «No encuentro eso» aunque el capítulo exista |
| 🟢 Baja | Preguntar por el propio chat («¿Quién eres?», «¿Qué puedes hacer?») | No tiene respuesta propia: se busca en el libro |
| 🟢 Baja | Callar aún mejor cuando el libro no responde | Ya calla si el libro conoce menos del 40 % de las palabras, o la mitad y solo de paso (ver `docs/medicion.md`). Falta la pregunta fuera de tema con todas sus palabras en el libro («¿Por qué el cielo es azul?»): contando palabras no se distingue. Falta comprobar si el modo con IA lo resuelve |
| 🟢 Baja | Preparar a mano *紅樓夢* | Su edición de Gutenberg parte encabezados a mitad de oración |
| 🟢 Baja | Borrar las ramas auxiliares ya fusionadas (`ccr-chat-con-libros-*`) | Que lo decidas tú. Comprobado: `-umbral-partes` y `-proximidad-2` tienen un commit posterior a su PR, y las dos cosas ya están en `master` (los encabezados en chino y BM25). Dos no tienen PR propio: `ccr-chat-con-libros-cobertura` y `ccr-chat-con-libros-proximidad` (hubo otros con `-cobertura-limpia` y `-proximidad-2`) |
| 🟢 Baja | Nombres de variables cortos en las pruebas (`$r`, `$s`, `$i`…) | Ya se renombraron los que cambiaban de sentido (`$c`, `$cv`, `$pf`, `$pm`, `$pp`, `$bm`); los demás son locales de pocas líneas. En `src/` y `bin/` ya se cambiaron los que confundían. Solo estilo; sin urgencia |
| 🟢 Baja | Probar en Windows, con un EPUB comprado, con un `.docx` guardado por Word o Google Docs y con un PDF de editorial | Los pasos de Windows de `00-LEEME.md` no se han probado en un Windows; los EPUB reales probados son de Project Gutenberg, los `.docx`, de LibreOffice y pandoc, y los PDF, de LibreOffice y Chromium |
