# Evaluación del etiquetador (inglés)

> Generado por `evaluar.py` contra la parte de prueba de UD_English-EWT r2.19 (2.077 oraciones, 25.094 palabras), que el modelo no vio al entrenar. No editar a mano.

| Medida | Resultado |
|---|---|
| Palabras con la UPOS correcta (con el léxico de colores) | **95.11 %** |
| Lo mismo, sin el léxico de colores | 95.11 % |
| Palabras que no aparecen en el entrenamiento (6.6 % del total) | 79.59 % |
| Palabras del léxico de colores (21): con el léxico / sin él | 90.48 % / 90.48 % |
| De punta a punta desde el texto: palabras bien partidas (F1) | 97.58 % |
| De punta a punta desde el texto: bien partidas y con la UPOS correcta (F1) | 93.08 % |

## Por categoría

Precisión: de las palabras a las que el etiquetador puso la categoría, cuántas la tenían. Cobertura: de las que la tenían, cuántas recibió.

| UPOS | En el corpus | Precisión | Cobertura |
|---|---|---|---|
| ADJ | 1788 | 92.8 % | 90.8 % |
| ADP | 2025 | 95.0 % | 97.1 % |
| ADV | 1191 | 94.2 % | 91.9 % |
| AUX | 1543 | 98.0 % | 98.8 % |
| CCONJ | 736 | 99.5 % | 99.3 % |
| DET | 1897 | 99.1 % | 99.1 % |
| INTJ | 121 | 98.0 % | 80.2 % |
| NOUN | 4123 | 91.4 % | 92.7 % |
| NUM | 542 | 94.1 % | 96.5 % |
| PART | 649 | 97.3 % | 98.5 % |
| PRON | 2164 | 98.5 % | 98.8 % |
| PROPN | 2075 | 88.8 % | 88.0 % |
| PUNCT | 3096 | 99.5 % | 99.4 % |
| SCONJ | 384 | 91.5 % | 84.4 % |
| SYM | 113 | 83.3 % | 88.5 % |
| VERB | 2605 | 95.2 % | 95.7 % |
| X | 42 | 46.7 % | 16.7 % |

## Confusiones más frecuentes

| Debía ser | Salió | Veces |
|---|---|---|
| PROPN | NOUN | 184 |
| NOUN | PROPN | 166 |
| VERB | NOUN | 67 |
| ADJ | NOUN | 65 |
| NOUN | VERB | 54 |
| SCONJ | ADP | 41 |
| ADJ | VERB | 39 |
| NOUN | ADJ | 39 |
| ADV | ADJ | 35 |
| ADV | ADP | 32 |

Modelo: perceptrón promediado, 6 vueltas, entrenado con UD_English-EWT r2.19 (train).
