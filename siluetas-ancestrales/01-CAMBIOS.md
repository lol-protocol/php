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

## 🩹 Errores e inconsistencias (2026-12-25)

- 🐛 Un id como `constructor` o `toString` da «desconocido» en vez de un error interno (`src/nucleo/tablas.js`).
- 🐛 Cambiar la pose, la época, los parámetros de una prenda o la lista de colores devueltos ya no altera el catálogo.
- 🐛 `fondo` debe ser `#rrggbb` o `'ninguno'`, y `semilla` un número o un texto: antes se aceptaba cualquier cosa.
- 🐛 `renderizar`, `generarPaleta`, `generarRopaNueva` y `buscarAtuendos` rechazan un nombre de opción mal escrito.
- 🐛 Con ropa nueva, `vestir` ya no deja avisos de prendas superpuestas que no se dibujan.
- 🐛 `--nueva` y `--estilo` funcionan con `--hoja` y `--familia`.
- 🐛 La galería dice por qué no puede dibujar, y los gestos de los dos brazos solo se aplican con la pose casual.
- 🐛 `--compacto` ahorra un 8 % (la ayuda decía 7 %); tipos de `listarRegiones`, `perfilDe` y `distribucionColor` al día.
- 🧩 Módulos nuevos: `generador/persona-vestida.js`, `generador/comprobaciones.js`, `nucleo/tablas.js` y `bin/listados.js`.
- ♻️ Una sola regla de «este año cae en esta época», un solo sorteo de color y una sola forma de leer `vestir`.
- 🧪 `pruebas/tablas-y-opciones.test.js`. Los dibujos no cambian.

## 🧩 Galería en módulos (2026-12-25)

- 🧩 El script de `galeria.html` pasa a `galeria/`: `base`, `listas`, `opciones`, `figura`, `descargas`, `catalogo` e `inicio`.
- 🐛 «Descargar PNG» fallaba siempre: pedía un lienzo de alto 0.
- 🌐 El despliegue publica también `galeria/*.js`, y se puede correr desde cualquier carpeta.
- 🧪 Las pruebas de las páginas leen esos scripts, comprueban su sintaxis y que el despliegue los publique.

## 🗂️ Pruebas por tema (2026-12-25)

- 🧪 `pruebas/` se reparte en `catalogo/`, `generador/`, `figura/`, `dibujo/` y `entrega/`; se corren con `node --test 'pruebas/**/*.test.js'`.

## 👗 Segundos trajes (2026-12-25)

- 👗 Atuendos: ocho más para irlandeses, neerlandeses, escandinavos y griegos, y otros ocho para polacos, ingleses, luxemburgueses y centroamericanos (`datos/catalogo/atuendos/segundos-trajes.js`): pesca, fiesta, domingo e islas. Confianza baja y sin fuente.
- 👗 Ocho más para franceses, fineses, bálticos y ucranianos (domingo y fiesta).
- 👗 Diez más para andaluces, caucásicos, romaníes, moldavos y malteses.

## 🔧 Revisión (2026-12-26)

- 🐛 Sin pedir un año, los trajes con un tinte ya en desuso dejaban siempre el aviso «no existía en el año…», sobre un año que nadie eligió. Ahora solo avisa si se pide el año.
- 🧹 `galeria/listas.js` arma todas las listas con las mismas funciones.
- ✏️ Las constantes de piel de `segundos-trajes.js` se llaman por el tono y no por un pueblo.

## 🔧 Segunda revisión: entradas raras (2026-12-26)

- 🐛 Opciones que no son un objeto (`generarSVG(null)`), `prendas` que no es una lista o trae un hueco: mensaje claro en lugar de un `TypeError`.
- 🐛 `etnia: 5` o `true` se ignoraban en silencio: ahora son un error.
- 🐛 `NaN` e `Infinity` salían como «null» en los errores; el árbol decía «anio no válido» y no comprobaba el rango.
- 🐛 `bin/`: una salida en una carpeta que no existe o una entrada que es una carpeta daban el error crudo de Node.
- ♻️ `mostrar` (texto de un valor en un error), una sola comprobación de opciones y de año, y `bin/archivos.js` para leer y escribir.

## 🔧 Tercera revisión (2026-12-26)

- 🐛 `buscarAtuendos` no comprobaba los valores: `prefijos: 'ab'` reventaba, `regiones: 'roma'` buscaba por trozos de texto y un `sexo` o `region` inexistente daba una lista vacía. Ahora son errores.
- 🐛 `renderizar(null)` y `tintesDelAnio('…')` daban un `TypeError`.
- 📝 `src/index.d.ts`: tipos para `buscarAtuendos`, las funciones de color y `poseAleatoria` (antes `unknown`).
- ♻️ Los gestos del brazo se reparten en `brazo-base.js`, `gestos-juntos.js`, `gestos-cabeza.js` y `gestos-brazo.js`; la validación de la pose pasa a `validar-pose.js`. Los SVG salen idénticos.

## 🔧 Cuarta revisión (2026-12-26)

- 🐛 Galería: tras encadenar unas seis variantes, las 12 miniaturas salían iguales (la semilla perdía precisión).
- 🐛 Galería: escribir `0` en la edad dibujaba una persona de 30 en vez de decir que no vale.
- 🏷️ Nombres: en `cobertura.js`, `cuenta`, `P` y `G` se separan según lo que hacen; en `prendas.html`, `opciones` pasa a `llenarFiltro`.
- ♻️ Sin repetir: `SEXOS`, `LADOS`, la variación de la pose, el año y el SVG a descargar de la galería, y las ayudas de las pruebas.
- 📝 `docs/vista-lateral.md`: cifras de líneas al día.

## 🔧 Quinta revisión (2026-12-26)

- 🐛 Un carácter de control o medio emoji en un título o en un nombre del linaje daba un SVG que no abre (XML no válido); los rótulos acortados ya no parten un emoji.
- 🐛 `linaje: { nombre: '' }` dejaba la figura sin rótulo.
- ♻️ Los tocados se reparten en `tocados-sombreros.js`, `tocados-gorros.js`, `tocados-telas.js` y `tocados-adornos.js`; `tocados.js` los junta. Cada dibujo sale idéntico; en las listas ahora aparecen agrupados por tipo.

## 🔧 Sexta revisión (2026-12-26)

- 🐛 `src/index.d.ts` decía que `Tinte.costo` es un texto (es un número, de 1 a 5) y no declaraba `colorInfo` en las prendas vestidas ni `prenda` en `coloresPrendas`. Una prueba compara ahora esos tipos con los objetos reales.

## 👘 Trajes chimú y tongano (2026-12-26)

- ➕ `chimu-hombre`, `chimu-mujer` (900–1470), `tongano-hombre` y `tongana-mujer` (1850–1960): hasta ahora esos pueblos solo se vestían de moche y de samoano. Son genéricos, con confianza baja, nota y sin `fuente`.
- 🎨 El ta‘ovala toma colores de fibra trenzada (perfil `FIBRA_TRENZADA`), no el color de la tela; también en `samoano-hombre`.

## 🔧 Séptima revisión (2026-12-26)

- 🐛 `bin/generar.js --listar` y `--colores` ignoraban sin avisar las demás opciones (`-o lista.txt` no escribía nada); ahora es un error, como en el resto del programa.

## 🧽 Pulido del despliegue (2026-12-27)

- ✅ C1 · `despliegue/desplegar-vps.sh` · los permisos en el VPS los pone el umask (022): como `root` ya no quedan archivos escribibles por cualquiera.
- ✅ C2 · `despliegue/desplegar-vps.sh` · un `.env` con saltos de Windows ya no falla.
- ✅ C3 · `despliegue/.gitattributes` · el script se baja siempre con saltos de Linux.
- ✅ C4 · `despliegue/desplegar-vps.sh` · el puerto debe estar entre 1 y 65535.
- ✅ D4 · `02-PENDIENTES.md` · se añade lo que quedó sin probar.
