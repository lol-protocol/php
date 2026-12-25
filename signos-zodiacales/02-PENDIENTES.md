# 📝 Pendientes · signos-zodiacales

Lo que queda, de más a menos importante. Nada de esto rompe hoy: las pruebas y la CI pasan.

## 🔴 Prioridad media
1. 🌳 **Contrastar el horóscopo de los 21 árboles y los árboles de los 27 nakshatras** con una fuente. Wikipedia no trae la tabla y `www.ecured.cu` no respondió desde el contenedor. Los 11 nakshatras dudosos llevan `"variable": true`.
2. 🗣️ **Decidir si se retoma la revisión nativa de los 30 idiomas.** Hoy la decisión es que no habrá; los paquetes de `revision/` se conservan por si se retoma.

## 🟡 Prioridad baja
3. 🗂️ **Columna `version` de `manifiesto.tsv` vacía:** el proyecto no declara versión de Python ni de PHP y el script común la lee de lo que declara el proyecto.
4. 🧪 **Prueba del navegador (`pruebas_navegador.py`)**: solo la corre la CI; en el contenedor de trabajo no está instalado `playwright` para Python.
5. 🐧 **Ubuntu 26.04 y versiones nuevas de Python o PHP:** sin verificar. Lo probado es Python 3.11, 3.12 y 3.13, y PHP 8.3 (más 8.1 y 8.4 en la CI).
6. 🏷️ **Alias de nombres** de los ángeles y demonios: son los 28 y 12 que difieren en la tabla de Reuchlin de Wikipedia, no una lista completa de grafías.
7. 📌 **Sugerencias sin hacer:** fijar versiones del workflow (la 6 de la lista) y publicar el paquete como librería (la 9).

## ⚪ Faltante (no hay datos en la conversación)
8. 🖥️ **Despliegue a un VPS:** `despliegue/desplegar-vps.sh` existe, pero **no se probó contra un servidor real** (solo la simulación y el orden de las órdenes con un `ssh` de mentira) y copia todo el proyecto salvo `.git`, cachés y `.env`. Falta decidir qué archivos se publican y qué servidor web los sirve, y completar `despliegue/.env`.

## 🧹 Fuera de la carpeta
9. 🌿 **Ramas sobrantes del remoto** `ccr-8804f7dd-pba2rj-readme-raiz` y, si sigue, `ccr-8804f7dd-pba2rj-revision`: el proxy no deja borrarlas desde la sesión; hay que quitarlas a mano en GitHub.
