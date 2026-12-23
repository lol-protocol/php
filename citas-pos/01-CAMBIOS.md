# Cambios · pulido de citas-pos

## Este pulido
Solo se agregaron documentos. **No cambió ningún archivo de código ni de datos.**

- ✅ D1 · `00-LEEME.md` · léeme corto con emojis; los pasos al VPS quedan como «faltante» porque el repo no los dice.
- ✅ D2 · `00-CONTEXTO_IA.md` · stack, arquitectura, decisiones, dependencias y comandos para otra IA.
- ✅ D4 · `02-PENDIENTES.md` · lo que queda, por prioridad.
- ✅ `01-CAMBIOS.md` · este archivo.
- ⛔ D3 · `despliegue/desplegar-vps.sh` · **no se creó:** `citas-pos/` no tiene destino de despliegue en el repo y habría que inventarlo.
- ➖ C1 · Martí sigue `sin-verificar`: necesita un texto que solo una persona puede conseguir.
- ➖ C2 · PHP 8.4 en la CI: lo fija CLAUDE.md en 8.3; no se cambia sin permiso.
- ➖ C3 · Ubuntu 24.04 / 26.04: no se puede probar desde aquí.

## Antes, en esta tanda (ya fusionado en `master`)
- #1397 · accesores del registro de revisiones, colores de tinta como constantes y pruebas repartidas por tema.
- #1403 · `consola.php` con las opciones de línea de comandos compartidas.
- #1414 · los scripts rechazan argumentos desconocidos y `comprobar-paleta.php` informa de un `paleta.json` roto.
- #1467 · `correrNode` y fin de archivo limpio en las pruebas.
- #1476 · la descarga de fuentes sigue redirecciones a mano y rechaza https→http.
- #1487 · `salirConError()` quita 13 bloques repetidos; README y `PLAN.md` al día.
- #1506 · el revisor automático no cuenta dos veces el mismo extracto ni se cae con un byte NUL.
- #1563 · el validador y el revisor informan de una ficha mal formada en vez de lanzar una excepción.
