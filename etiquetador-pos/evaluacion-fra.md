# Evaluación del etiquetador (francés)

> Generado por `evaluar.py` contra la parte de prueba de UD_French-GSD r2.19 (416 oraciones, 10.011 palabras), que el modelo no vio al entrenar. No editar a mano.

| Medida | Resultado |
|---|---|
| Palabras con la UPOS correcta | **96.92 %** |
| Palabras que no aparecen en el entrenamiento (5.0 % del total) | 87.85 % |
| De punta a punta desde el texto: palabras bien partidas (F1) | 98.19 % |
| De punta a punta desde el texto: bien partidas y con la UPOS correcta (F1) | 95.26 % |

## Por categoría

Precisión: de las palabras a las que el etiquetador puso la categoría, cuántas la tenían. Cobertura: de las que la tenían, cuántas recibió.

| UPOS | En el corpus | Precisión | Cobertura |
|---|---|---|---|
| ADJ | 609 | 93.7 % | 92.4 % |
| ADP | 1479 | 98.4 % | 99.9 % |
| ADV | 491 | 97.1 % | 97.1 % |
| AUX | 359 | 94.4 % | 98.1 % |
| CCONJ | 252 | 100.0 % | 99.2 % |
| DET | 1473 | 98.6 % | 98.8 % |
| INTJ | 9 | 87.5 % | 77.8 % |
| NOUN | 1870 | 97.1 % | 95.9 % |
| NUM | 229 | 96.5 % | 97.4 % |
| PART | 0 | — | — |
| PRON | 552 | 98.9 % | 95.7 % |
| PROPN | 487 | 89.6 % | 91.8 % |
| PUNCT | 1186 | 100.0 % | 100.0 % |
| SCONJ | 128 | 93.7 % | 93.0 % |
| SYM | 39 | 97.4 % | 94.9 % |
| VERB | 821 | 94.2 % | 95.0 % |
| X | 27 | 40.0 % | 29.6 % |

## Confusiones más frecuentes

| Debía ser | Salió | Veces |
|---|---|---|
| NOUN | PROPN | 30 |
| PROPN | NOUN | 25 |
| ADJ | VERB | 24 |
| VERB | AUX | 20 |
| NOUN | ADJ | 18 |
| NOUN | VERB | 16 |
| PRON | DET | 14 |
| DET | ADP | 13 |
| ADJ | NOUN | 8 |
| ADJ | PROPN | 7 |

Modelo: perceptrón promediado, 6 vueltas, entrenado con UD_French-GSD r2.19 (train).
