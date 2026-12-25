# _Garbage

Código y datos de `marcalibros_b/` que nadie usaba o que sobraba, movido aquí el 23 dic 2026 a pedido de la persona en vez de borrarlo.

**No es parte del proyecto.** Nada lo carga, lo prueba ni lo analiza, así que puede quedar atrás respecto al resto. Cada archivo
tiene la ruta del que lo contenía: para reactivar algo, se devuelve ahí.

| Qué | Archivo | LOC | Por qué sobraba |
|---|---|---|---|
| `qa.pixeles_de_motivo()` | `generator/qa/legibilidad.py` | 8 | El generador usa `muestreo.pixeles_de_motivo()`, que no dibuja la imagen. |
| `qa.huella_visual()` | `generator/qa/duplicados.py` | 8 | El generador usa `muestreo.huella()`, que no depende de Pillow. |
| `qa.revisar_duplicados()` | `generator/qa/duplicados.py` | 14 | El generador usa `parecido_a()`, pieza a pieza. |
| `construccion.navegador.recorte_franja()` | `generator/construccion/navegador.py` | 3 | Solo llamaba a `muestreo.franja_colores()`: `franja_texto.py` la usa ya directamente. |
| `datos_editor.manifiesto_del_editor()` | `generator/datos_editor/contenido.py` | 2 | Otro nombre de `rutas.entradas_del_manifest()`, que se usa ya directamente. |
| parámetro `vb` de `identidad.documento_svg()` | `generator/identidad/svg.py` | 1 | Nadie lo pasaba: el `viewBox` es siempre `0 0 ancho alto`. Se guarda la función entera, como era. |
| parámetro `ancla` de `identidad.svg.texto_svg()` | `generator/identidad/svg.py` | 2 | Nadie lo pasaba: el texto empieza siempre en `x`. Se guarda la función entera, como era. |
| `REVISION-GUTENBERG.csv` | `datos/estaticos/revision/REVISION-GUTENBERG.csv` | 2201 | Sus 2200 filas estaban sin rellenar. `python generator/bin/gutenberg_manual.py lista` la escribe otra vez en su sitio. |
| `paletas` de cada movimiento | `datos/estaticos/catalogo/taxonomia.yaml` | 126 | La paleta sale del ánimo de cada obra (`animos.yaml`). `qa/datos.py` solo miraba que existieran (3 líneas, también quitadas). |
| variable `--acento-suave` de la página de revisión | `generator/bin/revision_web.css` | 3 | Se definía en los dos temas y nada la usaba. Movida el 25 dic 2026. |
