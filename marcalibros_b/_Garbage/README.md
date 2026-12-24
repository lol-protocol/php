# _Garbage

Código de `marcalibros_b/` que nadie usaba o que sobraba, movido aquí el 23 dic 2026 a pedido de la persona en vez de borrarlo.

**No es parte del proyecto.** Nada lo carga, lo prueba ni lo analiza, así que puede quedar atrás respecto al resto. Cada archivo
tiene la ruta del que lo contenía: para reactivar algo, se devuelve ahí.

| Qué | Archivo | LOC | Por qué sobraba |
|---|---|---|---|
| `qa.pixeles_de_motivo()` | `generator/qa/legibilidad.py` | 8 | El generador usa `muestreo.pixeles_de_motivo()`, que no dibuja la imagen. |
| `qa.huella_visual()` | `generator/qa/duplicados.py` | 8 | El generador usa `muestreo.huella()`, que no depende de Pillow. |
| `qa.revisar_duplicados()` | `generator/qa/duplicados.py` | 14 | El generador usa `parecido_a()`, pieza a pieza. |
| `construccion.navegador.recorte_franja()` | `generator/construccion/navegador.py` | 3 | Solo llamaba a `muestreo.franja_colores()`: `franja_texto.py` la usa ya directamente. |
| `datos_editor.manifiesto_del_editor()` | `generator/datos_editor/contenido.py` | 2 | Otro nombre de `rutas.entradas_del_manifest()`, que se usa ya directamente. |
