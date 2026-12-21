# Evaluación del etiquetador (francés)

> Generado por `evaluar.py` contra la parte de prueba de UD_French-GSD r2.19 (416 oraciones, 10.011 palabras), que el modelo no vio al entrenar. No editar a mano.

| Medida | Resultado |
|---|---|
| Palabras con la UPOS correcta | **97.21 %** |
| Palabras que no aparecen en el entrenamiento (5.0 % del total) | 88.25 % |
| De punta a punta desde el texto: palabras bien partidas (F1) | 98.43 % |
| De punta a punta desde el texto: bien partidas y con la UPOS correcta (F1) | 95.75 % |

## Por categoría

Precisión: de las palabras a las que el etiquetador puso la categoría, cuántas la tenían. Cobertura: de las que la tenían, cuántas recibió.

| UPOS | En el corpus | Precisión | Cobertura |
|---|---|---|---|
| ADJ | 609 | 92.0 % | 94.3 % |
| ADP | 1479 | 99.1 % | 99.7 % |
| ADV | 491 | 97.4 % | 97.6 % |
| AUX | 359 | 95.4 % | 98.6 % |
| CCONJ | 252 | 100.0 % | 99.2 % |
| DET | 1473 | 99.3 % | 99.3 % |
| INTJ | 9 | 87.5 % | 77.8 % |
| NOUN | 1870 | 97.2 % | 95.9 % |
| NUM | 229 | 97.4 % | 96.9 % |
| PART | 0 | — | — |
| PRON | 552 | 97.7 % | 98.0 % |
| PROPN | 487 | 90.1 % | 91.8 % |
| PUNCT | 1186 | 100.0 % | 100.0 % |
| SCONJ | 128 | 94.4 % | 92.2 % |
| SYM | 39 | 100.0 % | 94.9 % |
| VERB | 821 | 95.2 % | 94.6 % |
| X | 27 | 52.9 % | 33.3 % |

## Confusiones más frecuentes

| Debía ser | Salió | Veces |
|---|---|---|
| NOUN | PROPN | 26 |
| PROPN | NOUN | 25 |
| NOUN | ADJ | 24 |
| ADJ | VERB | 21 |
| VERB | AUX | 16 |
| NOUN | VERB | 12 |
| VERB | ADJ | 11 |
| VERB | NOUN | 10 |
| X | PROPN | 10 |
| ADJ | NOUN | 6 |

Modelo: perceptrón promediado, 6 vueltas, entrenado con UD_French-GSD r2.19 (train).
