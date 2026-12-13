# Cambios de este pulido

- ✅ C1 · `manifiesto.tsv` · descripción de `package.json` corregida: decía Playwright 1.65.1, la
  versión real es 1.65.2 (también corregido en los PR #919, #921 y #922).
- ✅ D1 · `00-LEEME.md` · guía corta para la persona: probar en Windows y subir a un VPS.
- ✅ D2 · `00-CONTEXTO_IA.md` · contexto para otra IA: stack, arquitectura, decisiones y comandos.
- ✅ D3 · `despliegue/desplegar-vps.sh` · script de despliegue (simula por defecto, `--aplicar`
  ejecuta, respalda antes de copiar, nunca borra con `rsync --delete` porque no usa `rsync`).
- ✅ D4 · `02-PENDIENTES.md` · lo que queda, con prioridad.
- `manifiesto.tsv` regenerado para sumar las filas de los 5 archivos nuevos.
