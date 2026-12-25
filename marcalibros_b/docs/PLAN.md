# Marcalibros — plan, decisiones y estado

Documento de traspaso: resume lo acordado en la conversación original para poder continuar desde Claude Code.

## Qué es

**Marcalibros** son marcadores de lectura con diseño propio para Plataforma POS (herramienta de etiquetado NLP sobre textos de Project Gutenberg) y su lector de textos. Este repo contiene el catálogo y el generador que los produce.

## Decisiones tomadas

- **Proporción 1:7, solo vertical (decidido).** 200×1400 px (400×2800 para alta densidad). No habrá versión horizontal. Cada pieza reserva una franja de texto central de 168×420.
- **1000 marcalibros iniciales** = 10 movimientos literarios × 10 autores × 10 variantes.
- **Solo 100 en JPG y 900 en SVG.** Regla actual: la variante 01 de cada autor es JPG, el resto SVG.
- **Generación automática**, no a mano: un generador determinista (misma entrada, misma salida) lee `datos/estaticos/catalogo/taxonomia.yaml`.
- **Estilos conectados con estilos literarios y autores.**
- **Marcalibros de usuario:** los usuarios pueden crear los suyos eligiendo imágenes de la biblioteca o subiendo las propias.
- **Estilo visual:** híbrido. Iconos planos para la interfaz de etiquetado y estética de grabado para el lector y los paisajes.
- Carpeta y rama llevan la palabra "marcalibros".

## Movimientos y autores propuestos

Solo hay 4 autores por movimiento; faltan 6 en cada uno. Fechas, obras y regiones están sin verificar.

| Movimiento | Autores propuestos |
|---|---|
| Romanticismo | Bécquer, Espronceda, Poe, Byron |
| Realismo | Blest Gana, Galdós, Balzac, Dickens |
| Naturalismo | Zola, Pardo Bazán, Maupassant, Blasco Ibáñez |
| Modernismo | Rubén Darío, José Martí, Valle-Inclán, Nervo |
| Vanguardias | Huidobro, Lorca, Apollinaire, Tzara |
| Gótico | Mary Shelley, Bram Stoker, Ann Radcliffe, Le Fanu |
| Barroco | Sor Juana Inés de la Cruz, Quevedo, Góngora, Calderón |
| Clasicismo | Homero, Virgilio, Racine, Garcilaso |
| Simbolismo | Baudelaire, Mallarmé, Rimbaud, Verlaine |
| Realismo mágico | García Márquez, Rulfo, Carpentier, Asturias |

Los nombres de autores se usan solo como metadato e inspiración: sin citas, portadas ni retratos.

## Estado actual

Prototipo de **Romanticismo / Gustavo Adolfo Bécquer**: 10 piezas (1 JPG y 9 SVG). En `taxonomia.yaml` solo existe ese autor.

```
datos/estaticos/catalogo/taxonomia.yaml   fuente de verdad (movimiento → autor → motivos)
salida/svg/             salida del generador (SVG)
salida/jpg/             salida del generador (JPG con grano)
datos/generados/manifest.json    índice generado
salida/revision/        hojas de contacto para revisión humana
generator/nucleo/escena.py       modelo de escena compartido (degradado, círculo, polígono)
generator/nucleo/piezas.py       id de cada pieza y recorrido de la taxonomía
generator/nucleo/archivos.py     escritura atómica y sha256 de archivos
generator/nucleo/rejilla.py      hojas de sprites y filas de una rejilla
generator/plantillas/    paquete: paletas, motivos, adornos, arquetipos y paisaje por movimiento
generator/nucleo/render_svg.py  escena → SVG determinista
generator/nucleo/render_raster.py  escena → imagen (2× supersampling, grano opcional)
generator/qa/           paquete: validaciones, legibilidad del texto, duplicados y hojas de contacto
generator/bin/construir.py       orquestador
```

Generar: `pip install -r generator/requirements.txt` y luego `python generator/bin/construir.py --movimiento romanticismo` (o `--all`).

Verificado:
- El build es determinista (hashes idénticos al regenerar).
- Los 9 SVG renderizan en Chromium (vía Playwright) a 1400×200 exactos, con diferencia media de 0,6 sobre 255 por píxel respecto del renderer raster de respaldo.
- Límites de QA: SVG ≤ 10 KB, JPG ≤ 150 KB, sin referencias externas, sin EXIF.

## Paso 1 hecho (generador 0.2.0)

- **Variedad:** 5 arquetipos de composición (colinas, montañas, llanura, marina, bosque), 8 paletas, desplazamiento aleatorio del horizonte y cielo invertido. Cada autor recorre su propia ordenación de los 40 pares arquetipo×paleta, sin repetir par entre sus 10 variantes.
- **Duplicados bloquean el build:** si una pieza queda casi idéntica a otra del mismo movimiento, se cambia la semilla (hasta 30 reintentos; el nº de reintento queda en el manifest como `intento`). Si no se resuelve, el build falla. Simulación de 100 piezas de un movimiento con autores de motivos idénticos: 17 reintentos, 0 fallos.
- **QA con Chromium:** los SVG se rasterizan con Chromium headless (variable `CHROMIUM` o `/opt/pw-browsers/chromium`) y se comparan con el renderer raster (tolerancia 3/255; hoy 0,5–1,5). Sin Chromium el build falla; ya no hay respaldo silencioso.
- **Tests:** `python -m pytest tests` (determinismo, hashes de referencia, duplicados, pares únicos, archivos del catálogo). Tras un cambio intencional de plantillas: `python tests/catalogo/test_generador.py --actualizar`.
- Pendiente de este paso: fijar la versión de Python en CI y compilación incremental. Hay que ajustar con datos reales la métrica de duplicados cuando haya más autores.

## Paso 2 en curso (generador 0.3.0)

- Taxonomía v0.2: cada variante es una obra/tema del autor (`obras`), con `motivo` de `datos/estaticos/catalogo/motivos.yaml` y `gutenberg: {id, estado}`. `qa.validar_taxonomia` bloquea motivos inexistentes y `verificado` sin id.
- Romanticismo completo en borrador: 10 autores × 10 obras/temas = 100 piezas (10 JPG, 90 SVG), 0 errores de validación y 19 reintentos de semilla por duplicado. Las obras de los 9 autores distintos de Bécquer están escritas de memoria, sin fechas y sin verificar; los 6 autores tras Poe/Byron (Rosalía de Castro, Larra, Hugo, Keats, P. B. Shelley, Wordsworth) son propuesta.
- Hojas de contacto por autor (`salida/revision/hoja-romanticismo-<autor>.jpg`), no una de 100.
- **Vínculo obra→imagen (generador 0.4.0):** cada obra tiene `animo` (datos/estaticos/catalogo/animos.yaml: nocturno, tormentoso, melancólico, crepuscular, auroral, sentimental, pastoral, sublime, otonal) que decide la paleta, y opcionalmente `escena` que fija la composición. La biblioteca de motivos pasó de 4 a 14 (cuervo, cipreses, ruinas, velero, castillo, árbol, catedral, rayo, cruz, estrellas). El QA exige coherencia: luna → ánimo nocturno/tormentoso, rayo → tormentoso, estrellas → nocturno, velero → escena marina. 4 paletas nuevas (12 en total). Los ánimos y motivos de las 100 obras son una asignación mía, sin revisar.
- **Duplicados:** la huella visual pasó de gris a color con rango estirado (las paletas oscuras se confundían) y la asignación arquetipo×paleta evita pares repetidos en el movimiento. Resultado: 0 reintentos de semilla en las 100 piezas.
- **Biblioteca ampliada (taxonomía v0.4):** 40 motivos + «ninguno». Los 26 nuevos incluyen figuras específicas de obra (órgano, fuente, puente, faro, horca, gato, corazón, reloj, ataúd, lápidas, vela, olas, urna, coloso caído, serpiente, espada, corona, barca, arco gótico, hórreo gallego, barricada, rosa, lira, narcisos, hojas, nube). Se asignaron a unas 35 obras (p. ej. órgano → *Maese Pérez*, fuente → *Los ojos verdes*, puente → *La cruz del diablo*, horca → *El reo de muerte*, narcisos → *Vagaba solitario como una nube*). Restricciones nuevas: faro, barca y olas exigen escena marina; narcisos ánimo pastoral; hojas ánimo otonal. Las 100 piezas se usan 41 motivos distintos y siguen en 0 reintentos.
- **Anclaje y escala (generador 0.5):** los motivos se dibujan entre la capa lejana y la cercana, de modo que la cercana tapa su base. El suelo es la capa lejana (colinas, llanura, marina), la cordillera cercana (montañas) o el pie del bosque. Cada motivo tiene factor de escala propio (`ESCALAS`, ×1,2 a ×1,8); olas, narcisos, hojas y río van por delante.
- **Legibilidad (generador 0.6):**
  - *Siluetas:* `paleta_legible` ajusta el color de las siluetas para que lleguen a 3:1 contra el cielo bajo y la capa lejana. En las paletas nocturnas (noche, medianoche, tormenta, tempestad) las siluetas pasan al tono claro. Test: las 12 paletas cumplen.
  - *Miniatura (50×350):* el QA compara la escena con y sin motivo y exige ≥30 píxeles cambiados (miniatura de 50×350); si no, cambia la semilla como con los duplicados. Esto detectó que el río quedaba tapado. `hoja-…` sigue siendo la vista grande y `miniaturas-romanticismo.jpg` la de tamaño real.
  - *Texto encima (generador 0.7):* cada pieza reserva una **franja de texto** de 500×88 px (izquierda, centro o derecha; la elige el generador según dónde queden el sol y el motivo, que nunca la pisan, salvo motivos ambientales más anchos de 700 px como estrellas o golondrinas). Dentro de la franja se mide el contraste (percentil 10) con texto claro y oscuro; si no llega a 4,5:1, se hornea en la propia pieza un **velo translúcido** solo dentro de la franja (opacidad 0,35–0,8, la más suave que lo logre). Manifest: `franja`, `texto_recomendado`, `contraste_texto`, `velo`. Resultado en Romanticismo (vertical): 75 piezas la leen sin velo y 25 con velo.
  - Limitación: el velo es un recuadro de bordes redondeados duros; se nota como «caja» en las paletas medias. Mejora posible: bordes difuminados o ajustar el degradado de la propia escena en esa zona.
- **Variantes claro/oscuro: no hechas.** Falta definir qué son (¿adaptar el marcalibros al tema de la interfaz o recolorearlo?). Lo cubre en parte `texto_recomendado`.
- Limitaciones: en bosque los árboles tapan parte del motivo (la fuente de *Los ojos verdes*); ~25 obras siguen en «ninguno» o con motivo genérico. Sin ilustrar: motivos para los otros 9 movimientos.
- **Ids de Gutenberg: sin verificar.** El entorno bloqueó gutenberg.org y gutendex.com. Cuando haya red: `python generator/bin/verificar_gutenberg.py` genera `salida/revision/gutenberg-candidatos.md` (probado solo con respuesta simulada, no contra la API real).
- Biblioteca de motivos: 4 motivos + `ninguno`; el objetivo (~40) sigue pendiente.

## Mejoras pendientes (de la revisión del plan)

**Prioridad alta**
1. **Variedad insuficiente.** Una simulación de 100 piezas de un movimiento dio 186 de 4.950 pares casi idénticos con el umbral actual (11 con uno más estricto). La métrica es burda, pero indica el riesgo. Causa: 3 paletas × 3–4 motivos sobre la misma composición de colinas. Mejora: más arquetipos de composición, 6 o más paletas por movimiento, ornamentos por capas, y que el detector de duplicados bloquee el build y cambie la semilla en vez de solo avisar.
2. **El vínculo literario es solo metadato.** Propuesta: que cada variante sea una obra o tema del autor (10 por autor), con motivos tomados de una biblioteca compartida (~40) y una gramática visual por movimiento. Los 1000 registros de obras y fechas deben tratarse como borrador a verificar.
3. **Enlace con Gutenberg.** Cada autor y obra debería llevar su id de Gutenberg para que el lector sugiera el marcalibro del texto abierto. Riesgo: Gutenberg solo aloja obras de dominio público, así que los autores del Realismo mágico probablemente no tienen textos allí. No se pudo confirmar (el sitio bloquea la consulta automática): verificar a mano y considerar reemplazar ese movimiento.

**Otras**
- Plan original perdido: marca y logo, iconos de 24×24, ilustraciones de estados vacíos, cabeceras de 1920×1080, previews sociales de 1200×630 y variantes claro y oscuro no están agendados desde el giro a marcalibros. Decidir si son una línea aparte o se descartan.
- Sacar la paleta del código a un `brand-tokens.yaml`: base de marca más un acento por movimiento, con contraste validado para texto encima.
- Dar un rol a los 100 JPG: biblioteca de imágenes para marcalibros de usuario, con mayor resolución (por ejemplo 2800×400) para poder recortar.
- Build: falta la compilación incremental (ya hay hashes en el manifest) y los tests con hashes de referencia. Fijar la versión de Python en CI.
- Git: regenerar 900 SVG por cada ajuste de plantilla ensucia el historial. Recomendación: versionar taxonomía, generador, manifest y unas pocas muestras, y publicar el catálogo completo como artefacto de CI.
- Modelo de datos: separar el diseño del marcalibro (catálogo y recetas de usuario) de la marca guardada en un texto (id del texto, rango de caracteres, etiqueta, id del diseño).
- Subidas de usuario: solo JPG, PNG y WebP; volver a codificar la imagen (no solo quitar EXIF); limitar píxeles (bombas de descompresión); nombres aleatorios; cuota por usuario; moderación; servir como `<img>` desde otro origen; no aceptar SVG subidos.

## Orden propuesto

1. Variedad, bloqueo de duplicados, QA con Chromium y tests, sobre el prototipo.
2. Taxonomía v2 (obras, biblioteca de motivos, ids de Gutenberg) y completar Romanticismo con 10 autores.
3. Resto de los movimientos.
4. Editor de marcalibros de usuario (recetas en JSON: plantilla, imagen, recorte, texto).
5. Línea de marca base.

## Legibilidad del texto sin velos (generador 0.8, octubre)

- Medición previa: con los tonos de texto de marca (crema y azul) 361 de 1000 piezas necesitaban velo; con blanco y casi negro, 240. En 220 de esas 240 el problema era solo que la franja caía en un tono medio uniforme del degradado.
- Cambios: los tonos de texto pasan a `#FFFFFF` / `#111111`; si aun así la franja no llega a 4,5:1, el generador **calma el cielo** en la franja: añade paradas al degradado que lo oscurecen o aclaran (intensidad 0,1–0,6, la menor que baste) con transiciones de 80 px. Solo si eso no basta, velo (hoy ninguna pieza).
- Resultado: 760 piezas se leen tal cual, 240 con el cielo calmado (casi todas a 0,1–0,2) y **0 con velo**. Manifest: `calma_cielo`.

## Primera pasada de correcciones (taxonomía v0.7)

Hecha por Claude sin marcas de la página de revisión (no había ninguna guardada). 38 cambios, solo de datos:
- **Motivos:** 12 obras que estaban en «ninguno» reciben motivo propio (p. ej. *Don Juan* → barca en el mar, por el naufragio; *Los barateros* → navaja/espada; *La máscara de la anarquía* → barricada; *El llano en llamas* → caballo; *Macario* → pozo). Siguen en «ninguno» a propósito 5 paisajes puros (*Himno al sol*, *El mar de hielo del Montanvert*, *Los Pirineos y los Apeninos*, *Los páramos de Yorkshire*, *La excursión*).
- **Ánimo:** *El gato negro* pasa de melancólico a macabro.
- **Títulos que no reconocía con seguridad, sustituidos por obras que sí existen:** Belli (*Luciérnaga* → *Sobre la grama*), Garro (tema → *Isabel convertida en piedra*), Uslar Pietri (*Los visitantes* → *La visita en el tiempo*), Amado (*Tierras del sinfín*, su título habitual), Cambaceres (tema inventado → *La muerte de Andrea*), Gamboa (*El evangelista* → *La venganza de la gleba*), Agustini (*Fiesta* → *Lo inefable*), Gutiérrez Nájera (*Después de la lluvia* → *Mis enlutadas*), Herrera y Reissig (*Sonetos vascos*, *Berceuse blanca*, *La iglesia*), Casal (*Nostalgias*), Girondo (*Nocturno*, *Exvoto*), Marinetti (*Destrucción*), Moréas (*El té en casa de Miranda*), Laforgue (*Las lamentaciones* estaba repetida como *Complaintes* → *Pierrot fumista*), Gracián (tema → *La fuente de los engaños*).
- **Tipos corregidos:** *Apogeo* (poemario), *El taller de las mariposas* (cuento infantil), *Un hogar sólido* y *El árbol* (teatro), *Del natural* (cuentos), *Akëdysséril* (relato), *Y Matarazo no llamó…* (novela).
- El build incremental rehízo 454 piezas y reutilizó 546: la clave de cada pieza incluye las huellas de las anteriores de su movimiento, así que un cambio arrastra a las siguientes.
- Sigue siendo borrador: los títulos sustituidos son los que reconozco con más seguridad, no una verificación con fuentes.

## Página de revisión

- `generator/bin/revision_web.py` genera `salida/revision/web/` a partir de `generator/pagina_revision/` (una hoja de miniaturas por movimiento y la página) y se publica como Artifact: https://claude.ai/artifact/RmfFcDftrNTVdqBG7oTTy9 (privado).
- Permite marcar cada obra y cada autor como «bien» o «corregir» con una nota. Las marcas viven en la base de datos del Artifact (colecciones `revision`, id = id de la pieza, y `autores`, id = `movimiento~autor`) y Claude las lee para aplicar las correcciones a la taxonomía.

## Paso 3 hecho: los 10 movimientos (generador 0.8)

**1000 piezas** (100 JPG y 900 SVG): 10 movimientos × 10 autores × 10 obras o temas. 0 errores de validación y 23 tests. (La legibilidad del texto se rehízo después: ver la sección anterior.)

| Movimiento | Gramática visual (adorno propio) | Paletas nuevas | Motivos nuevos |
|---|---|---|---|
| Romanticismo | paisajes sin adorno | atardecer, noche, niebla… | torre, luna, golondrinas… |
| Gótico | arco ojival que enmarca la parte alta + bandas de niebla | cripta, sangre, luna fría | murciélagos, gárgola, casa encantada, ventana ojival, lobo, encapuchado |
| Realismo mágico | mariposas amarillas | trópico, cobre, polvo, aguamarina | mariposas, flores amarillas, ceiba, casa colonial, volcán, maíz, pececillos de oro, gallo, lluvia, aparecido, alas |
| Realismo | doble filete de grabado | hollín, papel | chimeneas, farola, carruaje, línea de edificios, tren, molino |
| Naturalismo | estratos de tierra al pie | barro, azufre, fango | mina, surcos, trigal, pozo |
| Modernismo | sarmientos art nouveau en los bordes | jade, malva, pavo | cisne, nenúfares, libélula, lirio, pavo real |
| Vanguardias | collage de formas geométricas planas | primarios, rojo y negro, dadá | biplano, torre Eiffel, guitarra cubista, rascacielos, ojo, engranaje |
| Barroco | marco dorado con volutas | oro oscuro, carmesí, azul real | calavera, reloj de arena, concha, laúd, cortinaje, columna salomónica |
| Clasicismo | grecas arriba y abajo | mármol, terracota, laurel, egeo | templo, corona de laurel, caballo, escudo |
| Simbolismo | aureola translúcida alrededor del sol + filamentos de bruma | místico, ámbar, ópalo | esfinge, espejo, mano, creciente, escalera |

- Biblioteca: 93 motivos + «ninguno»; 40 paletas; 25 ánimos (macabro, lúgubre, espectral, onírico, exuberante, seco, urbano, provinciano, crudo, sórdido, exótico, elegíaco, frenético, lúdico, fastuoso, vanitas, sereno, heroico, trágico, místico, decadente, ensueño… además de los anteriores).
- **Todos los autores y obras añadidos en esta tanda son propuesta mía y borrador de memoria: sin fechas y sin verificar.** Los autores de los 7 movimientos nuevos distintos de los 4 del plan original (que sí lo eran) los elegí yo para completar 10. Revisar sobre todo los títulos de autores menos conocidos o vivos (Belli, Garro, Uslar Pietri, Amado, Cambaceres, Gamboa) y los poemarios de Delmira Agustini, Gutiérrez Nájera y Herrera y Reissig.
- Dos cambios de motor: el renderer raster ya no engorda un píxel los filetes finos (diferencia con Chromium del Barroco pasó de 3,3 a 1,9) y el QA del peso SVG detectó trigal y lluvia demasiado pesados (>10 KB), que se aligeraron.
- Gutenberg: todo sigue `sin_verificar`. Realismo mágico y varios autores modernos/vanguardistas (Allende, Esquivel, Belli, Maiakovski…) serán previsiblemente `no_disponible`; Clasicismo (Homero, Virgilio, Sófocles…) y Gótico probablemente sí estén, en traducciones.
- Tiempo: construir las 1000 piezas desde cero tarda unos 17 minutos; cualquier cambio de código invalida toda la caché (la clave incluye el hash del generador), un cambio de taxonomía solo rehace las piezas afectadas.
- Limitaciones: las siluetas (alas, lobo, gárgola, esfinge, mano) son simples; 361 piezas con velo es mucho (36 %), sobre todo en paletas saturadas de las Vanguardias; hay muchas obras con motivo genérico o «ninguno».

## Decisiones tomadas en la última ronda

- **Orientación:** solo vertical (200×1400). El generador 0.8 rehízo la composición: cielo en el tercio superior, paisaje en el inferior, franja de texto en el centro. Las piezas horizontales anteriores desaparecen.
- **Catálogo:** artefacto de CI, no git. `.gitignore` excluye `salida/svg|jpg|revision`; el workflow `.github/workflows/marcalibros-b.yml` (en la raíz del repo, con la misma convención que los otros) genera el catálogo completo con Python 3.13 y Chromium, ejecuta los tests y sube `marcalibros-catalogo` (30 días). En git quedan manifest y `datos/generados/muestras/`. **El workflow no se ha podido ejecutar desde esta sesión**: hay que lanzarlo una vez (workflow_dispatch) y vigilar que los hashes de referencia coincidan entre máquinas (el seno y coseno de libm podrían diferir en la última cifra).
- **Realismo mágico: se mantiene** (es un movimiento real e importante). Gutenberg solo aloja obras de dominio público y los autores previstos (García Márquez, Rulfo, Carpentier, Asturias) están bajo derechos de autor en la mayoría de países, así que sus obras serán `gutenberg.estado: no_disponible` una vez comprobado (estado nuevo; hoy todo es `sin_verificar`). Consecuencia: el lector no podrá sugerir marcalibro automáticamente para esos textos; el usuario lo elegirá a mano. Los nombres se usan solo como metadato: sin citas, portadas ni retratos.

## Frases horneadas (hecho, generador 0.9)

- 453 de las 1000 piezas llevan una frase dibujada en la franja de texto, con su autoría debajo («— Autor»); el reparto es al azar pero reproducible (se deriva del id de la pieza). Ninguna del Realismo mágico (ver abajo).
- **Texto como vectores:** los glifos se convierten en contornos (Liberation Serif Cursiva, licencia OFL, copiada en `datos/estaticos/fuentes/` con su licencia) y el SVG los define una vez y los reutiliza con `<use>`; el renderer raster rellena los mismos contornos. No depende de las fuentes del visor. Chromium y el renderer raster difieren 1,0/255 de media.
- **Catálogo de frases:** `datos/estaticos/catalogo/frases.yaml`, 86 frases breves de autores fallecidos antes de 1956 (dominio público), en su idioma original: 14 de Romanticismo, 8 de Gótico, 5 de Realismo, 2 de Naturalismo, 8 de Modernismo, 8 de Vanguardias, 14 de Barroco, 14 de Clasicismo y 13 de Simbolismo. El QA exige que el autor haya muerto antes de 1956 y que la fuente tenga todos los caracteres, y los tests comprueban que cada frase cabe en la franja.
- **Todas las frases están escritas de memoria y sin verificar** (texto exacto, obra y atribución). Hay que verificarlas antes de usarlas fuera del catálogo.
- **Realismo mágico no tiene frases:** sus autores (García Márquez, Rulfo, Carpentier, Asturias, Allende, Esquivel, Garro, Uslar Pietri, Amado, Belli) tienen derechos vigentes. **Naturalismo** solo tiene dos frases propias (Zola) y reutiliza las de Realismo (`usa_tambien`). Decisión pendiente: ¿las 100 piezas del Realismo mágico se quedan sin frase, o toman prestadas las de Modernismo (autores hispanos en dominio público)?
- Peso: SVG con frase hasta 17,8 KB; el límite de QA pasa de 10 a 20 KB. La fuente va a 15 px, legible a tamaño real (200×1400) pero no en miniatura de 50×350.
- La página de revisión muestra la frase de cada pieza.

## Decisiones de octubre (cuestionario)

- **Texto del marcalibros:** cada pieza sirve para cualquier libro. El generador **hornea** la frase en la franja de unas **500 de las 1000 piezas** (elección al azar reproducible); el resto queda con la franja libre.
- **Frases:** citas breves de autores **en dominio público**, en su **idioma original**, con autoría. Para cada pieza la frase sale de cualquier autor de dominio público **de su movimiento** (así las piezas de autores con derechos, como García Márquez, también pueden llevarla). Se escriben de memoria y quedan marcadas para verificar; nunca de autores con derechos.
- **Obra y autor de cada pieza:** siguen como inspiración (motivo, ánimo, escena) y metadato (el lector puede sugerir la pieza al abrir ese texto), pero no se muestran en el marcalibros.
- **Variantes claro/oscuro:** no hacen falta; el marcalibros es una imagen y el tono de texto ya está calculado por pieza.
- **Línea de marca:** se hace **ya**, en paralelo. Logo de Plataforma POS y variante Marcalibros. Dirección: el símbolo de Marcalibros es una **tira vertical 1:7 con un paisaje mínimo**; el de Plataforma POS, la misma tira con un libro abierto o una etiqueta. Incluye iconos 24×24, estados vacíos, cabeceras 1920×1080 y previews sociales 1200×630.
- **Siguiente trabajo (todo):** frases horneadas, línea de marca, editor de marcalibros de usuario, modelo de datos del lector (diseño separado de la marca en el texto), versiones de alta densidad 400×2800 y pulido de siluetas.

## Orden propuesto para lo que queda

1. Frases horneadas (cambia las piezas: mejor antes de la alta densidad).
2. Línea de marca: logo y símbolo, luego iconos, estados vacíos, cabeceras y previews.
3. Pulido de siluetas.
4. Alta densidad 400×2800.
5. Modelo de datos del lector.
6. Editor de marcalibros de usuario y subidas seguras.

## Decisiones abiertas

- Autores definitivos: los 6 por movimiento añadidos para completar 10 son propuesta de Claude (revisables en la página de revisión).
- Gutenberg: verificar ids cuando la sesión tenga acceso a gutenberg.org y gutendex.com.


## Línea de marca (hecha, primera versión)

`python generator/bin/marca.py [--png]` genera `marca/` (todo versionado, pesa poco):
- `brand-tokens.yaml`: tinta, papel, acento y un acento por movimiento sacado de su paleta, con contraste ≥4,5 sobre papel (validado en tests).
- `logos/`: símbolo de Marcalibros (tira 1:7 con paisaje), símbolo de Plataforma POS (libro abierto con la tira como cinta del lomo) y lockups horizontales claro/oscuro; cada uno nombra a los dos.
- `iconos/`: 15 iconos 24×24 de trazo (`currentColor`, 1,5 px) más `sprite.svg`.
- `estados-vacios/`: biblioteca vacía, sin resultados, sin conexión, sin marcas (480×320).
- `cabeceras/`: inicio, biblioteca, lector, editor (1920×1080, sin texto).
- `previews/`: marcalibros, plataforma-pos, lector (1200×630, SVG y PNG con Chromium).
Texto como vectores con el paquete `texto/` (Liberation Serif Italic). Tests en `tests/identidad_marca/test_marca.py`.
Pendiente de revisión del usuario: ajustar paisaje del símbolo, tipografía del logo y paletas de cabeceras.


## Pulido de siluetas (hecho)
Rediseñadas alas (siete plumas de punta redondeada), lobo (sentado, aullando, cola caída), gárgola (alas plegadas, cuernos, hocico), esfinge (nemes, zarpas, grupa) y mano (dedos de punta redonda y pulgar). Ayudas nuevas en `scene.py`: `bezier`, `suave` (Catmull-Rom) y `mover`. Build completo: 1000 piezas, 0 errores; 33 tests pasan; hashes de referencia regenerados.

## Alta densidad 400×2800 (hecho)
Los 100 JPG se generan también a 400×2800 en `salida/jpg2x/` (misma escena, `a_imagen(esc, 2)`, grano incluido; ~160 KB, límite 600 KB). El manifest lleva `archivo_2x`, `sha256_2x`, `ancho_2x`, `alto_2x` solo en las piezas JPG. Los SVG son vectoriales: se escalan sin versión aparte. La salida a 1× no cambió (hashes de referencia idénticos). CI: `jpg2x` va en la caché y en el artefacto.

## Modelo de datos del lector (hecho)
`datos/` (JSON Schema 2020-12) y paquete `generator/modelo/` (validación con `jsonschema`, dependencia de desarrollo). Tests: `tests/editor_web/test_disenos.py`, `test_sugerencias.py` y `test_prellenado.py`.
- **Diseño** (`diseno.schema.json`): `cat:<id de pieza>` (referencia al manifest, con `sha256` opcional) o `usr:<uuid>` (receta declarativa: fondo = plantilla | generado | imagen subida con recorte 1:7, y texto opcional; propietario, visibilidad privado/compartido; compartido exige moderación aprobada). Nunca guarda SVG, HTML ni URLs: las imágenes son ids de archivos ya recodificados.
- **Marca** (`marca.schema.json`): usuario, texto (`gutenberg`|`subido`, id, huella sha256 del texto normalizado), rango en puntos de código (`inicio`/`fin`, `inicio = fin` para un punto) con ancla de contexto opcional para recolocar si cambia la edición, etiqueta (texto plano ≤80) y `diseno` (solo el id). Cambiar o borrar un diseño no toca las marcas.
- `sugerencias_por_gutenberg(manifest)`: id de Gutenberg → diseños sugeribles; solo cuenta `verificado`. Hoy devuelve vacío porque ningún id está verificado.
- Decisiones por defecto (revisables): posiciones en puntos de código del texto normalizado (NFC, `\n`); una marca tiene un único diseño; los diseños de usuario no se editan, se crea uno nuevo (versionado simple).
- Siguiente: editor de marcalibros de usuario y subidas seguras (renderizado de recetas en el servidor, recodificación, cuotas, moderación).

## Editor de usuario y subidas seguras (hecho: lado servidor)
paquete `generator/editor/` (tests en `tests/editor_web/test_subidas.py`, `test_almacen_subidas.py` y `test_recetas.py`). No hay interfaz ni servidor HTTP en este repo: es la lógica que el servidor debe llamar.
- **Subidas** (`recodificar`, `AlmacenSubidas`): solo JPG, PNG y WebP, detectados por firma del contenido (no por nombre ni tipo declarado); ≤5 MB, ≤24 MP y ≤8000 px por lado, comprobados antes de decodificar; mínimo 50×350; sin animación; aplica orientación EXIF y descarta todo metadato; PNG con transparencia se aplana sobre blanco; **siempre se recodifica a JPEG** (máx. 4000 px) y no se guarda el original. SVG, GIF, PDF y demás se rechazan. Nombre aleatorio (`secrets.token_hex(16)`), nunca derivado del original; las rutas solo se componen con ids hexadecimales de 32 caracteres y se comprueba el propietario.
- **Cuotas por usuario:** 50 imágenes y 100 MB (constantes `CUOTA_*`, ajustables).
- **Recetas** (`renderizar_receta`): fondo `plantilla` (reconstruye el paisaje de una pieza del manifest con su semilla), `generado` (paleta, arquetipo, motivo y semilla del catálogo; usa los adornos de Romanticismo) o `imagen` (recorte 1:7 reescalado a 200×1400 o 400×2800). El texto usa la fuente vectorial de las frases y su tono se elige/valida a ≥4,5:1; si la imagen no lo permite, se añade un velo del color contrario en la franja. Todo valor desconocido (paleta, arquetipo, motivo, pieza, recorte fuera de la imagen o no 1:7) lanza `ErrorEditor`.
- **Servirlas (responsabilidad del servidor, anotado en el docstring):** otro origen sin cookies, solo como `<img>`, `Content-Type: image/jpeg`, `X-Content-Type-Options: nosniff`.
- **Moderación:** el modelo ya exige `moderacion: aprobado` para `visibilidad: compartido`; la cola de revisión humana y el motor de reglas (texto de la frase, imagen) quedan para cuando exista el servidor. Los diseños privados no necesitan moderación.
- **Pendiente:** interfaz del editor (vista previa en vivo con `renderizar_receta`), HTTP, borrado en cascada (si se borra una imagen, avisar de los diseños que la usan), moderación de contenido de imagen.

### Revisión de código del editor y el modelo (corregida)
Hallazgos tratados: fotos de móvil MPO ya se aceptan (primera imagen); si ningún tono ni velo llega a 4,5:1 el render lanza `ErrorEditor` en vez de pintar texto ilegible; `usuario` es obligatorio en `ruta` y `renderizar_receta` (no hay lectura sin comprobar propietario); índice de subidas con bloqueo `flock` y escritura atómica (cuota a prueba de subidas simultáneas); el id del diseño debe corresponder a su origen y a su pieza siempre (también sin `piezas`), así no se puede suplantar un `cat:`; los recortes se miden sobre la imagen guardada (`AlmacenSubidas.dimensiones`); el texto usa la franja de la escena (`esc.franja`) con la fija como respaldo, se centra bien sin autor y se rechaza si no cabe; PNG de 16 bits se normaliza; se quitó el `MAX_IMAGE_PIXELS` global. No se tocó el generador del catálogo: la caché sigue válida.


## Decisiones de octubre (2.ª ronda)
- **Realismo mágico:** 14 frases originales breves (`original: true`, autor «Marcalibros», estado `original`); no citan a ningún autor real. 60 de sus 100 piezas llevan frase; en total, 513 de 1000. Sustituye a la decisión pendiente de «sin frase o prestadas».
- **Gutenberg:** se amplía la red del entorno (el usuario debe permitir `gutenberg.org` y `gutendex.com`) y se ejecuta `verificar_gutenberg.py`. Pendiente de que se cambie la configuración.
- **CI:** se probará abriendo un PR (pendiente de que el usuario lo pida expresamente).
- **Contenido de memoria:** revisión solo de lo dudoso: ver `docs/REVISION-DUDAS.md`.

## Gutenberg a mano (hecho, a la espera de que se rellene)
Sin red desde el entorno, la verificación la hace una persona: `python generator/bin/gutenberg_manual.py lista` escribe `datos/estaticos/revision/REVISION-GUTENBERG.csv` (100 filas de autor y 1000 de obra, con enlace de búsqueda a gutenberg.org); se rellenan `estado` (`verificado` | `no_disponible`) e `id`; `python generator/bin/gutenberg_manual.py aplicar REVISION-GUTENBERG.csv` valida las filas y edita solo esos bloques de `taxonomia.yaml`. Después reconstruir (`construir.py --all`). Probable `no_disponible`: los autores del Realismo mágico.

## Interfaz del editor (hecha, prototipo)
`editor/index.html`: página estática (sin servidor) que carga sus datos de `datos/generados/editor-datos.js`; hasta #1006 era un solo archivo y se publicó también como Artifact (https://claude.ai/artifact/Y7pFRFCB5RY94vSxyC4nck): para publicarla así hay que usar la copia autocontenida de `editor_datos.py --empaquetar`. Fondo «paisaje generado» (12 paletas del catálogo, composición, motivo, semilla; vista aproximada en JS) o «tu imagen» (recorte 1:7 con zoom y posición, sin salir del navegador; valida tipo, 5 MB y 24 MP). Texto con elección automática del tono y velo hasta 4,5:1, como `editor.py`; miniatura 50×350. Genera el documento de diseño `usr:` y lo valida (frase 1–200, autoría ≤60, recorte 1:7, semilla 0–4294967295); el `id` de imagen es un marcador de posición. No sube nada y no tiene servidor: la receta se copia. Pendiente: pestaña «plantilla del catálogo» (necesita el manifest), vista exacta con el motor del servidor y envío real.

## Frases originales sin firma (hecho)
Las 14 frases originales del Realismo mágico se dibujan sin «— Marcalibros»: solo la frase, centrada. `texto.componer` omite el bloque de autoría si `autor` está vacío; el manifest lleva `frase.firmada` (false en las originales). Hashes de referencia regenerados.

## Otro enfoque para Gutenberg: reconocer al autor por los metadatos (hecho)
Verificar a mano 1000 ids de obra bloquea el lector. `modelo.sugerencias_por_metadatos(libro, taxonomia)` no necesita ids: recibe los metadatos del libro abierto (título, autores con años, como los da Gutendex) y reconoce al autor del catálogo por nombre (sin tildes, «Apellido, Nombre» o al revés, Virgil ~ Virgilio) y por años de vida (a. C. incluidos). Devuelve sus diseños, con primero los que se parecen al título. Si el nombre es una sola palabra y no hay años que comparar, no sugiere nada (evita falsos positivos). El flujo de ids verificados (`gutenberg_manual.py`) sigue sirviendo para el vínculo exacto obra→texto. Cubierto por tests con registros simulados; falta probarlo con la API real cuando haya red.

## Revisión de errores y DRY (hecha)
Nueve mejoras, sin cambiar ni una pieza del catálogo (las 1000 salen byte a byte iguales, incluidos los JPG a 400×2800):
1. **Caché:** `hash_generador()` solo mira `MODULOS_DE_RENDER` (build, color, plantillas —un paquete: se hashean todos sus archivos—, qa, render_*, scene, texto…) más fuentes y yaml. Cambiar editor, modelo, marca, revisión o Gutenberg ya no rehace las 1000 piezas. La clave de caché de la CI usa los mismos archivos. `tests/catalogo/test_hash_cache.py` comprueba que la lista cubre todo lo que importa `construir.py`.
2. **Versiones:** `tests/catalogo/test_versiones.py` falla con un mensaje claro si Pillow, numpy, PyYAML o fonttools instalados no son los fijados en `requirements.txt` (de ellos depende qué semilla sale). No se ignora a dependabot: la CI ya detecta si una subida cambia los hashes (la de fonttools del PR #351 pasó).
3. **Sugerencias por obra:** `datos/estaticos/catalogo/titulos-originales.yaml` (67 obras de Poe, Byron, M. Shelley, Stoker, Dickens, Zola, Baudelaire, Homero y Virgilio; de memoria, sin verificar) permite reconocer «The Raven» como «El cuervo». Una sola regla de coincidencia (≥60 % de las palabras) y los temas «de» una obra heredan sus títulos.
4. **Windows:** `editor.py` ya no importa `fcntl` a ciegas: usa `msvcrt` o, sin ninguno, un candado entre hilos.
5. **Página del editor:** `generator/bin/editor_datos.py` escribe en `datos/generados/editor-datos.js` (`window.DATOS_EDITOR`) las paletas (las «legibles», como las dibuja el catálogo), la franja, los tonos, el contraste, los límites y el catálogo de plantillas, y `editor/index.html` lo enlaza con `<script src="../datos/generados/editor-datos.js">`; `--comprobar` verifica el `.js` y el enlace, y una prueba lo exige. Antes esos datos (~20.000 líneas) iban incrustados en la página entre `DATOS:inicio` y `DATOS:fin`; `index.html` quedó en ~500 líneas.
6. **Color:** `generator/nucleo/color.py` (rgb, luminancia, razón de contraste, mezcla) sustituye a cuatro copias.
7. **Medidas:** la franja de texto y la celda de revisión se definen solo en `scene.py`.
8. **Gutenberg:** `verificar_gutenberg.py` reutiliza `modelo` (descarta resultados de otros autores y marca las obras que coinciden).
9. **Pruebas rápidas:** `pytest -m "not lento"` (~45 s); la CI corre todo.
Pendiente de la sugerencia 2: decidir los reintentos de semilla con rasgos vectoriales en vez de píxeles (cambio grande, regenera el catálogo).

## Decisiones de semilla por muestreo (hecho, versión 0.9.0)
Qué semilla sale en cada pieza (parecido a otra, motivo visible en miniatura, texto legible) se decidía con píxeles de Pillow, y cualquier cambio de Pillow o numpy podía cambiarla. Ahora lo decide `generator/nucleo/muestreo.py`, que calcula el color de la escena en puntos concretos (degradado con paradas, círculos, polígonos par-impar y velos) sin importar Pillow:
- `muestreo.huella(esc)` (8×56, 5×5 muestras por celda), `muestreo.pixeles_de_motivo(esc, sin, umbral)` (rejilla 50×350) y `muestreo.franja_colores(esc)` (para el contraste del texto y la calma del cielo).
- Los colores muestreados coinciden con el raster (test: diferencia media < 4/255 y >97 % de los puntos a menos de 30); los umbrales no se tocaron. Resultado: 121 piezas con reintentos (antes 83), máximo 12 de 30, 0 problemas, 765 piezas con texto tal cual y 235 con cielo calmado (antes 767/233), 0 velos.
- La selección de las 1000 piezas tarda unos 15 s (antes, minutos): los tests pasan de ~3 min a ~1 min.
- Los hashes de referencia de los JPG ya no son de píxeles sino de la geometría de la escena (primitivas, semilla y grano): no dependen de Pillow. Con esto, Pillow y numpy solo afectan a los bytes de los JPG; fonttools sigue afectando a los SVG con texto.
- `qa.pixeles_de_motivo` (comparaba imágenes ya dibujadas) quedó sin uso; está en `_Garbage/`.
- Como cambia la elección, las 1000 piezas se regeneraron: mismas obras, paletas y composiciones asignadas, otras semillas en 46 piezas y las que dependen de ellas dentro de su movimiento.

## Pestaña de plantillas en el editor (hecha)
`editor/index.html` tiene ahora tres fondos: paisaje generado, **plantilla del catálogo** y tu imagen. La plantilla es el paisaje de una pieza (sin su frase), que el servidor reconstruye con `editor.renderizar_receta` (`fondo: {tipo: "plantilla", pieza: <id>}`):
- Datos en la página: las 1000 piezas (autor, obra, paleta, composición, motivo) y las paletas del catálogo, escritos por `generator/bin/editor_datos.py` (`--comprobar` los verifica). Filtro por movimiento y autor, búsqueda por obra y «Ver más» de 60 en 60.
- Vista exacta: `python generator/bin/editor_datos.py --sprites` escribe por movimiento `editor/plantillas/<movimiento>.jpg` (miniaturas 80×560, 20 por fila, para la rejilla) y `<movimiento>.json` (las escenas en vectores: degradado, círculos, polígonos y velos, ~300 KB por movimiento), con el mismo fondo que la receta. La página dibuja el vector (nítido y exacto, lo pide con `fetch` la primera vez); un test comprueba que el vector dibuja lo mismo que la receta. No se versionan (`.gitignore`); la CI los genera y los sube en el artefacto. Sin sprites, o si la página se abre como archivo (el lienzo queda «manchado»), usa una vista aproximada con el dibujo del editor (solo luna, cipreses y árbol) y lo avisa.
- El tono y el velo del texto se calculan sobre la miniatura, como con las demás fondos.
- Orden de vistas: vector (exacto) → sprite (exacto, borroso al ampliar) → aproximada del editor (solo luna, cipreses y árbol), que ahora solo sale si la página se abre como archivo o sin los archivos generados.

## Moderación y borrado de imágenes en cascada (hecho)
paquete `generator/moderacion/` (reglas en `datos/estaticos/catalogo/moderacion.yaml`) y `generator/modelo/almacen.py` (JSON atómico con bloqueo por archivo, reentrante, que ahora usa también `AlmacenSubidas`). Tests: `tests/test_moderacion.py`.
- **Flujo:** un diseño nace `privado`. `pedir_publicacion` aplica las reglas (`evaluar`): *duras* (enlace, correo, teléfono, suplantación de «Marcalibros»/«Plataforma POS», palabras bloqueadas) lo rechazan con los motivos; *blandas* (todo en mayúsculas, caracteres repetidos, imagen propia o lo que devuelva un clasificador opcional) lo mandan a la cola de revisión humana (`cola`, `aprobar`, `rechazar` con motivo); sin banderas y sin imagen propia se aprueba solo. Solo `aprobar` deja un diseño `compartido`; rechazar lo devuelve a `privado`.
- **Esquema:** `moderacion_motivo` y `revisado` (solo diseños de usuario); un diseño rechazado es privado y lleva motivo.
- **Cascada:** `usos_de_imagen` lista los diseños que usan una imagen; `borrar_imagen` avisa de cuáles (y cuántos están compartidos) y no borra; con `forzar` los borra también. Las marcas no se tocan: `resolver_diseno` devuelve el diseño, la pieza del catálogo o `None` si se borró.
- La lista de palabras bloqueadas está vacía a propósito: al haber servidor, integrar `defamatory-content-review/` en vez de mantener otra lista.
- Corregido al probar: un correo contaba también como enlace, y «Yo» como autoría disimulaba una frase en mayúsculas.

## Gutenberg: prellenado listo para una sesión con red (hecho)
`python generator/bin/verificar_gutenberg.py --csv` (necesita gutendex.com) escribe `salida/revision/gutenberg-prellenado.csv` con lo que Gutendex permite afirmar, listo para `gutenberg_manual.py aplicar`:
- obra: `verificado` con el id del libro si autor (nombre y años) y título (español u original) coinciden con una sola edición, o con varias del mismo título (se toma la más descargada); con títulos distintos queda en blanco y la nota dice `ambiguo`;
- tema «de» otra obra: hereda el id de la obra base si esta quedó verificada (`modelo.obra_base`; «Frankenstein» → «Frankenstein o el moderno Prometeo»);
- autor sin libros y muerto después de 1955: `no_disponible` (Realismo mágico); Gutendex no da ids de autor, así que los demás quedan en blanco.
La columna `nota` dice de dónde sale cada fila. Probado solo con respuestas simuladas. Pasos en una sesión con red: ejecutar el prellenado, mirar el CSV, aplicarlo y reconstruir (`construir.py --all`).

## Ampliación del catálogo: decisiones y fases (en curso)
Decidido con el usuario: ampliar movimientos, géneros (como eje), autores por movimiento e idiomas/literaturas, hasta ~2000 piezas; escrituras no latinas con fuentes libres (Noto, OFL); contenido nuevo **solo del canon, obras muy conocidas y seguras** (de memoria, marcado borrador, sin verificar).
- **Fase 1 (hecha): géneros como eje.** `datos/estaticos/catalogo/generos.yaml` agrupa los ~60 `tipo` en cinco géneros (poesía, épica, narrativa, teatro, ensayo y no ficción); `modelo.genero_de_obra` los deriva (un tema hereda el de su obra base; `temas_de_colecciones` y `temas_sueltos` cubren los que no tienen). Una prueba falla si una obra tiene un `tipo` sin género. El editor filtra las plantillas por género. No cambia el generador ni las piezas.
- **Fase 2: +5 autores por movimiento** (+500 piezas) de literaturas hoy poco presentes (italiana, rusa, alemana, polaca, portuguesa, nórdica…), con sus obras, motivos y ánimos.
- **Fase 3: escrituras no latinas.** Fuentes Noto (subconjunto de glifos, OFL) para CJK, árabe/persa y devanagari; el árabe, el persa y el hindi necesitan *shaping* (formas contextuales y ligaduras), así que `texto.py` usaría HarfBuzz solo para esas escrituras y no cambiaría las piezas latinas. **Hecha:** `datos/estaticos/catalogo/escrituras.yaml` declara fuente, sentido y corte por idioma (ja, zh, ar/fa, hi) y una muestra de dominio público por escritura; `generator/bin/subconjuntos.py` rehace los subconjuntos de `datos/estaticos/fuentes/` (10–40 KB, licencia en `LICENCIA-Noto-OFL.txt`) desde las fuentes completas y las frases; `texto.py` identifica cada glifo con una clave (el carácter en latín, `(fuente, glifo)` en las demás), compone con `uharfbuzz` (fijado en `requirements.txt`) y `componer(..., idioma=)`; la autoría sigue en la fuente latina. Las piezas latinas no cambian (hashes de referencia intactos). Aún no hay frases en estos idiomas: llegan con los movimientos de la fase 4.
- **Fase 4: +5 movimientos** (+500 piezas). **Hecha:** Renacimiento, Ilustración, Expresionismo, Surrealismo y Literaturas de Oriente, con 10 autores × 10 obras cada uno (de memoria, `sin_verificar`; lista en `REVISION-DUDAS.md`, sección 7). Código en `generator/plantillas/` (16 paletas, 17 motivos nuevos —cúpula, compás, hombre de Vitruvio, globo, balanza, telescopio, grito, casas torcidas, reloj blando, puerta, sombrero hongo, pagoda, grulla, farolillo, bambú, minarete y torii— y un adorno por movimiento), 14 ánimos nuevos en `animos.yaml`, tipos `capítulo` y `cuartetas` en `generos.yaml`. Frases: 10 del Renacimiento, 7 de la Ilustración, 7 del Expresionismo, 10 originales sin firma del Surrealismo (sus autores tienen derechos vigentes, como en Realismo mágico) y 11 de Oriente en japonés, chino, árabe, persa, hindi e inglés; los subconjuntos Noto se rehicieron con ellas. Los motivos con requisitos (`luna`, `estrellas`, `rayo`, `velero`…) llevan el ánimo o la escena que piden. Total: 10 movimientos × 15 autores + 5 movimientos × 10 autores, todos con 10 obras = **2000 piezas**.
- Cada fase es un PR aparte; el catálogo solo se regenera en las fases 2 y 4.

### Fase 2 hecha: +50 autores, +500 obras (1500 piezas, 150 autores)
Cinco autores nuevos por movimiento (lista en `REVISION-DUDAS.md`, sección 6), con 10 obras cada uno (motivo, ánimo, escena y tipo; los temas «de» heredan género), 33 frases nuevas y los tipos `fábula` y `sermón` en `generos.yaml`. Selección: 0 problemas, máximo 12 reintentos; 1119 piezas con texto tal cual y 381 con cielo calmado, 0 velos. Se evitó el motivo `nenufar` (demasiado pequeño en miniatura: 12-16 px). 113 tests pasan. `REVISION-GUTENBERG.csv` se regeneró (1500 obras, 150 autores). Pendiente para las demás fases: el README raíz sigue diciendo «1000 piezas» (se cambia en un PR aparte al terminar la fase 4); el catálogo se compone ahora de 10 movimientos × 15 autores × 10 obras.

## Región y lengua como eje
Tras la fase 4 se añade el eje «región / lengua» (sugerencia aceptada en la ampliación del catálogo). `datos/estaticos/catalogo/regiones.yaml` agrupa las 38 regiones de los autores en 6 zonas (Europa, América Latina, Norteamérica, Antigüedad clásica, Asia, Oriente Medio) y da la lengua en que escribe cada autor: la de su región, salvo `lengua_por_autor` (Rushdie en inglés, Tagore en bengalí, Tzara en francés, Erasmo en latín). `generator/nucleo/regiones.py` (solo PyYAML) lo resuelve y `construir.py` pone `zona` y `lengua` en cada entrada del manifest; el editor tiene dos filtros nuevos («Región» y «Lengua») junto a movimiento, género y autor. Una prueba (`tests/catalogo/test_regiones.py`) falla si un autor queda sin zona o sin lengua, si una región está en dos zonas o si `regiones.yaml` lista una que nadie usa. Como `construir.py` es módulo de render, el cambio rehízo el catálogo entero (las piezas salen idénticas; solo cambia el manifest).

## Ajustes tras la revisión de la fase 4
- Frases de Oriente: solo quedan las de Bashō, Li Bai, Du Fu y Tagore (se retiraron las de Genji, Lu Xun, Al-Mutanabbi, Rumi y Kabir, no verificadas). Las fuentes árabe y devanagari y su composición se conservan.
- El CJK (japonés y chino) se dibuja a 17 px (`tam` en `datos/estaticos/catalogo/escrituras.yaml`); el resto, a 15.
- Editor: la lista de autores se acota también por región y lengua, y arranca con todos los autores (antes quedaba vacía hasta elegir un movimiento). Prueba de navegador en `tests/catalogo/test_regiones.py`.
- Sprites del editor: `editor/plantillas/` estaba versionado por error desde #510 (20 archivos, 5 MB, ya desfasados: 10 movimientos de 100 piezas), contra lo que dice la sección «Pestaña de plantillas». Se dejan de versionar (`git rm --cached` y entrada en `.gitignore`); la CI los genera.

## Build en paralelo (CI)
El check del catálogo llegó a tardar 21–30 min (casi todo, el build de las 2000 piezas). En vez de partirlo en varios jobs (habría que unir artefactos, manifest y caché, y el ahorro sería pequeño frente al arranque de cada job), `generator/bin/construir_paralelo.py` lanza un `construir.py --movimiento <id>` por movimiento, tantos a la vez como núcleos. Cada movimiento es independiente (semillas y duplicados no cruzan movimientos); el manifest y la caché, los únicos archivos compartidos, se escriben bajo un bloqueo (`construccion.cache.bloqueo_de_cache`, un archivo con `O_EXCL`; `guardar_cache_mezclando` relee y conserva lo ajeno). Comprobado: con `--forzar` salen los mismos bytes que en serie (SVG, JPG, JPG 2x y manifest). `construir.py --all` sigue valiendo y es lo que usan los tests. Pruebas: `tests/catalogo/test_paralelo.py`.

## Cierre de la etapa de ampliación (estado y pendientes)

**Hecho y fusionado** (todo en `master`, CI en verde): catálogo de **2000 piezas** (15 movimientos, 200 autores, 2000 obras) con géneros y región/lengua como ejes; escrituras no latinas (japonés, chino, árabe, persa, hindi) con fuentes Noto en subconjunto y HarfBuzz; 5 movimientos nuevos (Renacimiento, Ilustración, Expresionismo, Surrealismo, Literaturas de Oriente) con 17 motivos y 16 paletas propios; editor con filtros de movimiento, género, región, lengua y autor (republicado como artefacto); build paralelo por movimiento en la CI. No hay PR abiertos de esta carpeta.

**Pendiente, bloqueado por red** (hay que correrlo desde una IP con acceso a `gutendex.com` y `gutenberg.org`: la sesión en la nube no lo tiene, y la persona lo hará desde la suya o desde el VPS):
1. `python generator/bin/verificar_gutenberg.py --csv` escribe `salida/revision/gutenberg-prellenado.csv` (con los ids que Gutendex da sin ambigüedad y una `nota` de dónde sale cada fila).
2. Revisar ese CSV a mano (las filas con duda) y aplicarlo: `python generator/bin/gutenberg_manual.py aplicar salida/revision/gutenberg-prellenado.csv`. Edita solo los bloques `gutenberg` de `taxonomia.yaml` y la valida antes de escribir.
3. Regenerar y probar: `python generator/bin/construir_paralelo.py` (o `construir.py --all`) y `python -m pytest -q tests`; commitear taxonomía y manifest. El `gutenberg` no entra en el hash de las piezas, así que no deberían cambiar los hashes de referencia.
4. `datos/estaticos/revision/REVISION-GUTENBERG.csv` es la alternativa a mano: 2200 filas. No se versiona sin rellenar (la vacía está en `_Garbage/`): la escribe `gutenberg_manual.py lista`.

**Pendiente, contenido sin verificar** (no depende de red, sí de una persona que lo lea): títulos, tipos y atribuciones de las obras de las fases 2 y 4 y las frases de memoria (`REVISION-DUDAS.md`, secciones 3, 6 y 7; todo marcado `sin_verificar`), los títulos originales de `datos/estaticos/catalogo/titulos-originales.yaml` (67 obras) y la fecha de muerte de Murasaki Shikibu en su frase retirada. Las frases en árabe, persa, hindi, de *Genji* y de Lu Xun se retiraron hasta tener texto verificado; la composición de esas escrituras sigue lista (muestras en `datos/estaticos/catalogo/escrituras.yaml`).

**Deuda técnica conocida** (sin errores, pero a tener presente):
- El id de autor `eliot` está repetido (George Eliot en Realismo, T. S. Eliot en Vanguardias). Las tablas indexadas por id de autor (`titulos-originales.yaml`, `lengua_por_autor`) compartirían entradas; hoy no tienen ninguna para `eliot` y ambos escriben en inglés. Renombrar uno cambiaría el id y los hashes de sus 10 piezas, así que no se hizo; `test_los_ids_de_autor_repetidos_son_solo_los_conocidos` impide que aparezca otro repetido sin querer.
- Tiempo de la CI: el check del catálogo tarda 16–23 min con el build paralelo (21–25 en serie). Cada SVG abre su propio Chromium para el QA; reutilizar uno por proceso sería la mejora siguiente (cambia la parte que dibuja, así que se haría en un PR aparte, midiendo antes).
- El artefacto del editor publicado se subió a mano con un `<!DOCTYPE html>` añadido a la copia publicada (el servidor rechazó el archivo sin él); `editor/index.html` del repo no lo lleva. Republicar: `python generator/bin/editor_datos.py --sprites` y luego `--empaquetar`, y publicar `salida/editor/index.html` (autocontenida, con `<!DOCTYPE html>`) con `salida/editor/plantillas/` (la copia la hace `--empaquetar`).
- 19 ramas `marcalibros_b*` ya fusionadas siguen en `origin`; se limpian con el workflow manual `borrar-ramas-fusionadas.yml` (lo decide la persona).
- Las listas de autores y obras son canon conocido y no exhaustivo; ampliar es repetir el procedimiento de las fases 2 y 4 (DSL por movimiento, `validar_taxonomia`, `build`, `--actualizar` de hashes).

## Decisiones tras la revisión de diciembre
- **Frases de Oriente (1a):** el movimiento solo tiene 4 frases verificables (Bashō, Li Bai, Du Fu, Tagore). Con la proporción general (0,5), 61 de sus 100 piezas llevaban frase y una línea de Du Fu salía en 19. `datos/estaticos/catalogo/frases.yaml` admite `reparto.proporcion_por_movimiento` y Oriente va a 0,2: 24 piezas con frase y ninguna línea más de 7 veces. Al verificar más frases (árabe, persa, hindi, chino), se sube la proporción o se quita la entrada.
- **Frase y autor de la pieza (2a):** se mantiene el diseño: la frase sale de un fondo común del movimiento, no del autor de la pieza; la autoría va debajo de la propia frase.
- **Id `eliot` repetido (3a):** se deja, con la prueba que impide otros repetidos.
- **Chromium por pieza en el build (4a):** no por ahora; sigue como mejora opcional.

## Modularización (diciembre)
Ningún archivo de `generator/` ni de `tests/` pasa de 100 líneas (ni baja de ~30, salvo `construccion/ajustes.py`, que es deliberadamente pequeño: es el único sitio de las rutas y los límites del build y de donde las pruebas los cambian). Se hizo moviendo el código función por función, sin editar los cuerpos, y comprobando en cada ronda que las piezas salen idénticas (los 2000 hashes de referencia y un build forzado completo).

| Antes | Ahora |
|---|---|
| `plantillas.py`, `movimientos.py`, `movimientos4.py` | `plantillas/`: `paletas/`, `motivos/` (uno por tema o movimiento), `adornos/`, `geometria.py`, `arquetipos.py`, `colocacion.py`, `paisaje.py` |
| `construir.py` (642 líneas) | `construir.py` (orquesta) + `construccion/` (asignación, pieza, navegador, franja de texto, frases, selección, claves, caché, proceso, catálogo, informes, ajustes) |
| `qa.py`, `texto.py` | `qa/` (archivos, datos, legibilidad, duplicados, hojas) y `texto/` (fuentes, glifos, composición) |
| `editor.py`, `modelo.py`, `moderacion.py` | paquetes con el mismo nombre; los límites y cuotas del editor viven en `editor/subidas.py` |
| `marca.py`, `editor_datos.py`, `verificar_gutenberg.py`, `gutenberg_manual.py` | siguen siendo los scripts (42–83 líneas) y su lógica está en `identidad/`, `datos_editor/`, `busqueda_gutenberg/` y `csv_gutenberg/` |
| `tests/catalogo/test_generador.py` y otros 6 | 7 archivos partidos por tema, con los módulos de apoyo `tests/apoyo_*.py` y un `tests/conftest.py` que pone el generador en `sys.path`; se recogen los mismos 145 tests |

Cosas a tener en cuenta:
- `from plantillas import …`, `import texto as tx`, `import qa`… siguen funcionando: cada paquete reexporta lo que usaba el resto del código.
- `MODULOS_DE_RENDER` lista paquetes además de módulos: el hash cubre todos los `.py` de `plantillas/`, `construccion/`, `qa/` y `texto/` (`archivos_de_modulo`), y la clave de caché del workflow usa `…/**/*.py`.
- Lo que las pruebas parchean se lee siempre por su módulo, no copiado: `construccion.ajustes` (`RAIZ`, `CATALOGO`), `editor.subidas` (límites y cuotas) y `datos_editor.miniaturas` (`SPRITES`).
- Un paquete no debe tener un archivo con el mismo nombre que una función que reexporta (por ejemplo `datos_editor/catalogo.py` y `catalogo()`): el nombre del paquete apuntaría a la función.

### Nombres con guion bajo (diciembre)

- Regla: un nombre con guion bajo es privado de su archivo. Los 66 que se importaban desde otros módulos (los de `plantillas/geometria.py`, `texto/`, `construccion/cache.py`, `identidad/svg.py`, `editor/fondos.py`, `modelo/`, los ayudantes de `tests/apoyo/` y otros) pasaron a nombres públicos que dicen lo que hacen: `_suelo` → `suelo_bajo`, `_x` → `x_al_azar`, `_p` → `redondear_puntos`, `_partir` → `partir_en_lineas`, `_bloqueo` → `bloqueo_de_cache`, `_fuente` → `fuente_latina`, `_n` → `numero_svg`, etc. Los nombres con guion bajo que solo usa su propio archivo se quedan como están.
- `tests/catalogo/test_nombres_privados.py` falla si un módulo vuelve a importar un nombre con guion bajo de otro.
- Es un renombre puro: las 2000 piezas salen igual (`datos/generados/hashes_referencia.json` no cambia), pero el código fuente de los módulos de render cambió, así que la primera ejecución de la CI no reutiliza la caché del catálogo y tarda lo del build completo.

### Editor en archivos (diciembre)

- `editor/index.html` pasó de 20.582 líneas a 104: los datos del generador salieron a `datos/generados/editor-datos.js` (#1037), el estilo a `editor/editor.css` (84 líneas) y la lógica a 10 módulos de `editor/js/` (`base`, `color`, `fondos`, `plantillas`, `catalogo`, `imagen`, `texto`, `render`, `receta`, `controles`: de 11 a 53 líneas cada uno, scripts clásicos que comparten el ámbito global, en el orden de `index.html`). El render no cambia (mismas huellas del lienzo antes y después).
- `generator/bin/editor_datos.py` (102 líneas) quedó en 42: la escritura, la comprobación y el empaquetado viven en `generator/datos_editor/pagina.py` (76). `--empaquetar` incrusta datos, estilo y script en un solo HTML, y `--comprobar` también avisa si la página enlaza un archivo local que no existe.
- Sin IIFE ni bundler: los 61 nombres globales no chocan con `window`. Si más adelante crece, el paso siguiente es un espacio de nombres (`window.Editor`) o módulos ES.

### Ronda DRY (diciembre)
- `generator/nucleo/rutas.py` es el único sitio de `RAIZ`, `CATALOGO`, `DATOS` y `FUENTES`, y de `cargar_yaml()` / `cargar_json()` (UTF-8). Antes había ~25 definiciones de `RAIZ` y 33 lecturas `yaml.safe_load(….read_text(encoding="utf-8"))`. `construccion/ajustes.py` las reexporta: las pruebas siguen parcheando `ajustes.RAIZ` / `ajustes.CATALOGO`. `rutas` está en `MODULOS_DE_RENDER` y en la clave de caché del workflow.
- Las pruebas importan `RAIZ`, `CATALOGO`, `cargar_yaml` y `cargar_json` de `rutas` (se acabaron los `__import__("yaml")…`).
- `marca.a_png` usa `construccion.navegador.rasterizar_svg(ruta, ancho, alto)` en vez de repetir la lógica de Chromium.
- `qa/hojas.py`: `_fuente()` y `_guardar()` comunes a las dos hojas.
- Descartado a propósito: un helper de rectángulo para los polígonos de `plantillas/motivos/` (cualquier cambio arriesga coordenadas, orden de primitivas o consumo de rng; el beneficio es pequeño).

### Manifiesto por archivo (diciembre)
`manifiesto.tsv` (18 columnas, una fila por archivo versionado, `generator/inventario/` + `generator/bin/manifiesto_tsv.py`): qué es (docstring o cabecera; si no, una tabla por carpeta o por archivo), líneas, LOC, bytes, lenguaje, versión de Python probada (3.13, la de CI) y mínima detectada por sintaxis, líneas de comentario, y banderas (comentarios, datos en duro, emoji, generado, se edita a mano). La calidad es una regla automática (sin descripción, más de 100 LOC, sin comentarios o TODO/FIXME: ninguno = 🟢, uno = 🟡, dos o más = 🔴), no una revisión de código; los binarios y lo generado van con «—». El README no tenía un análisis por archivo, así que no se movió nada de él; solo lo enlaza.

### Segunda pasada DRY (diciembre)
- `rutas.py` suma `del_catalogo(nombre, base=None)` (YAML o JSON de la carpeta del catálogo, según la extensión; ver «Datos separados del código»), `taxonomia(base=None)` y `entradas_del_manifest(base=None)`. Los módulos de `construccion/` pasan `ajustes.CATALOGO` como `base`, para que las pruebas sigan cambiándolo en un solo sitio; el resto usa el valor por defecto. Se acabaron las ~15 construcciones `cargar_yaml(CATALOGO / "….yaml")`.
- `tests/apoyo/apoyo_comun.py` tiene `MANIFIESTO` y `PIEZAS`, que antes se definían igual en `apoyo_editor.py`, `apoyo_modelo.py` y `apoyo_moderacion.py`.
- Revisión de errores: `ruff` (F, E7, B, PLE, PLW) no encuentra fallos reales; los `zip()` sin `strict=` son pares desplazados a propósito (`zip(puntos, puntos[1:])`) y no deben llevarlo. Ningún archivo de `generator/` ni de `tests/` pasa de 100 líneas.

### Reordenación de carpetas y nombres (diciembre)
- `generator/` ya no tiene archivos sueltos: los **scripts** de línea de comandos viven en `generator/bin/` (`construir.py`, `construir_paralelo.py`, `marca.py`, `editor_datos.py`, `verificar_gutenberg.py`, `gutenberg_manual.py`, `subconjuntos.py`, `revision_web.py`, `manifiesto_tsv.py`) y el **núcleo que dibuja las piezas** en `generator/nucleo/` (`escena`, `color`, `render_svg`, `render_raster`, `muestreo`, `regiones`, `rutas`). `almacen.py` pasó a `modelo/` (lo usan el editor y la moderación, no el render).
- Nombres en español: `scene` → `escena`, `build` → `construir`, `build_paralelo` → `construir_paralelo`.
- Cada script empieza con `import _arranque` (`bin/_arranque.py`), que pone `generator/` en `sys.path`; los comandos son `python generator/bin/construir.py --all`, etc.
- `MODULOS_DE_RENDER` (y la clave de caché del workflow) pasan a `bin/construir`, `construccion`, `nucleo`, `plantillas`, `qa` y `texto`.
- `tests/` por tema: `catalogo/` (generador, caché, taxonomía, regiones, manifiesto, los hashes de referencia están ahora en `datos/generados/`), `editor_web/` (subidas, recetas, página del editor, moderación), `libros_gutenberg/` (verificación manual, prellenado, sugerencias), `identidad_marca/` y `apoyo/` (los módulos `apoyo_*.py`). `tests/conftest.py` pone `generator/`, `generator/bin/` y `tests/apoyo/` en `sys.path`. Regenerar los hashes: `python tests/catalogo/test_generador.py --actualizar`.
- `busqueda_gutenberg/prellenado.py` ya no importa el script `gutenberg_manual`: toma `CAMPOS` y `filas` de `csv_gutenberg.lista`.
- Un archivo de `tests/` no debe llamarse como una carpeta o módulo de `generator/` que se importe por nombre (`editor`, `marca`…): por eso las carpetas de pruebas son `editor_web/` e `identidad_marca/`.

### Datos separados del código (diciembre)
Antes, `catalog/` mezclaba tres cosas: los YAML que escribe una persona, lo que genera el build y se versiona (`manifest.json`, `muestras/`) y la salida pesada que no se versiona (`svg/`, `jpg/`…). Ahora cada una tiene su carpeta, y las fuentes y los esquemas, que eran datos escondidos entre el código, también:
- `datos/estaticos/`: `catalogo/` (los 9 YAML), `esquemas/` (los dos JSON Schema), `ejemplos/`, `fuentes/` (antes `generator/fuentes/`) y `revision/` (`REVISION-GUTENBERG.csv`; solo existe cuando `gutenberg_manual.py lista` la escribe).
- `datos/generados/`: `manifest.json`, `muestras/` y `hashes_referencia.json` (antes en `tests/catalogo/`). Los escribe el generador o `test_generador.py --actualizar`; no se editan a mano.
- `salida/`: `svg/`, `jpg/`, `jpg2x/`, `revision/` y `.cache/`; todo ignorado por git y publicado por la CI. Una sola carpeta en el `.gitignore` y en la caché de CI.
- `docs/`: `PLAN.md` y `REVISION-DUDAS.md`. En la raíz de `marcalibros_b/` quedan solo `README.md`, `CLAUDE.md`, `manifiesto.tsv`, `pytest.ini` y `.gitignore`.
- `nucleo/rutas.py` define `ESTATICOS`, `CATALOGO` (solo los YAML), `ESQUEMAS`, `EJEMPLOS`, `FUENTES`, `REVISION`, `GENERADOS` y `SALIDA`; `DATOS` desaparece. `del_catalogo(nombre)` lee un YAML y `del_manifest()` el manifest (antes `del_catalogo` leía ambos según la extensión). `construccion.ajustes` reexporta las que el build usa y las pruebas parchean.
- El manifest guarda `archivo` y `archivo_2x` como `salida/svg/…`, `salida/jpg/…` y `salida/jpg2x/…`; `construccion/pieza.py` los calcula desde `ajustes.SALIDA`.
- `tests/apoyo/apoyo_comun.py` suma `raiz_temporal()`: la raíz de proyecto mínima que repetían tres pruebas (incremental, caché del hash y paralelo).
- `marca/` se queda donde estaba: es un entregable versionado (la línea de marca), no un dato de entrada.
- La clave de caché de la CI y el artefacto `marcalibros-catalogo` usan las rutas nuevas; la primera ejecución rehace todo, porque la clave cambia.

### Revisión de errores (diciembre, segunda)
Con una prueba por cada error corregido, salvo el límite de lado, las subidas seguidas y `subconjuntos.py --comprobar`. No se tocó ningún módulo de `MODULOS_DE_RENDER`, así que las 2000 piezas y la caché de la CI no cambian.
- **Editor web:** «Composición» y «Motivo» no cambiaban la vista previa (una variable pisaba al parámetro en `fondos.js`). El recorte de una imagen podía salirse un píxel, o no ser el que se veía con mucho zoom. La página rechaza ya los lados de más de 8000 px y las imágenes tan alargadas que no dejan un recorte, y si se eligen dos imágenes seguidas gana la última. La autoría inicial era «Marcalibros», un nombre protegido que la moderación rechaza: ahora empieza vacía.
- **Moderación:** «(1898-1936)» ya no se toma por un teléfono. `AlmacenDisenos.guardar` rechaza un id que ya existe y un diseño que llega ya moderado o compartido: antes se podía cambiar uno aprobado sin volver a revisarlo.
- **CSV de Gutenberg:** el error dice la fila real del CSV y se acepta el BOM con el que guarda Excel.
- **`manifiesto.tsv`:** `loc` restaba una línea de más por archivo, y las vacías de cada docstring dos veces. Los módulos de `editor/js/` traen su propia descripción, y los `.js` y `.css` cuentan comentarios.
- **DRY y nombres:** los mínimos 50×350 y el lado máximo viajan en `editor-datos.js`; `MUERTE_MAXIMA` se define solo en `qa`; las pruebas importan de `datos_editor`, no del script `editor_datos.py`.

### Tercera pasada DRY (diciembre)
La salida no cambia: las piezas de referencia, `marca/` y `editor-datos.js` salen idénticos. Sí cambia el código de `MODULOS_DE_RENDER`, así que la primera ejecución de la CI rehace la caché.
- **`nucleo/piezas.py`:** `id_de_pieza`, `recorrer_autores` y `recorrer`. El id se escribía a mano en ocho archivos.
- **`nucleo/archivos.py`:** `escribir_atomico` (antes en `construccion/cache.py`) sirve también a las subidas y a los almacenes JSON; `sha256_de_archivo`.
- **`nucleo/rejilla.py`:** `guardar_sprites` la comparten el editor y la página de revisión.
- **`nucleo/color.py`:** `a_hex` y `degradado`, que `muestreo` y `render_raster` calculaban cada uno por su lado. `nucleo/escena.py`: `es_uno_a_siete`.
- **`qa.color_contrario`**, **`identidad.rect_svg`**, **`editor.subidas.a_jpeg`** y **`csv_gutenberg.escribir_csv`**: un solo sitio cada una. La moderación arma los campos de estado en `_estado`.
- `qa.huella_visual` y `qa.revisar_duplicados`, que no llamaba nadie, están en `_Garbage/`. También `recorte_franja` y `manifiesto_del_editor`, que solo llamaban a otra función. Y los parámetros `vb` de `documento_svg` y `ancla` de `texto_svg`, que nadie pasaba. Y los datos sin uso: la lista vacía `REVISION-GUTENBERG.csv` y las `paletas` de cada movimiento en `taxonomia.yaml` (la paleta sale del ánimo).

### Revisión de errores (diciembre, tercera)
La salida del generador no cambia, pero sí el código de `MODULOS_DE_RENDER`: la primera ejecución de la CI rehace la caché. Cada error corregido lleva su prueba, salvo el movimiento desconocido.
- **Build:** una pieza sin semilla válida cortaba el build con un `KeyError`, y el guardado periódico podía dejarla en la caché como buena. Ahora se informa, el build sale con error y la pieza no se guarda (`Lote.fallidas`).
- **Recetas (`editor/texto_receta.py`):** un emoji u otra escritura hacían fallar al servidor con un `KeyError`, y una palabra más ancha que la franja se salía de la tira. Ahora se rechazan con un mensaje, y la página avisa antes (`caracteres` en `editor-datos.js`).
- **Franja de las plantillas:** la página ponía siempre el texto en el centro; en tres piezas la franja está más abajo (`catalogo.franjas`).
- **Subidas:** el color transparente de un PNG salía opaco, un PNG de 16 bits muy oscuro salía aclarado, y se aceptaban imágenes que, ya reducidas, no dejan un recorte 1:7.
- **Moderación:** «marcalibros» con un carácter invisible o con letras de ancho completo no se reconocía.
- **Gutenberg:** `aplicar` acepta el CSV con `;` (Excel en español) y explica qué columnas faltan; escribe la taxonomía de forma atómica. Un título con `|` o saltos de línea ya no rompe la tabla del informe.
- **Página de revisión:** leía como mucho 1000 marcas y hay 2000 piezas. El HTML de 367 líneas es ahora `generator/pagina_revision/` (`datos.py`, `pagina.py` y `web/`), con la misma incrustación que el editor (`datos_editor/incrustar.py`). Al buscar, la fila de autores no se ocultaba (`[hidden]` perdía contra `.chips`). El Artifact se republicó el 25 de diciembre con los 15 movimientos.
- `--movimiento` con un id desconocido da error en `verificar_gutenberg.py` y en `editor_datos.py --sprites`.
- **DRY:** `editor/js/dibujo.js`, `tonoLegible` y `textoEscrito` en la página; `_mejor_tono` en `franja_texto.py`, `_dibujar` en `glifos.py`, `_opciones` en `contenido.py` y `_uso` en `almacen_subidas.py`.
