# Pendientes de siluetas-ancestrales

Lo que falta en el catálogo y en el dibujo está, con su prioridad, en «Pendientes» del `README.md`: no se repite aquí.
Esta lista es lo que dejó el pulido del 23 dic 2026.

## Alta
1. **Completar `despliegue/.env`** (usuario, host y carpeta del VPS) y probar `--aplicar` contra el VPS real: solo se probó con un
   `ssh` simulado.

## Media
2. **Probar `bin/exportar.js` en un Ubuntu con el Chromium de snap:** el arreglo de la carpeta temporal se hizo por la
   documentación del fallo, sin poder reproducirlo.

## Baja
3. Un id que coincide con un nombre interno de JavaScript (`vestir: ['constructor']`) da un error poco claro en vez de
   «Prenda desconocida». Pasa también con atuendos, peinados y tocados.
4. `bin/generar.js` rechaza `--nueva` y `--estilo` junto con `--hoja` o `--familia`, aunque la biblioteca ya los admite.
