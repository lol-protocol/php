# Cambios del pulido

## Primer pulido
- ✅ C4 · `java/src/chatlibros/TextoPlano.java` · numera los capítulos repetidos (`Capítulo I · 2`), como PHP.
- ✅ C4 · `java/pruebas/chatlibros/PruebasModulos.java` · prueba de esa numeración.
- ✅ D1 · `00-LEEME.md` · guía corta, de Windows al VPS.
- ✅ D2 · `00-CONTEXTO_IA.md` · stack, arquitectura, decisiones y comandos.
- ✅ D3 · `despliegue/desplegar-vps.sh` · simula por defecto, `--aplicar` respalda y copia, sin `--delete`.
- ✅ D4 · `02-PENDIENTES.md` · lo que queda, con prioridad.
- ✅ `.env.ejemplo` · variables con `<<COMPLETAR_...>>`.
- ⏳ C2, C3, C5 · no aplicables sin tu clave, un `.epub` real o una máquina Ubuntu (ver `02-PENDIENTES.md`).

## Segundo pulido
- ✅ C1 · `despliegue/desplegar-vps.sh` · si el respaldo falla, el script se detiene en vez de copiar sin respaldo.
- ✅ C2 · `despliegue/desplegar-vps.sh` · lee `.env` quitando los `\r` de un archivo hecho en Windows.
- ✅ C3 · `.env.ejemplo` y `00-CONTEXTO_IA.md` · aclaran que PHP no lee `.env` y que la clave se exporta.
- ✅ C4 · `despliegue/desplegar-vps.sh` · el respaldo no copia `datos/dinamicos/` (tus libros), para no duplicar el disco en cada despliegue.
- ✅ C5 · `01-CAMBIOS.md` · quitada la cifra escrita a mano de pruebas de Java, que se queda vieja.
- ✅ D2 · `00-CONTEXTO_IA.md` · añade `Medicion/`, `bin/medir.php` y `bin/generar-preguntas.php`, y que el libro largo es solo PHP.
- ✅ D4 · `02-PENDIENTES.md` · añade cobertura, callar mejor, BM25, PDF y DOCX, *紅樓夢* y las ramas por borrar.

## Tercer pulido
- ✅ C1 · `README.md` · «Libros largos» describe la cobertura y la proximidad.
- ✅ D2 · `00-CONTEXTO_IA.md` · una línea con el reordenamiento del libro largo y dónde están las medidas.
- C2 y C3 · sin cambio: C2 se actualizará cuando se fusione el port a Java del libro largo (#1053); C3 es historia.
