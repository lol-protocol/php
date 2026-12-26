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

## 🧱 PHPStan nivel 6 en la CI
- ✅ Análisis · `phpstan.neon.dist` (nuevo) y un job `phpstan` en `pruebas-citas-pos.yml`: nivel 6 sobre `src/` y `bin/` con PHP 8.3 (23 avisos, ya sin ninguno). `scanDirectories` apunta a `../interruptores/src`, de donde `src/render/canales.php` carga `Interruptores` en tiempo de ejecución.
- ♻️ Nombres · los cuatro `leerArgumentos()` de `bin/` (`bajar-fuente`, `render`, `revisar-auto`, `segundo-etiquetador`) se llaman ahora `leerArgumentosDeBajarFuente()`, `…DeRender()`, `…DeRevisarAuto()` y `…DeSegundoEtiquetador()`: PHPStan analiza todos los scripts juntos y dos funciones con el mismo nombre se confundían (11 avisos). Cada script corre solo, así que el comportamiento no cambia.
- 🏷️ Tipos · `esBloqueoAntibots()`, `mostrarAcuerdos()`, `esFilaDeRevisionCompleta()` y `claveDeFila()` declaran sus arreglos; dos `@param` escritos en la misma línea que la descripción (`posicionDeFilaAutomatica()`, `claveDeFila()`) pasan a líneas propias, que es donde PHPStan los lee; el aviso de `bajar-fuente.php` pasa a un cierre `void`; `frasesParaGenerar()` guarda el id de la cita como texto.
- 🧹 `etiquetador-externo.php` · `if ($escribir !== [] && $entrada !== null)` pasa a `if ($escribir !== [])`: `$escribir` solo trae la entrada mientras sigue abierta, así que la segunda condición decía lo mismo.
- ➖ Un solo aviso queda ignorado, con su razón en el archivo: `$http_response_header ?? []` de `descarga.php` (en PHP 8.3 o menos la variable solo existe tras abrir una url).
- 🧪 175 pruebas de PHP y los seis comprobadores OK, PHPStan 2.1 nivel 6 sin errores.
