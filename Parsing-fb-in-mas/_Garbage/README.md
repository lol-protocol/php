# _Garbage

Código de `Parsing-fb-in-mas/` que nadie usaba, movido aquí el 23 dic 2026 a pedido de la persona en vez de borrarlo.

**No es parte del proyecto.** Nada lo carga, lo prueba ni lo analiza, así que puede quedar atrás respecto al resto. Cada archivo
tiene la ruta del que lo contenía: para reactivar algo, se devuelve ahí.

| Qué | Archivo | LOC | Por qué estaba sin uso |
|---|---|---|---|
| `Exclusiones::filtrar()` | `src/Exclusiones.php` | 17 | Los programas de `bin/` filtran de a uno con `contiene()`, sin cargar la lista en memoria. |
| `Lote::sinRepetidos()` | `src/Lote.php` | 25 | `analizar.php` deduplica de a uno con `repetida()`. |
| Sus pruebas | `pruebas/retirados.php` | 14 | Solo probaban esos dos métodos. |
