# Evaluación del etiquetador (español)

> Generado por `evaluar.py` contra la parte de prueba de UD_Spanish-AnCora r2.19 (1.721 oraciones, 53.622 palabras), que el modelo no vio al entrenar. No editar a mano.

| Medida | Resultado |
|---|---|
| Palabras con la UPOS correcta (con el léxico de colores) | **98.35 %** |
| Lo mismo, sin el léxico de colores | 98.35 % |
| Palabras que no aparecen en el entrenamiento (4.5 % del total) | 94.02 % |
| Palabras del léxico de colores (25): con el léxico / sin él | 96.00 % / 96.00 % |
| De punta a punta desde el texto: palabras bien partidas (F1) | 99.40 % |
| De punta a punta desde el texto: bien partidas y con la UPOS correcta (F1) | 97.79 % |

## Por categoría

Precisión: de las palabras a las que el etiquetador puso la categoría, cuántas la tenían. Cobertura: de las que la tenían, cuántas recibió.

| UPOS | En el corpus | Precisión | Cobertura |
|---|---|---|---|
| ADJ | 3518 | 94.7 % | 93.6 % |
| ADP | 8317 | 99.9 % | 99.9 % |
| ADV | 1805 | 98.3 % | 97.2 % |
| AUX | 1305 | 97.6 % | 98.5 % |
| CCONJ | 1416 | 99.7 % | 99.9 % |
| DET | 8058 | 99.3 % | 99.7 % |
| INTJ | 16 | 78.6 % | 68.8 % |
| NOUN | 9541 | 97.5 % | 97.8 % |
| NUM | 977 | 97.1 % | 98.0 % |
| PART | 0 | — | — |
| PRON | 2428 | 96.2 % | 97.0 % |
| PROPN | 3971 | 98.5 % | 98.0 % |
| PUNCT | 6334 | 100.0 % | 100.0 % |
| SCONJ | 1245 | 96.5 % | 94.1 % |
| SYM | 28 | 91.3 % | 75.0 % |
| VERB | 4663 | 97.9 % | 98.1 % |
| X | 0 | — | — |

## Confusiones más frecuentes

| Debía ser | Salió | Veces |
|---|---|---|
| ADJ | NOUN | 138 |
| NOUN | ADJ | 102 |
| SCONJ | PRON | 73 |
| ADJ | VERB | 52 |
| PROPN | NOUN | 49 |
| NOUN | PROPN | 47 |
| PRON | DET | 40 |
| VERB | ADJ | 39 |
| PRON | SCONJ | 29 |
| VERB | AUX | 25 |

Modelo: perceptrón promediado, 6 vueltas, entrenado con UD_Spanish-AnCora r2.19 (train).
