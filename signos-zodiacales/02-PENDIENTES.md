# 📝 Pendientes · signos-zodiacales

Lo que queda, de más a menos importante. Nada de esto rompe hoy: las pruebas y la CI pasan.

## 🔴 Prioridad media
1. 🌙 **Contrastar las fechas del Año Nuevo lunar (1900–2099)** con una fuente independiente. Hoy solo las validan las pruebas por dentro. El intento de comprobarlas con una librería externa lo denegó el sistema; hay que elegir otra vía o dar el permiso.
2. 🌳 **Contrastar el horóscopo de los 21 árboles y los árboles de los 27 nakshatras** con una fuente. Wikipedia no trae la tabla y `www.ecured.cu` no respondió desde el contenedor. Los 11 nakshatras dudosos llevan `"variable": true`.
3. 🗣️ **Decidir si se retoma la revisión nativa de los 30 idiomas.** Hoy la decisión es que no habrá; los paquetes de `revision/` se conservan por si se retoma.

## 🟡 Prioridad baja
4. 🗂️ **Columna `version` de `manifiesto.tsv` vacía:** el proyecto no declara versión de Python ni de PHP y el script común la lee de lo que declara el proyecto.
5. 🔢 **Cifra del README «unas 3 700 entradas»** de los vectores: no pude reproducirla; `datos/vectores.json` tiene hoy más de 5 000 elementos entre listas y claves. Revisar cómo se cuenta y corregirla.
6. 🧪 **Prueba del navegador (`pruebas_navegador.py`)**: solo la corre la CI; en el contenedor de trabajo no está instalado `playwright` para Python.
7. 🐧 **Ubuntu 26.04 y versiones nuevas de Python o PHP:** sin verificar. Lo probado es Python 3.11, 3.12 y 3.13, y PHP 8.3 (más 8.1 y 8.4 en la CI).
8. 🏷️ **Alias de nombres** de los ángeles y demonios: son los 28 y 12 que difieren en la tabla de Reuchlin de Wikipedia, no una lista completa de grafías.
9. 📌 **Sugerencias sin hacer:** fijar versiones del workflow (la 6 de la lista) y publicar el paquete como librería (la 9).

## ⚪ Faltante (no hay datos en la conversación)
10. 🖥️ **Despliegue a un VPS desde Windows** (`despliegue/desplegar-vps.sh` y los pasos del LÉEME): faltan servidor, usuario, ruta y servidor web. Este proyecto no se sirve solo: es una biblioteca de datos con scripts.

## 🧹 Fuera de la carpeta
11. 🌿 **Ramas sobrantes del remoto** `ccr-8804f7dd-pba2rj-readme-raiz` y, si sigue, `ccr-8804f7dd-pba2rj-revision`: el proxy no deja borrarlas desde la sesión; hay que quitarlas a mano en GitHub.
12. 🧾 **`CLAUDE.md` y el `README.md` raíz** no mencionan los archivos `00-LEEME.md`, `00-CONTEXTO_IA.md`, `01-CAMBIOS.md` ni `02-PENDIENTES.md`. Son archivos compartidos: van en un PR aparte, si se quiere.
