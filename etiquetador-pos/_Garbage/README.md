# _Garbage

Código de `etiquetador-pos/` que nadie usaba, movido aquí el 23 dic 2026 a pedido de la persona en vez de borrarlo.

**No es parte del proyecto.** Nada lo carga, lo prueba ni lo analiza, así que puede quedar atrás respecto al resto. Cada archivo
tiene la ruta del que lo contenía: para reactivar algo, se devuelve ahí.

| Qué | Archivo | LOC | Por qué estaba sin uso |
|---|---|---|---|
| `_tabla_por_fuente()` y `_tabla_confusiones()` | `evaluar_literario.py` | 20 | Las reemplazan `tabla_fuentes` y `tabla_confusiones` de `etiquetador/markdown.py`. |
| `REPOSITORIO`, `VERSION` y `COMMIT` | `descargar_corpus.py` | 3 | El programa los toma del idioma pedido (`etiquetador/idiomas.py`). |
