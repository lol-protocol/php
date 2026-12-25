# 📝 Pendientes · signos-zodiacales

Lo que queda, de más a menos importante. Nada de esto rompe hoy: las pruebas y la CI pasan.

## 🟡 Prioridad baja
1. 🗂️ **Columna `version` de `manifiesto.tsv` vacía:** el script común (`.github/scripts/manifiesto/lenguajes.py`) no lee ninguna versión de Python, y la de PHP solo de un `composer.json` en la raíz del proyecto, que aquí no hay. Se arregla en el script, que comparten todos los proyectos, o al publicar el paquete como librería.
2. 🐧 **Ubuntu 26.04 y versiones nuevas de Python o PHP:** sin verificar. Lo probado es Python 3.11, 3.12 y 3.13, y PHP 8.3 (más 8.1 y 8.4 en la CI).
3. 🏷️ **Alias de nombres** de los ángeles y demonios: son los 28 y 12 que difieren en la tabla de Reuchlin de Wikipedia, no una lista completa de grafías.
4. 📌 **Sugerencias sin hacer:** fijar versiones del workflow (la 6 de la lista) y publicar el paquete como librería (la 9).

## ⚪ Faltante (no hay datos en la conversación)
5. 🖥️ **Despliegue a un VPS:** `despliegue/desplegar-vps.sh` existe, pero **no se probó contra un servidor real** (solo la simulación y el orden de las órdenes con un `ssh` de mentira) y copia todo el proyecto salvo `.git`, cachés y `.env`. Falta decidir qué archivos se publican y qué servidor web los sirve, y completar `despliegue/.env`.

## 🧹 Fuera de la carpeta
6. 🌿 **Rama sobrante del remoto** `ccr-8804f7dd-pba2rj-readme-raiz` (solo cambia dos comas del `README.md` raíz): el proxy no deja borrarla desde la sesión; hay que quitarla a mano en GitHub.
