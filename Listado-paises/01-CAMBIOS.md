# Cambios del pulido

Diagnóstico sin errores: `--comprobar`, las 51 pruebas, `pyflakes`, la prueba del navegador y los checks de rutas y enlaces pasan. Solo se agregaron documentos; no se tocó código ni datos.

- ✅ D1 · `00-LEEME.md` · guía corta con emojis y los pasos para correrlo en Windows (sin VPS: el proyecto no se despliega).
- ✅ D2 · `00-CONTEXTO_IA.md` · stack, arquitectura, decisiones, dependencias y comandos, sin repetir cifras que cambian.
- ✅ D4 · `02-PENDIENTES.md` · lo que queda, con prioridad.
- ✅ D3 · `despliegue/desplegar-vps.sh` · simula sin argumentos; con `--aplicar` respalda y copia `vista.html`, `priorizacion.csv` y `exportes/`; sin `--delete`. El destino no se inventó: se da con `--destino` o `DESTINO`.
