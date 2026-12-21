# Texto literario y segunda persona, anotado a mano

Dos archivos CoNLL-U para medir el etiquetador fuera de la prensa, que es lo único que trae
AnCora. Solo llevan la forma y la UPOS (columnas 2 y 4); el resto va en `_`.

| Archivo | Oraciones | Palabras | Qué trae |
|---|---|---|---|
| `literario.conllu` | 140 | 2.554 | 14 oraciones al azar de cada uno de 10 libros |
| `segunda.conllu` | 88 | 1.239 | 60 oraciones con segunda persona de los mismos libros, 27 escritas para esta prueba y un verso de Machado |
| `fra-literario.conllu` | 112 | 2.135 | francés: 14 oraciones al azar de cada uno de 8 libros |
| `deu-literario.conllu` | 112 | 2.166 | alemán: 14 oraciones al azar de cada uno de 8 libros |

Los dos últimos están al final de esta página («Francés y alemán»). En inglés y portugués no hizo
falta armar uno: hay treebanks de ficción de Universal Dependencies con licencia libre (ver
`idiomas.md`, «Texto literario»).

Cada oración dice de dónde sale (`# fuente`) y a qué parte va (`# parte`):

- **ajuste** (2 de cada 5 oraciones, 92 en total): se miraron sus errores para decidir los
  cambios del etiquetador.
- **prueba** (las otras 136): no se miraron hasta el final; sus números son los que valen.

`evaluar_literario.py` mide las dos y escribe `evaluacion-literario.md`.

## De dónde sale el texto

Diez libros de dominio público (sus autores murieron antes de 1940), en la edición del
Proyecto Gutenberg: *Don Quijote de la Mancha* (Cervantes, n.º 2000), *Rimas* (Bartolomé
Mitre, 35407), *Pepita Jiménez* (Valera, 17223), *Marianela* (Pérez Galdós, 17340), *La
Regenta* (Clarín, 17073), *Fortunata y Jacinta* (Pérez Galdós, 17013), *Cuentos de amor*
(Pardo Bazán, 55514), *Sangre y arena* (Blasco Ibáñez, 26983), *Niebla* (Unamuno, 49836) y
*Cuentos de amor de locura y de muerte* (Quiroga, 13507). Se toman oraciones sueltas, no
los libros ni la marca del Proyecto Gutenberg. El verso de Machado es de *Campos de
Castilla* (1912), también de dominio público.

Las oraciones se sacaron al azar (semilla 20261216) del cuerpo de cada libro, sin el
prólogo ni el final (del 8 % al 95 % del texto), de 6 a 35 palabras, sin cifras, corchetes
ni siglas. Las de `segunda.conllu` son las que tienen tú, te, ti, usted, vos, os, vuestro…
Se dejaron como están: la ortografía de la época («á», «fué»), los versos unidos en una
línea (por eso hay mayúsculas en medio) y el habla andaluza de *Sangre y arena* («güena»,
«yeven»).

Las 27 frases «escritas para esta prueba» cubren lo que los libros no traen: tuteo y
ustedeo de hoy, vosotros, voseo chileno («¿Cachai?», «¿Vai a ir?», «tenís») y vocativos al
comienzo («Niña, no corras»).

## Cómo se anotó

Las anotó Claude, no una persona, con las convenciones de AnCora (UD_Spanish-AnCora r2.19),
para que lo que se mide sean errores y no diferencias de criterio: «ser» siempre AUX,
«estar» AUX salvo cuando indica lugar, posesivos DET, «del» como «de» + «el», «Don» con
mayúscula PROPN y «don» NOUN, «Santa» ADJ, «es decir» NOUN NOUN, etc. Cada etiqueta poco
usual para su palabra en AnCora se revisó a mano. Las palabras se parten como las parte el
etiquetador, salvo los pronombres pegados a verbos conjugados, que se separan como en UD
(«díjole» → «dijo» + «le», «Muéstreme» → «Muestre» + «me»).

Nadie las ha revisado aún: si se corrige una etiqueta, conviene volver a correr
`evaluar_literario.py --escribir`.

## Licencia

El texto es de dominio público; las anotaciones y las frases escritas para la prueba son
de este repositorio, con su licencia (MIT).

## Francés y alemán

Para estos dos idiomas no hay treebank de ficción con licencia que permita uso comercial (el
único alemán, UD_German-LIT, es CC BY-NC-SA 4.0), así que se hizo como en español, en más chico.

**Texto.** Ocho libros de dominio público por idioma, en la edición del Proyecto Gutenberg
(espejos GITenberg). Francés: *Candide* (Voltaire, n.º 4650), *Germinal* (Zola, 5711), *Le Rouge
et le Noir* (Stendhal, 798), *Le Tour du monde en quatre-vingts jours* (Verne, 800), *Les
Fleurs du mal* (Baudelaire, 6099), *Les Trois Mousquetaires* (Dumas, 13951), *Madame Bovary*
(Flaubert, 14155) y *Notre-Dame de Paris* (Hugo, 19657). Alemán: *Aus dem Leben eines
Taugenichts* (Eichendorff, 35312), *Buch der Lieder* (Heine, 3498), *Buddenbrooks* (Thomas
Mann, 34811), *Der Schimmelreiter* (Storm, 74008), *Die Leiden des jungen Werther* (Goethe,
2407), *Die Verwandlung* (Kafka, 22367), *Effi Briest* (Fontane, 5323) y *Heidis Lehr- und
Wanderjahre* (Spyri, 7500). Todos los autores murieron antes de 1956.

Las oraciones se sacaron al azar (semilla 20261219) del cuerpo de cada libro (del 8 % al 95 %),
de 6 a 35 palabras, sin cifras, corchetes ni siglas, que empiezan con mayúscula, raya o comilla de
apertura y terminan en punto, signo de exclamación, de interrogación o puntos suspensivos. Se
dejaron como están: la ortografía de la época («daß», «muß», «coeur»), los versos unidos
en una línea (por eso hay mayúsculas en medio) y las formas cortadas del diálogo («wollts»,
«wen'ge», «setz’»).

**Partes.** Como en español, 2 de cada 5 oraciones (en el orden del archivo) son de **ajuste** y
el resto de **prueba**. Se miraron solo los errores de la parte de ajuste para decidir los cambios.

**Cómo se anotó.** Las anotó Claude, no una persona: partió de lo que daba el etiquetador y
revisó una por una todas las palabras, con las convenciones de UD_French-GSD y UD_German-GSD
(se miró en el train de cada corpus cómo etiqueta las palabras dudosas), para que lo que se mida
sean errores y no diferencias de criterio. Partir de la salida del etiquetador puede haber
dejado pasar algún error suyo, y eso subiría un poco las cifras: una persona tiene que revisarlas.

- Francés: el participio es VERB también cuando modifica a un nombre («un appel désespéré»), como
  en GSD; «être» copulativo AUX; «faire» causativo AUX; «un peu» DET NOUN; «avant de» ADV ADP;
  «tout le» ADJ DET; el «que» comparativo SCONJ y el de «ne… que» ADV. Las palabras se parten
  como en GSD: «du» y «des» van como «de le» y «de les» cuando son preposición y artículo, y
  enteros (DET) cuando son partitivo o indefinido plural («du lait», «des prisonniers»); el
  pronombre de la inversión va aparte («dit» + «-il», «a» + «-t-il», «est» + «-ce»).
- Alemán: el adjetivo usado como adverbio es ADJ («plötzlich», «schnell»), como en GSD; los
  pronombres demostrativos e indefinidos son DET («alles», «manches», «diejenige»); los modales,
  «sein», «haben» y «werden» de auxiliar o cópula son AUX; la partícula del verbo separable es
  ADP o ADV como en GSD («auf», «an» ADP; «ein», «hervor» ADV); «zu» ante infinitivo PART y ante
  adjetivo ADV. Las formas con apóstrofo van enteras («mir's», «wenn’s»).
