# Evaluación del etiquetador (portugués)

> Generado por `evaluar.py` contra la parte de prueba de UD_Portuguese-Bosque r2.19 (1.167 oraciones, 27.604 palabras), que el modelo no vio al entrenar. No editar a mano.

| Medida | Resultado |
|---|---|
| Palabras con la UPOS correcta | **96.02 %** |
| Palabras que no aparecen en el entrenamiento (8.0 % del total) | 90.63 % |
| De punta a punta desde el texto: palabras bien partidas (F1) | 99.00 % |
| De punta a punta desde el texto: bien partidas y con la UPOS correcta (F1) | 95.05 % |

## Por categoría

Precisión: de las palabras a las que el etiquetador puso la categoría, cuántas la tenían. Cobertura: de las que la tenían, cuántas recibió.

| UPOS | En el corpus | Precisión | Cobertura |
|---|---|---|---|
| ADJ | 1407 | 91.2 % | 86.4 % |
| ADP | 4115 | 97.5 % | 98.4 % |
| ADV | 1034 | 94.4 % | 94.9 % |
| AUX | 663 | 92.1 % | 96.2 % |
| CCONJ | 642 | 99.1 % | 99.4 % |
| DET | 4203 | 97.2 % | 99.2 % |
| INTJ | 5 | 0.0 % | 0.0 % |
| NOUN | 5050 | 95.4 % | 95.7 % |
| NUM | 510 | 94.7 % | 94.5 % |
| PART | 0 | — | — |
| PRON | 970 | 93.6 % | 91.4 % |
| PROPN | 2090 | 94.5 % | 95.3 % |
| PUNCT | 3605 | 100.0 % | 100.0 % |
| SCONJ | 663 | 91.1 % | 78.3 % |
| SYM | 60 | 100.0 % | 100.0 % |
| VERB | 2553 | 94.3 % | 95.2 % |
| X | 34 | 75.0 % | 17.6 % |

## Confusiones más frecuentes

| Debía ser | Salió | Veces |
|---|---|---|
| ADJ | NOUN | 100 |
| SCONJ | ADP | 74 |
| NOUN | PROPN | 73 |
| NOUN | ADJ | 69 |
| PROPN | NOUN | 64 |
| ADJ | VERB | 61 |
| PRON | DET | 52 |
| SCONJ | PRON | 45 |
| VERB | AUX | 45 |
| NOUN | VERB | 43 |

Modelo: perceptrón promediado, 6 vueltas, entrenado con UD_Portuguese-Bosque r2.19 (train).
