# Evaluación del etiquetador en texto literario y en segunda persona

> Generado por `evaluar_literario.py` con las oraciones anotadas a mano de `oro/` (ver `oro/LEEME.md`). No editar a mano.

Palabras con la UPOS correcta, con las palabras ya partidas como en `oro/`. La parte de **prueba** es la que vale: la de **ajuste** se usó para decidir los cambios del etiquetador.

| Conjunto | Prueba | Ajuste | Todo |
|---|---|---|---|
| Texto literario (`oro/literario.conllu`) | **96.25 %** (1548 palabras) | 96.32 % (1006 palabras) | 96.28 % (2554 palabras) |
| Segunda persona (`oro/segunda.conllu`) | **94.58 %** (720 palabras) | 95.18 % (519 palabras) | 94.83 % (1239 palabras) |

## Texto literario: por fuente (prueba y ajuste juntas)

| Fuente | Palabras | Correctas |
|---|---|---|
| Bartolomé Mitre, Rimas (Proyecto Gutenberg n.º 35407) | 398 | 92.0 % |
| Blasco Ibáñez, Sangre y arena (Proyecto Gutenberg n.º 26983) | 216 | 98.1 % |
| Cervantes, Don Quijote de la Mancha (Proyecto Gutenberg n.º 2000) | 310 | 97.4 % |
| Clarín, La Regenta (Proyecto Gutenberg n.º 17073) | 212 | 97.6 % |
| Pardo Bazán, Cuentos de amor (Proyecto Gutenberg n.º 55514) | 310 | 95.5 % |
| Pérez Galdós, Fortunata y Jacinta (Proyecto Gutenberg n.º 17013) | 198 | 98.0 % |
| Pérez Galdós, Marianela (Proyecto Gutenberg n.º 17340) | 252 | 96.8 % |
| Quiroga, Cuentos de amor de locura y de muerte (Proyecto Gutenberg n.º 13507) | 206 | 98.5 % |
| Unamuno, Niebla (Proyecto Gutenberg n.º 49836) | 209 | 96.2 % |
| Valera, Pepita Jiménez (Proyecto Gutenberg n.º 17223) | 243 | 96.3 % |

Confusiones más frecuentes en la parte de prueba:

| Debía ser | Salió | Veces |
|---|---|---|
| PRON | DET | 6 |
| SCONJ | PRON | 6 |
| NOUN | VERB | 4 |
| PRON | SCONJ | 4 |
| VERB | NOUN | 4 |
| PRON | NOUN | 3 |
| VERB | ADJ | 3 |
| VERB | PROPN | 3 |

## Segunda persona: por fuente (prueba y ajuste juntas)

| Fuente | Palabras | Correctas |
|---|---|---|
| Antonio Machado, Campos de Castilla («Proverbios y cantares», XXIX) | 13 | 92.3 % |
| Bartolomé Mitre, Rimas (Proyecto Gutenberg n.º 35407) | 165 | 86.7 % |
| Blasco Ibáñez, Sangre y arena (Proyecto Gutenberg n.º 26983) | 75 | 90.7 % |
| Cervantes, Don Quijote de la Mancha (Proyecto Gutenberg n.º 2000) | 109 | 97.2 % |
| Clarín, La Regenta (Proyecto Gutenberg n.º 17073) | 125 | 96.0 % |
| Pardo Bazán, Cuentos de amor (Proyecto Gutenberg n.º 55514) | 110 | 95.5 % |
| Pérez Galdós, Fortunata y Jacinta (Proyecto Gutenberg n.º 17013) | 88 | 92.0 % |
| Pérez Galdós, Marianela (Proyecto Gutenberg n.º 17340) | 108 | 98.1 % |
| Quiroga, Cuentos de amor de locura y de muerte (Proyecto Gutenberg n.º 13507) | 70 | 100.0 % |
| Unamuno, Niebla (Proyecto Gutenberg n.º 49836) | 48 | 95.8 % |
| Valera, Pepita Jiménez (Proyecto Gutenberg n.º 17223) | 116 | 95.7 % |
| escrita para esta prueba | 212 | 97.6 % |

Confusiones más frecuentes en la parte de prueba:

| Debía ser | Salió | Veces |
|---|---|---|
| VERB | PROPN | 5 |
| ADJ | NOUN | 4 |
| SCONJ | PRON | 4 |
| VERB | NOUN | 4 |
| PRON | SCONJ | 3 |
| ADJ | ADV | 2 |
| ADJ | VERB | 2 |
| NOUN | ADJ | 2 |
