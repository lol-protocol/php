# 📝 Pendientes de url-routing

Lo que queda, por prioridad. Lo que no depende de código está marcado 🧑 (lo decide o lo hace una persona).

## 🔴 Alta
- 🧑 **Pedir a los buscadores que retiren las fichas que ya tengan**, si el sitio ya estuvo abierto: `noindex` solo las saca cuando vuelven a pasar.
- 🧑 **Revisar los textos en `/0/5/`** después de aplicar la migración 022: hasta entonces un visitante no ve ningún registro ni ninguna descripción.
- 🧑 Poner los datos del **responsable** en `POLITICA-DE-PRIVACIDAD.md` y `TERMINOS-DE-USO.md` (nombre, proveedor del servidor). No están en el repositorio y no se inventan.
- 🧑 Confirmar la base para tratar los datos de personas fallecidas y si hace falta una evaluación de impacto (`CUMPLIMIENTO-LEY-21719.md`, §7, preguntas 3 y 12).
- 🧑 Instalar los crons del servidor y correr las comprobaciones de `docs/MANTENIMIENTO.md` en el servidor real.

## 🟡 Media
- **Tener un servidor y activar el cron y el correo.** Hoy no hay servidor. Sin él no corren el recordatorio diario, el aviso inmediato ni la depuración (`docs/DESPLIEGUE.md`, pasos 8 y 11), ni llega el correo de cron.
- 🧑 **Elegir el proveedor del servidor, en Chile** (país decidido el 24 de diciembre de 2026; `docs/DESPLIEGUE.md`, «Antes de contratar nada»).
- **Revisión de un hablante nativo del inglés** de `resources/lang/eng.php` (unos 55 textos, escritos por una IA).
- **Probar la guía en Ubuntu 26.04.** La CI ya corre PHP 8.5 (el de esa versión de Ubuntu) y bloquea como las demás: sus avisos de obsolescencia se corrigieron y el job pasa. Falta probar la guía en un servidor real. Está probada en 24.04 con PHP 8.3; el nombre del servicio y del socket de PHP-FPM cambia con la versión de PHP.
- **Lo que sigue sin probarse** (`docs/DESPLIEGUE.md`, «Lo que sigue sin probarse»): Apache y su `.htaccess`, un certificado de verdad (certbot), las unidades de systemd, un proxy inverso con `TRUSTED_PROXIES`, y las copias con un cron, un `rsync` y un servidor de correo reales.
- 🔒 **Lo que falta de la evaluación de impacto** (`EVALUACION-DE-IMPACTO.md`, §6): árboles privados por defecto (E). Hecho: 50 años desde la muerte (B), solo el año, ocultar a quien no tiene fechas y a los textos sin revisar (C), y fichas fuera de los buscadores (D).
- 🧑 Ensayo con datos reales (`docs/ENSAYO-SOLICITUDES.md`).
- 🔎 `deploy/desplegar-vps.sh` borra sus copias de bases viejas solo cuando se despliega, y nunca borra los `.tar.gz` del código, que llevan `.env` y `var/`: la política es de 30 días.
- 🔎 El script crea `/var/backups/url-routing` como `root` si no existe. Si eso pasa antes de activar el cron de copias, que corre como `www-data`, el cron no podrá escribir ahí: crea la carpeta con `sudo install -d -o www-data -m 700 /var/backups/url-routing`.
- 🧑 Cifrar la base en reposo (infraestructura). Las copias van sin cifrar por ahora, decisión de la persona.
- 🔎 Ningún archivo activo de `src/` pasa de 100 líneas: `QueryCache` y `PersonaCli`, que estaban `@deprecated`, ahora están en `_Garbage/`. Un archivo nuevo que pase de 100 se parte por su división natural.

## 🟢 Baja
- 🔎 Revisar nombres que mezclan español e inglés. Hechas `Support/Web/` y `Support/Seguridad/`; faltan `Support/Nucleo/` (`getBool`, `getInt`…), `Support/Datos/` (`execute`, `fetchAll`…) y `Support/Rutas/Router.php`. Renombrar es riesgoso: se hace por carpeta, con la CI en verde.
- 🔎 Regenerar `manifiesto.tsv` de la raíz tras los movimientos de carpetas (PR aparte).
