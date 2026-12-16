# Evaluación del etiquetador (español)

> Generado por `evaluar.py` contra la parte de prueba de UD_Spanish-AnCora r2.19 (1.721 oraciones, 53.622 palabras), que el modelo no vio al entrenar. No editar a mano.

| Medida | Resultado |
|---|---|
| Palabras con la UPOS correcta (con el léxico de colores) | **98.05 %** |
| Lo mismo, sin el léxico de colores | 98.05 % |
| Palabras que no aparecen en el entrenamiento (4.5 % del total) | 93.81 % |
| Palabras del léxico de colores (25): con el léxico / sin él | 96.00 % / 96.00 % |
| De punta a punta desde el texto: palabras bien partidas (F1) | 99.39 % |
| De punta a punta desde el texto: bien partidas y con la UPOS correcta (F1) | 97.48 % |

## Por categoría

Precisión: de las palabras a las que el etiquetador puso la categoría, cuántas la tenían. Cobertura: de las que la tenían, cuántas recibió.

| UPOS | En el corpus | Precisión | Cobertura |
|---|---|---|---|
| ADJ | 3518 | 93.9 % | 92.6 % |
| ADP | 8317 | 99.8 % | 99.9 % |
| ADV | 1805 | 98.1 % | 96.5 % |
| AUX | 1305 | 96.9 % | 98.4 % |
| CCONJ | 1416 | 99.6 % | 99.9 % |
| DET | 8058 | 98.8 % | 99.7 % |
| INTJ | 16 | 81.8 % | 56.2 % |
| NOUN | 9541 | 96.8 % | 97.5 % |
| NUM | 977 | 96.6 % | 97.4 % |
| PART | 0 | — | — |
| PRON | 2428 | 96.2 % | 95.0 % |
| PROPN | 3971 | 98.4 % | 97.9 % |
| PUNCT | 6334 | 100.0 % | 100.0 % |
| SCONJ | 1245 | 96.3 % | 93.4 % |
| SYM | 28 | 95.5 % | 75.0 % |
| VERB | 4663 | 97.9 % | 97.8 % |
| X | 0 | — | — |

## Confusiones más frecuentes

| Debía ser | Salió | Veces |
|---|---|---|
| ADJ | NOUN | 184 |
| NOUN | ADJ | 116 |
| PRON | DET | 80 |
| SCONJ | PRON | 74 |
| PROPN | NOUN | 52 |
| VERB | ADJ | 48 |
| NOUN | PROPN | 45 |
| ADJ | VERB | 38 |
| PRON | SCONJ | 30 |
| VERB | AUX | 26 |

Modelo: perceptrón promediado, 6 vueltas, entrenado con UD_Spanish-AnCora r2.19 (train).
