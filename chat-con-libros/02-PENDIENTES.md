# Pendientes · chat-con-libros

| Prioridad | Qué | Qué falta |
|---|---|---|
| 🔴 Alta | Probar el modo con IA contra la API real | Tu clave: `export ANTHROPIC_API_KEY=...` y `php bin/probar-ia.php` |
| 🟢 Baja | Callar aún mejor cuando el libro no responde | Ya calla si el libro conoce menos del 40 % de las palabras, o la mitad y solo de paso (ver `docs/medicion.md`). Falta la pregunta fuera de tema con todas sus palabras en el libro («¿Por qué el cielo es azul?»): contando palabras no se distingue; el modo con IA sí puede |
| 🟡 Media | Probar en Ubuntu 24.04 y 26.04 (la CI no corre PHP 8.5, que traerá la 26.04) | Una máquina o contenedor con esas versiones |
| 🟡 Media | Llenar `.env` y correr `despliegue/desplegar-vps.sh` | Usuario, host, puerto y ruta del VPS |
| 🟡 Media | Leer PDF y DOCX | Hoy solo `.txt`, `.epub` y Project Gutenberg |
| 🟢 Baja | Preparar a mano *紅樓夢* | Su edición de Gutenberg parte encabezados a mitad de oración |
| 🟢 Baja | Borrar las ramas auxiliares ya fusionadas (`ccr-chat-con-libros-*`) | Que lo decidas tú |
| 🟢 Baja | Nombres de variables cortos en las pruebas (`$r`, `$s`, `$i`…) | Ya se renombraron los que cambiaban de sentido (`$c`, `$cv`, `$pf`, `$pm`, `$pp`, `$bm`); los demás son locales de pocas líneas. Solo estilo; sin urgencia |
