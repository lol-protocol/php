# Cambios del pulido

Diagnóstico: 0 errores (C1…C10 vacíos); se aplicaron los cuatro opcionales.

- ✅ D1 · `00-LEEME.md` · pasos de Windows (WSL) al VPS, con `<<COMPLETAR_URL_DEL_REPOSITORIO>>` como faltante.
- ✅ D2 · `00-CONTEXTO_IA.md` · stack, arquitectura, decisiones y comandos para otra IA.
- ✅ D3 · `despliegue/desplegar-vps.sh` y `despliegue/.env.ejemplo` · sin argumentos simula; `--aplicar` respalda el destino y copia con `rsync` sin `--delete`.
- ✅ D4 · `02-PENDIENTES.md` · lo que queda, con prioridad.

## Supuestos y faltantes (a confirmar)
- Qué se publica en el VPS (`vista.html`, `php/src`, `datos`): lo decidí yo, la conversación no lo decía.
- Destino (`DESTINO_SSH`, `DESTINO_RUTA`) y URL del repositorio: son `<<COMPLETAR_…>>`.
- El script se probó solo con `ssh` y `rsync` falsos (aquí no hay `rsync` ni servidor): falta una prueba real en el VPS.
- Archivos nuevos con tabs, comentarios en español y helpers con prefijo `_`, como pediste; no hay `shellcheck` aquí, solo `bash -n`.
