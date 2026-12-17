# Cambios del pulido

Solo se agregaron archivos nuevos; no se tocó ningún archivo existente.

- ✅ D1 · `00-LEEME.md` · guía corta con pasos de Windows al VPS (host, usuario y ruta quedan como `<<COMPLETAR_…>>`).
- ✅ D2 · `00-CONTEXTO_IA.md` · stack, arquitectura de `js/`, decisiones, comandos y CI.
- ✅ D3 · `despliegue/desplegar-vps.sh` · sin argumentos solo explica el uso; con la carpeta destino simula; con `--aplicar` respalda (tar.gz) y copia con `tar`, sin borrar nada del destino. Probado en un directorio temporal y con `shellcheck -S warning`. No probado contra un VPS real.
- ✅ D4 · `02-PENDIENTES.md` · archivos grandes por partir, despliegue sin probar, contraste manual y carpetas de datos.
- ✅ C · sin hallazgos que corregir.

## Actualización posterior

- ✅ C1 · `00-CONTEXTO_IA.md`, `02-PENDIENTES.md` y este archivo · puestos al día con la partición de `visualizador.js` (#950) y de `app.js` (#953).
