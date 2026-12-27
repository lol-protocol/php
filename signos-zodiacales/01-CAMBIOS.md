# 🧾 Cambios del pulido · signos-zodiacales

Cuatro rondas de pulido sobre `master`. Cambio mínimo: solo lo aprobado («APLICAR TODO»).

## 1ª ronda (#905)
- ✅ **C1** · `README.md`, `php/src/Zodiaco.php`, `php/pruebas/ejecutar.php` y `manifiesto.tsv` · el port a PHP necesita la extensión `mbstring` (la usan `nombreDelAnio` y `mayusculaInicial`) y los cuatro decían «sin dependencias». Ahora lo dicen: `mbstring` obligatoria e `intl` opcional. Solo cambió texto y comentarios.
- ✅ **D1** · `00-LEEME.md` · nuevo.
- ✅ **D2** · `00-CONTEXTO_IA.md` · nuevo.
- ✅ **D4** · `02-PENDIENTES.md` · nuevo.
- ✅ **01-CAMBIOS.md** · nuevo.

## 2ª ronda (esta)
Diagnóstico: **ningún hallazgo nuevo** (pruebas, doctest, PHP, enlaces, manifiesto y CI en verde; sin secretos).
- ✅ **D3** · `despliegue/desplegar-vps.sh` · nuevo (90 líneas, tabs, comentarios en español, helpers con prefijo `_`). Sin argumentos solo simula y no llama a `ssh`; con `--aplicar` respalda el destino (`cp -a` a `<ruta>.respaldo-<fecha>`) y copia con `tar` por SSH. Nunca borra nada del servidor y no usa `rsync`. Valida host, usuario, puerto y ruta (absoluta, dos niveles, sin `..`) y lee el `.env` como texto, sin ejecutarlo.
- ✅ **D3** · `despliegue/.env.ejemplo` · nuevo: los datos del servidor como `<<COMPLETAR_VPS_HOST>>`, `<<COMPLETAR_VPS_USUARIO>>` y `<<COMPLETAR_VPS_RUTA>>`, más puerto y llave opcionales. El `.env` real no se sube (ya lo ignora el `.gitignore` raíz).
- ✅ **D1** · `00-LEEME.md` · los pasos de Windows (Git Bash o WSL) para desplegar, y los supuestos.
- ✅ **D2** · `00-CONTEXTO_IA.md` · una línea con el comando de despliegue.
- ✅ **D4** · `02-PENDIENTES.md` · el pendiente del VPS ahora dice qué falta de verdad.
- ✅ `manifiesto.tsv` · regenerado con el script común (dos filas nuevas).

## 🧪 Probado
- Con un `ssh` de mentira: sin `.env`, con el `.env.ejemplo` sin completar, con rutas malas y con un valor que intenta ejecutar un comando (no se ejecuta); un `.env` con CRLF y comillas; la simulación (0 llamadas a `ssh`) y `--aplicar` (primero el respaldo, luego `mkdir`, luego `tar`).
- `bash -n`. Las pruebas del proyecto, el doctest, PHP, los enlaces y el manifiesto.

## 🚧 No verificado
- **`--aplicar` contra un servidor real:** no hay servidor en la conversación.
- `shellcheck` (no está instalado aquí), Ubuntu 26.04 y la prueba del navegador en este contenedor.
- Qué archivos quieres publicar: el script copia todo salvo `.git`, cachés de Python y los `.env`; es un supuesto mío.

## 3ª ronda
Diagnóstico: **ningún hallazgo**. La carpeta cambió mucho por otras sesiones (`zodiaco_nucleo/`, `php/src/Nucleo/`, el paquete `pruebas/`, `_Garbage/`) y la documentación ya estaba al día con eso; pruebas, doctest, PHP, enlaces, manifiesto y CI en verde, sin secretos.
- ✅ **D4** · `02-PENDIENTES.md` · pendiente nuevo: los validadores se caen con una excepción cuando a los datos les falta una clave o llevan un tipo inesperado (lo vi al comprobar el refactor de #1607 y no estaba anotado).
- ✅ `01-CAMBIOS.md` · esta sección.
- ✅ `manifiesto.tsv` · regenerado con el script común.

## 4ª ronda
Dos hallazgos, los dos de riesgo bajo («Aplicar todo»).
- ✅ **C1** · `00-CONTEXTO_IA.md` · los módulos `generar_*.py` son 22, no 20.
- ✅ **C2** · `despliegue/desplegar-vps.sh` · ya no copia `.ruff_cache/` al servidor.
- ✅ **D1** · `00-LEEME.md` · la lista de lo que no se copia incluye esa caché.
