# Evaluación del etiquetador (inglés)

> Generado por `evaluar.py` contra la parte de prueba de UD_English-EWT r2.19 (2.077 oraciones, 25.094 palabras), que el modelo no vio al entrenar. No editar a mano.

| Medida | Resultado |
|---|---|
| Palabras con la UPOS correcta (con el léxico de colores) | **94.57 %** |
| Lo mismo, sin el léxico de colores | 94.56 % |
| Palabras que no aparecen en el entrenamiento (6.6 % del total) | 80.07 % |
| Palabras del léxico de colores (21): con el léxico / sin él | 95.24 % / 90.48 % |
| De punta a punta desde el texto: palabras bien partidas (F1) | 97.58 % |
| De punta a punta desde el texto: bien partidas y con la UPOS correcta (F1) | 92.51 % |

## Por categoría

Precisión: de las palabras a las que el etiquetador puso la categoría, cuántas la tenían. Cobertura: de las que la tenían, cuántas recibió.

| UPOS | En el corpus | Precisión | Cobertura |
|---|---|---|---|
| ADJ | 1788 | 92.7 % | 89.5 % |
| ADP | 2025 | 95.1 % | 97.2 % |
| ADV | 1191 | 94.5 % | 91.4 % |
| AUX | 1543 | 97.9 % | 98.6 % |
| CCONJ | 736 | 99.5 % | 99.6 % |
| DET | 1897 | 98.5 % | 99.1 % |
| INTJ | 121 | 91.7 % | 82.6 % |
| NOUN | 4123 | 90.1 % | 91.6 % |
| NUM | 542 | 94.0 % | 95.4 % |
| PART | 649 | 96.5 % | 98.8 % |
| PRON | 2164 | 98.4 % | 98.5 % |
| PROPN | 2075 | 86.1 % | 86.6 % |
| PUNCT | 3096 | 99.6 % | 99.3 % |
| SCONJ | 384 | 92.5 % | 83.1 % |
| SYM | 113 | 82.4 % | 91.2 % |
| VERB | 2605 | 94.8 % | 95.0 % |
| X | 42 | 37.5 % | 7.1 % |

## Confusiones más frecuentes

| Debía ser | Salió | Veces |
|---|---|---|
| NOUN | PROPN | 220 |
| PROPN | NOUN | 201 |
| VERB | NOUN | 78 |
| ADJ | NOUN | 72 |
| ADJ | VERB | 50 |
| NOUN | VERB | 46 |
| SCONJ | ADP | 43 |
| NOUN | ADJ | 38 |
| ADV | ADJ | 34 |
| ADV | ADP | 32 |

Modelo: perceptrón promediado, 6 vueltas, entrenado con UD_English-EWT r2.19 (train).
