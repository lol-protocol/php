# Cambios del pulido

Diagnóstico: 6 hallazgos (C1…C6), todos de riesgo bajo o medio; se aplicaron los seis y no se tocó ningún dato ni salida generada.

- ✅ C1 · `comun.py`, `validacion_base.py`, `validacion_campos.py`, `validacion_catalogos.py`, `validacion_epidemias.py` · los seis patrones `RE_*` (id, CIE-10, país, MONDO, OMIM y fecha) pasan a `validacion_base.py`, junto a `RE_ENTERO` y `RE_NUMERO`, que es donde se usan; `comun.py` baja de 101 a 92 líneas y `validacion_base.py` queda en 100.
- ✅ C2 · `pruebas/apoyo.py`, `pruebas/apoyo_esperanza.py`, `pruebas/test_datos_bandas.py`, `pruebas/test_datos_esperanza.py` · `FilasDeEsperanza` (solo la usan esas dos pruebas) va a su propio archivo; `apoyo.py` baja de 101 a 91 líneas.
- ✅ C3 · `02-PENDIENTES.md` · sin cambios: el punto 6 («ningún archivo pasa de cien líneas») vuelve a ser cierto al resolver C1 y C2.
- ✅ C4 · `despliegue/desplegar-vps.sh` · en la simulación, si `rsync --dry-run` falla (por ejemplo, un destino que aún no existe) avisa y sigue en vez de cortar; con `--aplicar` sigue cortando.
- ✅ C5 · `despliegue/desplegar-vps.sh` · rechaza un `DESTINO_SSH` o `DESTINO_RUTA` con comillas simples, que romperían las órdenes remotas.
- ✅ C6 · `00-CONTEXTO_IA.md` · ya lo había corregido otra sesión en `master` (cada sesión fusiona los suyos cuando están en verde, como dice el `CLAUDE.md` raíz); al fusionar se dejó esa redacción.
- ✅ D1–D4 · `00-LEEME.md`, `02-PENDIENTES.md` · sin cambios (siguen al día).

## Supuestos y faltantes (a confirmar)
- Qué se publica en el VPS (`vista.html`, `php/src`, `datos`): lo decidí yo, la conversación no lo decía.
- Destino (`DESTINO_SSH`, `DESTINO_RUTA`) y URL del repositorio: son `<<COMPLETAR_…>>`.
- El script se probó solo con `ssh` y `rsync` falsos (aquí no hay `rsync` ni servidor): falta una prueba real en el VPS, sobre todo de C4.
- No hay `shellcheck` aquí, solo `bash -n`.
- `pruebas/apoyo_esperanza.py` sigue el estilo del resto de los `.py` (4 espacios) y no usa prefijo `_` porque otros archivos lo importan.
