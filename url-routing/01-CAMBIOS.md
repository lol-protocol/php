# 🧾 Cambios del pulido

Registro de lo aplicado en este pulido de `url-routing/`, con el PR de cada cosa.

| Ítem | Qué se hizo | Dónde |
|---|---|---|
| C1 | `Rectificacion/Cambios.php` importa `SupresionRepository` (sin eso fallaban 12 pruebas y PHPStan) | #956 |
| C2 | `master` roto por `#908` + `#910`: ya corregido | #925 (fusionado) |
| C3 | `Barrido::barrer()` llama a `clearstatcache()`: la prueba del barrido fallaba si se corría sola | #960 |
| C4 | CI de `master`: comprobado, los runs de `url-routing` salieron en verde | sin cambio |
| C5 | #942 (otra sesión) choca con #940 | sin cambio: lo decide quien lo hizo o la persona |
| C6 | Archivos nuevos con más de 100 líneas | sin cambio: es estilo; queda en `02-PENDIENTES.md` |
| D1 | `00-LEEME.md` | este PR |
| D2 | `00-CONTEXTO_IA.md` | este PR |
| D3 | `deploy/desplegar-vps.sh` ya existe: sin argumentos solo simula, con `--aplicar` ejecuta, respalda antes y no usa `rsync` | sin cambio |
| D4 | `02-PENDIENTES.md` | este PR |

La carpeta de despliegue de este proyecto se llama `deploy/`, no `despliegue/`: se respetó el nombre que ya tenía.
