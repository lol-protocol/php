# 📝 Cambios del pulido (2026-12-23)

- ✅ C1 · `src/dibujo/validar-persona.js`, `src/dibujo/pintor.js` · un color que no sea `#rrggbb` es un error: ya no puede meter código en el SVG.
- ✅ C2 · `bin/exportar.js`, `README.md` · la carpeta temporal va junto a la salida, no en `/tmp` (el Chromium de snap no lo ve).
- ✅ C3 · `src/generador/vestuario.js`, `ropa-nueva.js`, `validacion.js` · una paleta parcial se completa; una letra que no sea A, B, C o D es un error.
- ✅ C4 · `src/familia/familia.js`, `src/hoja/hoja.js` · `ropaNueva`, `estilo` y `esquema` visten ropa nueva (en la familia, solo a la persona).
- ✅ C5 · `src/generador/generador.js` · con ropa nueva, `persona.avisos` dice si `vestir`, `calzado` o `prendas` no se usaron.
- ✅ C6 · `src/hoja/hoja.js` · una opción mal escrita es un error con sugerencia.
- ✅ C7 · `src/dibujo/validar-persona.js`, `renderizar.js` · una prenda o un tocado sin colores dice cuáles faltan.
- ✅ C8 · `src/index.d.ts` · `persona.vista`, varias etnias en `linaje`, `saludo: 'ninguna'`, `generarRopaNueva` y `listarCatalogo`.
- ✅ C9 · `src/generador/validacion.js` · un número de `pose` o `postura` que no lo es dice qué campo falló.
- ✅ C10 · `README.md` · cómo tener Node 22 en Ubuntu 24.04 y 26.04.
- ✅ D1 · `00-LEEME.md` · guía corta, de Windows al VPS.
- ✅ D2 · `00-CONTEXTO_IA.md` · stack, arquitectura, decisiones, dependencias y comandos.
- ✅ D3 · `despliegue/desplegar-vps.sh`, `.env.ejemplo`, `.gitignore` · publica la galería; simula por defecto.
- ✅ D4 · `02-PENDIENTES.md` · lo que queda, con prioridad.
- 🧪 `pruebas/entradas-raras.test.js` · pruebas nuevas de C1 y de C3 a C9.
- 🔁 Regenerados: `dist/siluetas-ancestrales.js` y `manifiesto.tsv`. Los ejemplos salen iguales.

## ♻️ Menos código repetido (2026-12-24)

- ✏️ `src/ropa/plantillas/formas.js` · `recta`, `arco`, `esquinas` y `rombo` (rutas), y `cinta`, `relieve` y `pieza` (ribetes, sombras y hebillas): las prendas ya no escriben a mano esas rutas ni esos bordes.
- 📐 `src/nucleo/numeros.js` · `interpolar()` sustituye a las dos copias de la interpolación por tabla (`porTabla` y la de `anchoEn`).
- 💪 `src/figura/cuerpo/miembros.js` · brazos y piernas comparten el punto a cierta altura y el contorno.
- ✋ `src/figura/cuerpo/manos.js` · la mano cerrada y la que cuelga salen de `palma()`; los dedos, de `dedo()`.
- 🙋 `src/figura/cuerpo/gestos-brazo.js` · `codoEn()` coloca el codo de diez gestos.
- 🧪 Ningún dibujo cambia. Una prueba nueva, la de `interpolar()`.
