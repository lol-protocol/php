# Texto literario y segunda persona, anotado a mano

Dos archivos CoNLL-U para medir el etiquetador fuera de la prensa, que es lo único que trae
AnCora. Solo llevan la forma y la UPOS (columnas 2 y 4); el resto va en `_`.

| Archivo | Oraciones | Palabras | Qué trae |
|---|---|---|---|
| `literario.conllu` | 140 | 2.554 | 14 oraciones al azar de cada uno de 10 libros |
| `segunda.conllu` | 88 | 1.239 | 60 oraciones con segunda persona de los mismos libros, 27 escritas para esta prueba y un verso de Machado |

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
