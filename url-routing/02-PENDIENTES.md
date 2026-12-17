# 📝 Pendientes de url-routing

Lo que queda, por prioridad. Lo que no depende de código está marcado 🧑 (lo decide o lo hace una persona).

## 🔴 Alta
- 🧑 Poner los datos del **responsable** en `POLITICA-DE-PRIVACIDAD.md` y `TERMINOS-DE-USO.md` (nombre, domicilio, proveedor, país del servidor). No están en el repositorio y no se inventan.
- 🧑 Confirmar las marcas ⚖️ de `CUMPLIMIENTO-LEY-21719.md`: los 30 días corridos, si un formulario basta como contacto, la vigencia y la base para las personas fallecidas.
- 🧑 Instalar los crons del servidor y correr las comprobaciones de `docs/MANTENIMIENTO.md` en el servidor real.

## 🟡 Media
- 🧑 Ensayo con datos reales (`docs/ENSAYO-SOLICITUDES.md`).
- 🧑 Cifrar la base en reposo (infraestructura). Las copias van sin cifrar por ahora, decisión de la persona.
- 🔎 Partir los archivos que aún pasan de 100 líneas, donde haya una división natural.

## 🟢 Baja
- 🔎 Revisar nombres que mezclan español e inglés (por ejemplo `Support/Rutas/Router.php`). Renombrar es riesgoso: se hace por carpeta, con la CI en verde.
- 🔎 Regenerar `manifiesto.tsv` de la raíz tras los movimientos de carpetas (PR aparte).
