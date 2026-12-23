# _Garbage

Código de `siluetas-ancestrales/` que nadie usaba, movido aquí el 23 dic 2026 a pedido de la persona en vez de borrarlo.

**No es parte del proyecto.** Nada lo carga, lo prueba ni lo analiza, así que puede quedar atrás respecto al resto. Cada archivo
tiene la ruta del que lo contenía: para reactivar algo, se devuelve ahí.

| Qué | Archivo | LOC | Por qué estaba sin uso |
|---|---|---|---|
| `brilloCabello()` y la reexportación de `mezclar` y `lerp` | `src/figura/cabeza/cabeza.js` | 7 | El volumen del pelo sale de los degradados de `dibujo/pintor.js`; `mezclar` y `lerp` se importan de `nucleo/`. |
| `mezclar()`, que baraja una lista | `src/nucleo/azar.js` | 5 | Ningún generador baraja listas. |
| `PLANTILLAS_ID` | `src/ropa/plantillas/index.js` | 2 | Las listas salen de `PARAMS` (`ropa/tipos.js`). |
| `.acciones` | `galeria.css` | 1 | Ningún elemento de `galeria.html` lleva esa clase. |
