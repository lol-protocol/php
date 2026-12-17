# Fuentes: origen y licencias

Las fuentes que se incrustan en los SVG son de terceros, con licencia libre **SIL Open Font License 1.1 (OFL)**, que
permite usarlas, incrustarlas y redistribuirlas (también las portadas generadas) siempre que se conserve el aviso de
copyright y la licencia. El texto completo de cada una está al lado.

| Familia en el proyecto | Fuente | Autoría | Origen y versión | Licencia |
|---|---|---|---|---|
| `serif` (clásica, tipográfica) | Source Serif 4 | Copyright 2014-2023 Adobe, con el nombre reservado «Source» | `@fontsource-variable/source-serif-4@5.3.1` (npm) | [`LICENCIA-source-serif-4.txt`](LICENCIA-source-serif-4.txt) |
| `sans` (sobria, cartel) | Inter | Copyright 2016 The Inter Project Authors | `@fontsource-variable/inter@5.3.0` (npm) | [`LICENCIA-inter.txt`](LICENCIA-inter.txt) |

Además, los paquetes de contornos `fuentes/cjk/{ja,ko,zh}.json.gz` (solo contornos, para el texto a trazos; no se incrustan fuentes):

| Paquete | Fuente | Origen y versión | Licencia |
|---|---|---|---|
| `ja` | Noto Sans JP, peso 400 | `@fontsource/noto-sans-jp@5.3.2` (npm) | [`LICENCIA-noto-sans-cjk.txt`](LICENCIA-noto-sans-cjk.txt) (OFL 1.1, Google) |
| `ko` | Noto Sans KR, peso 400 | `@fontsource/noto-sans-kr@5.3.2` (npm) | la misma |
| `zh` | Noto Sans SC, peso 400 | `@fontsource/noto-sans-sc@5.3.2` (npm) | la misma |

`herramientas/paquete-cjk.py` los arma: toma de las fuentes solo las letras de cada juego (hiragana, katakana, puntuación y kanji de nivel 1 de JIS X 0208; las sílabas de KS X 1001; los hanzi de nivel 1 de GB2312 que no están en `ja`) y guarda su contorno. Es una modificación en el sentido de la OFL, y vale lo dicho abajo sobre el nombre.

## Qué se les hizo

`herramientas/preparar-fuentes.py` (ver su cabecera) toma las fuentes variables de partida y:

- fija el eje de peso en el peso que usan las plantillas (400 y 700 en Inter, 400 en redonda y cursiva en Source Serif 4);
- las parte en trozos por alfabeto (`basico`, `latin`, `latin-ext`, `vietnamita`, `griego`, `cirilico`…), cada uno en `woff2`;
- extrae el contorno de cada letra a `fuentes/contornos/*.json.gz`, para la salida con el texto a trazos.

Eso es una modificación en el sentido de la OFL. La OFL prohíbe llamar a una versión modificada con un nombre
reservado; aquí el nombre «Source Serif 4» del `@font-face` es solo una etiqueta CSS dentro de cada SVG, y las
fuentes no se publican como una familia instalable. Si algún día se redistribuyen los `woff2` como fuente aparte,
hay que renombrarlos.

## El kerning

`datos/tablas/kerning.json.gz` se calcula con las instancias estáticas de Google Fonts de `@expo-google-fonts/inter@0.4.2` y `@expo-google-fonts/source-serif-4@0.4.2` (las mismas fuentes, con la misma licencia OFL): solo se leen sus tablas de ajuste, no se redistribuyen sus contornos.

## Al añadir una fuente

1. Que su licencia permita incrustarla y redistribuirla (OFL, Apache 2.0…). Una fuente «gratis» no basta.
2. Copiar el texto de la licencia a `fuentes/licencias/LICENCIA-<nombre>.txt`.
3. Añadir una fila a la tabla de arriba con el paquete y la versión de origen.

Una prueba (`pruebas/temas/licencias.php`) falla si alguna familia de `datos/tablas/indice-de-fuentes.json` no tiene su archivo de
licencia o su fila aquí.
