# Cambios del pulido de `portadas-svg/`

Una línea por ítem. Diagnóstico hecho sobre el repositorio, solo de lectura, antes de aplicar (código compilado, pruebas, ejemplos, esquema y PHPStan al día; scripts probados con entradas hostiles).

## Correcciones
- ✅ **C1** · `README.md`, `herramientas/pruebas/visual.py` · el comando de la regresión visual citaba `herramientas/pruebas/referencias/visual.py`, que no existe; el script está en `herramientas/pruebas/visual.py` (donde ya lo llama la CI). Cuatro sitios: el README, el docstring (dos líneas) y el mensaje que imprime cuando algo se ve distinto.
- ✅ **C2** · `docs/clasificacion-y-ficha.md` · la guía para añadir un adorno decía `src/Adornos/Nombre.php`; ahora `src/Dibujo/Adornos/Tradiciones/Nombre.php`, donde viven los adornos por tradición. El diagnóstico decía `src/Dibujo/Adornos/`; se afinó al comprobar el código. El resto de la línea (`Adorno`, `friso()`, `emblema()`, `Trazos`, `Adorno::de()`) era correcto.
- ✅ **C3** · `composer.json`, `README.md` · el código usa `ctype_*` y no se declaraba `ext-ctype`; ahora sí, y el `README.md` la nombra en los requisitos. No hay `composer.lock`.

## Opcionales
- ✅ **D1** · `00-LEEME.md` · resumen corto con emojis. **Los pasos de Windows al VPS quedaron como FALTANTE**: no consta cómo se copian los cambios desde Windows.
- ✅ **D2** · `00-CONTEXTO_IA.md` · stack, arquitectura de una ejecución, carpetas por naturaleza, decisiones, dependencias y comandos.
- ⚠️ **D3** · `despliegue/desplegar-vps.sh` · **no se hizo**: no consta ningún despliegue en VPS en el proyecto (es un generador de línea de comandos) y escribirlo habría sido inventar.
- ✅ **D4** · `02-PENDIENTES.md` · lo que queda, con prioridad.

## Lo que no se hizo
- ⚠️ **Secretos reales:** no había ninguno, así que no hizo falta un `.env.ejemplo`.
- ⚠️ No se renombró nada ni se tocó código de la aplicación: solo rutas en documentación y mensajes, y una dependencia declarada.
- 🧪 **No se pudo ejecutar** `herramientas/pruebas/visual.py` ni las pruebas de Python (faltaban `fonttools`, `brotli` y las demás versiones fijas); solo se comprobó que el script siga siendo Python válido. Las corre la CI.

## 🪟 Cómo llegan los cambios, con git
- 📝 `00-LEEME.md` decía FALTANTE en los pasos de Windows al VPS. La persona todavía no tiene servidor y eligió el método con git como recomendado; este proyecto ni siquiera lo necesita, porque solo genera archivos.
- 🧪 Los pasos no se probaron en un Windows real: queda en `02-PENDIENTES.md`.

## ♻️ Una `Pluma` para los adornos (25-dic-2026)
- `src/Dibujo/Adornos/Pluma.php` lleva el color y el grosor de la línea, que antes se pasaban a mano en cada trazo de las 16 tradiciones y de los motivos. Sus trazos vienen de `Trazos`, que queda solo con los puntos de las curvas y las siluetas.
- `Adorno::emblema()` prepara la pluma una sola vez; cada tradición escribe `trazarEmblema()`.
- Los dibujos no cambian: se compararon todos los frisos, emblemas y motivos en varios tamaños y grosores, letra por letra.

## 🛡️ Datos raros y dos módulos más (25-dic-2026)
- `src/Libro/LecturasTipadas.php`: un texto en UTF-8 inválido y un `NAN` en `solapas_mm` o `paginas` ya no se cuelan; dan un `InvalidArgumentException` que nombra el campo, en vez de un `TypeError` o un lomo en `NAN`.
- `docs/fuentes.md` citaba `MedidaFuente::noCubiertas()`; el método está en `LetrasSinFuente`.
- `src/Texto/ParesDeKerning.php`: el kerning (`primero`, `segundo`, `pares`) viaja como un objeto, no como un arreglo desarmado en tres parámetros de `MedidorConFuente`.
- `src/Dibujo/Adornos/Tradiciones/Registro.php`: las 16 tradiciones y su clase en un solo lugar, igual que `Plantillas/Registro.php`; `Adorno::de()` solo lo consulta. Una prueba comprueba catálogo y registro en los dos sentidos.
- Los SVG no cambian: ejemplos, huellas y regresión visual sin diferencias.

## 🔎 Revisión del 26-dic-2026
- ✅ C2 · `pruebas/temas/cli.php` · la prueba de carpetas temporales fallaba si otra corrida escribía en `/tmp` a la vez. Ahora corre el CLI con su propia carpeta temporal.
