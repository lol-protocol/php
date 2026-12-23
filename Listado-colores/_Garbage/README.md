# _Garbage

Código de `Listado-colores/` que ya no se usa, movido aquí el 23 dic 2026 a pedido de la persona en vez de borrarlo.

**No es parte del proyecto.** `generar-tabla.py`, las pruebas y la CI no lo cargan, así que puede quedar atrás respecto al resto.
Cada archivo conserva su ruta: para reactivar algo, se devuelve ahí.

| Qué | Archivos | LOC | Por qué está aquí |
|---|---|---|---|
| La revisión por hablantes nativos: validar `revisiones.csv`, el informe `revisiones.md` y el visor HTML | `codigo/revision/`, `plantillas/`, `datos/`, `generado/` | 740 | No habrá esa revisión (decisión del 2026-11-12). |
| Sus pruebas | `pruebas/` | unas 480 | `test_revision_*` y, tal como estaban, los dos módulos que también probaban `--conllu` y `categorias.csv`. `ayudas_de_revision.py` junta lo que compartían. |
| `_exportes_de()` | `codigo/generacion/construccion.py` | 7 | La reemplazó `exportes_de_maquina()`. |
| `NOMBRES_UPOS` | `codigo/informes/categorias_palabras.py` | 2 | El informe escribe los nombres a mano. |

Para reactivar la revisión hace falta, además de devolver los archivos, volver a conectarla donde se quitó: `codigo/__init__.py`,
`rutas.py`, `lectura.py`, `validar_todo.py`, `construccion.py`, `peticiones.py`, `programa.py`, las ayudas de `pruebas/` y el
paso «Construir el visor de revision» de `.github/workflows/pruebas-listado-colores.yml`. El cambio que la quitó sirve de guía.

## La documentación que tenía en el README

> **`@deprecated` desde el 2026-11-12.** No habrá revisión por hablantes nativos (decisión de la persona que encarga el proyecto), así que este flujo —`revisiones.csv`, `revisiones.md`, el visor y `revision.py`— no se mantiene ni se amplía. Sigue funcionando y las pruebas lo cubren; se conserva por si alguien quiere usarlo, no se borra. Lo escrito por la IA queda marcado como tal (`origen=ia` en los lemas propuestos) y sin revisar.

Casi todo el contenido (traducciones de nombres, significados, léxico y categorías gramaticales) lo escribió un asistente de IA, y **ningún hablante nativo lo ha revisado todavía**. `revisiones.csv` es el registro de quién ha revisado qué; empieza vacío, y `revisiones.md` (generado) dice cuánto está cubierto por idioma y qué correcciones o dudas quedan pendientes.

Para revisar:

1. Consigue el visor, un solo archivo HTML sin servidor ni conexión (nada sale de tu navegador): descárgalo como artefacto `visor-revision` de la última ejecución de la CI en `master`, o genéralo con `python3 generar-tabla.py --visor visor-revision.html` (ya no se guarda en el repositorio) y ábrelo en un navegador. Elige tu idioma y qué revisas: nombres, significados, léxico básico o categorías gramaticales (estas dos últimas solo en inglés y español).
2. Marca cada elemento `correcto`, `corregir` o `dudoso`, y escribe una nota si corriges o dudas (qué cambiar, o de qué dudas). Pon tu nombre o alias y la fecha. El visor recuerda tus marcas en ese navegador y puedes parar y seguir otro día.
3. Copia las filas que genera el visor (o descarga el CSV) y añádelas al final de `revisiones.csv`, en un PR o pasándoselas a quien mantiene el proyecto; después ejecuta `python3 generar-tabla.py` para regenerar el informe. El orden de las filas no importa.
4. Quien mantiene el proyecto aplica las correcciones a los CSV de datos (anotándolas en `CHANGELOG.md`) y cambia esas filas de `corregir` a `corregido`.

- **Columnas.** `idioma`, `alcance` (`nombres`, `significados`, `lexico` o `categorias`), `elemento` (el id del color CSS en `nombres` y `significados`; el concepto del léxico en `lexico` y `categorias`), `veredicto` (`correcto`, `corregir`, `corregido` o `dudoso`), `revisor`, `fecha` (AAAA-MM-DD), `huella` (la da el visor: 8 cifras que identifican el dato que viste) y `nota`.
- **Reglas.** Idioma y alcance conocidos; un elemento que ya no existe (se renombró o se quitó, o tiene un error de escritura) no rompe la generación: la fila sale como «huérfana» en `revisiones.md`, no cuenta como revisada y se corrige o se borra; revisor y fecha obligatorios; nota obligatoria con `corregir` y `dudoso`; una fila por revisor y elemento (si vuelves a revisar, edita tu fila: el historial queda en git).
- **Qué cuenta como revisado.** `revisiones.md` separa los elementos **validados** (solo filas `correcto` o `corregido`) de los que tienen **dudas o correcciones pendientes** (alguna fila `corregir` o `dudoso`, o un desacuerdo): una duda no es una aprobación y no suma a la cobertura. La huella de un lema de léxico no incluye el rasgo `origen=ia`, así que quitarlo al confirmar el lema no caduca la revisión que lo confirmó.
- **Qué pasa si el dato cambia.** La huella permite que `revisiones.md` lo note. Un `correcto` cuyo dato cambió después **caduca** y deja de contar como revisado. Un `corregir` o `dudoso` cuyo dato cambió pide pasar a `corregido`. Un `corregido` cuyo dato sigue igual avisa de que la corrección no parece aplicada (al pasar a `corregido`, deja la huella como estaba). Y si una persona dice `correcto` y otra `corregir` o `dudoso` sobre el mismo dato, sale como desacuerdo. Todo eso aparece en la sección «Atención» de `revisiones.md` y, resumido en una línea («Revisiones que atender (…)»), en la salida de `generar-tabla.py` (por `stderr`); no hace fallar la generación.
- **Qué no hace.** No comprueba quién es el revisor ni su relación con el idioma: si quieres dejar constancia (lengua materna, nivel), ponla en `revisor` o en la nota. Un `correcto` es el juicio de una persona, no una garantía. `revisiones.csv` no entra en `exportes/manifiesto.json`: es el registro de la revisión de los datos, no parte de los datos.
- **El visor.** Lo construye `generar-tabla.py --visor ruta.html` a partir de `plantillas/visor-plantilla.html` (a mano) y los CSV; no se guarda en el repositorio (pesaba 1,2 MB y repetía los datos de `exportes/colores.jsonl`) y la CI lo sube como artefacto. Las pruebas comprueban que se construye y su contenido. Se probó en Chromium con Playwright (carga, cambio de idioma y alcance, marcas, filtro, filas con comas y comillas, copiar, descargar, recordar tras recargar, borrar, pantalla de móvil y modo oscuro; el CSV que descarga pasa el validador). No se probó en otros navegadores ni con lectores de pantalla. `pruebas/` comprueba que lleva los datos, que no carga nada externo y, si hay `node`, que su JavaScript es válido.
