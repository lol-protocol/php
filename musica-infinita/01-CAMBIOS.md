# Cambios del pulido

Solo se agregaron archivos nuevos; no se tocó ningún archivo existente.

- ✅ D1 · `00-LEEME.md` · guía corta con pasos de Windows al VPS (host, usuario y ruta quedan como `<<COMPLETAR_…>>`).
- ✅ D2 · `00-CONTEXTO_IA.md` · stack, arquitectura de `js/`, decisiones, comandos y CI.
- ✅ D3 · `despliegue/desplegar-vps.sh` · sin argumentos solo explica el uso; con la carpeta destino simula; con `--aplicar` respalda (tar.gz) y copia con `tar`, sin borrar nada del destino. Probado en un directorio temporal y con `shellcheck -S warning`. No probado contra un VPS real.
- ✅ D4 · `02-PENDIENTES.md` · archivos grandes por partir, despliegue sin probar, contraste manual y carpetas de datos.
- ✅ C · sin hallazgos que corregir.

## Actualización posterior

- ✅ C1 · `00-CONTEXTO_IA.md`, `02-PENDIENTES.md` y este archivo · puestos al día con la partición de `visualizador.js` (#950) y de `app.js` (#953).
- 🐞 B1 · `js/midi.js` · una nota que nunca se apagaba se cerraba al final de la pista más larga leída hasta entonces, no al de su propia pista (una nota de una pista que acaba en el tick 10 duraba 960). Ahora cada pista se cierra en su último evento.
- 🐞 B2 · `js/midi.js` · una división SMPTE con 0 ticks por fotograma daba `duracion` Infinity y `inicio` y `dur` NaN; ahora es «División de tiempo inválida», como la división 0. Dos pruebas nuevas en `pruebas/midi.test.js`.
- 🐞 B3 · `js/sintetizador.js` · con una SoundFont, un decaimiento de 0 s (−12000 timecents, el valor por defecto de SF2) dejaba la nota al nivel del pico en vez de bajar al nivel de sostén; igual en la envolvente de modulación (filtro y afinación). Ahora la caída es casi instantánea (`constanteDeCaida`). Prueba nueva en `pruebas/sintetizador.test.js`, con un contexto de audio falso.
