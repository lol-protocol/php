# datos/

Lo que el sistema lee o guarda, separado por cuánto cambia:

| Carpeta | Qué hay | Cambia | En git |
|---|---|---|---|
| `estaticos/` | Lo que hace falta para que funcione: los perfiles de idioma (`idiomas/`), los sinónimos (`sinonimos/`), la tabla de plegado de letras (`plegado.tsv`), los términos comunes entre idiomas (`equivalencias.tsv`) y los cuentos inventados para probar (`ejemplos/`) | solo cuando se cambia el código | sí |
| `dinamicos/` | Lo tuyo: tus libros (`mis-libros/`, uno por archivo o una carpeta por autor, con sus `.sinonimos.tsv` y `.modernizar.json` opcionales) | cuando tú quieras | no (casi todos tienen derechos de autor) |

La caché de la web (`src/Busqueda/CacheDeTerminos.php`) también es dinámica, pero no vive aquí: se guarda en la carpeta
temporal del sistema, con permisos `0700`, y se borra sin miedo.

Los datos de las pruebas (consultas, evaluaciones, vectores) no están aquí sino en `pruebas/datos/`: sirven para probar el
código, no para que el sistema funcione.
