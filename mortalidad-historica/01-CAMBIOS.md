# Cambios del pulido

Diagnóstico: 0 errores (C1…C10 vacíos). Lo único que se cambió es la URL del repositorio en `00-LEEME.md`; no se tocó ningún dato ni salida generada.

- ✅ D1 · `00-LEEME.md` · el paso 1 usa `https://github.com/lol-protocol/php` (el remoto `origin` de la sesión) y entra a `php/mortalidad-historica/`, en vez del `<<COMPLETAR_URL_DEL_REPOSITORIO>>`.
- ✅ D2–D4 · `00-CONTEXTO_IA.md`, `despliegue/desplegar-vps.sh`, `02-PENDIENTES.md` · sin cambios (siguen al día).

Pulidos anteriores (ya fusionados): #1765 llevó los archivos de más de cien líneas a cien o menos (`comun.py`, `pruebas/apoyo.py`), hizo que la simulación del despliegue avise en vez de cortar y rechazó rutas con comillas simples.

## Supuestos y faltantes (a confirmar)
- Qué se publica en el VPS (`vista.html`, `php/src`, `datos`): lo decidí yo, la conversación no lo decía.
- Destino (`DESTINO_SSH`, `DESTINO_RUTA`): son `<<COMPLETAR_…>>`.
- La URL del repositorio es la del remoto `origin` de la sesión; si el repositorio es privado, hace falta acceso con tu cuenta de GitHub.
- El script del VPS se probó solo con `ssh` y `rsync` falsos (aquí no hay `rsync` ni servidor): falta una prueba real en el VPS.
- No hay `shellcheck` aquí, solo `bash -n`.
