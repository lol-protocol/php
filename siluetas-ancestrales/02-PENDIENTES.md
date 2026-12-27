# Pendientes de siluetas-ancestrales

Lo que falta en el catálogo y en el dibujo está, con su prioridad, en «Pendientes» del `README.md`: no se repite aquí.
Esta lista es lo que dejaron los pulidos del 23 y del 27 dic 2026.

## Alta
1. **Completar `despliegue/.env`** (usuario, host y carpeta del VPS) y probar `--aplicar` contra el VPS real: solo se probó con un
   `ssh` simulado.

## Media
2. **Probar `bin/exportar.js` en un Ubuntu con el Chromium de snap:** el arreglo de la carpeta temporal se hizo por la
   documentación del fallo, sin poder reproducirlo.
3. **Correr ShellCheck sobre `despliegue/desplegar-vps.sh`:** no está instalado donde se revisó.

## Baja
4. **Probar la línea de comandos con el Node 18 del `apt` de Ubuntu 24.04:** el proyecto pide Node 22 (ver `README.md`); con 18
   no se sabe qué falla.
