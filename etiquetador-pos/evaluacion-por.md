# Evaluación del etiquetador (portugués)

> Generado por `evaluar.py` contra la parte de prueba de UD_Portuguese-Bosque r2.19 (1.167 oraciones, 27.604 palabras), que el modelo no vio al entrenar. No editar a mano.

| Medida | Resultado |
|---|---|
| Palabras con la UPOS correcta | **96.23 %** |
| Palabras que no aparecen en el entrenamiento (8.0 % del total) | 90.94 % |
| De punta a punta desde el texto: palabras bien partidas (F1) | 99.00 % |
| De punta a punta desde el texto: bien partidas y con la UPOS correcta (F1) | 95.21 % |

## Por categoría

Precisión: de las palabras a las que el etiquetador puso la categoría, cuántas la tenían. Cobertura: de las que la tenían, cuántas recibió.

| UPOS | En el corpus | Precisión | Cobertura |
|---|---|---|---|
| ADJ | 1407 | 90.5 % | 87.1 % |
| ADP | 4115 | 97.5 % | 98.6 % |
| ADV | 1034 | 95.5 % | 95.6 % |
| AUX | 663 | 93.7 % | 96.4 % |
| CCONJ | 642 | 99.2 % | 99.5 % |
| DET | 4203 | 98.0 % | 99.1 % |
| INTJ | 5 | 0.0 % | 0.0 % |
| NOUN | 5050 | 95.6 % | 95.9 % |
| NUM | 510 | 95.1 % | 94.7 % |
| PART | 0 | — | — |
| PRON | 970 | 92.9 % | 93.9 % |
| PROPN | 2090 | 94.7 % | 94.2 % |
| PUNCT | 3605 | 100.0 % | 100.0 % |
| SCONJ | 663 | 90.5 % | 79.0 % |
| SYM | 60 | 100.0 % | 100.0 % |
| VERB | 2553 | 94.5 % | 96.0 % |
| X | 34 | 100.0 % | 17.6 % |

## Confusiones más frecuentes

| Debía ser | Salió | Veces |
|---|---|---|
| ADJ | NOUN | 89 |
| PROPN | NOUN | 89 |
| NOUN | ADJ | 72 |
| NOUN | PROPN | 71 |
| SCONJ | ADP | 69 |
| ADJ | VERB | 65 |
| SCONJ | PRON | 45 |
| NOUN | VERB | 38 |
| VERB | AUX | 35 |
| PRON | DET | 31 |

Modelo: perceptrón promediado, 6 vueltas, entrenado con UD_Portuguese-Bosque r2.19 (train).
