# Evaluación del etiquetador (alemán)

> Generado por `evaluar.py` contra la parte de prueba de UD_German-GSD r2.19 (977 oraciones, 16.499 palabras), que el modelo no vio al entrenar. No editar a mano.

| Medida | Resultado |
|---|---|
| Palabras con la UPOS correcta | **94.79 %** |
| Palabras que no aparecen en el entrenamiento (10.5 % del total) | 87.92 % |
| De punta a punta desde el texto: palabras bien partidas (F1) | 99.48 % |
| De punta a punta desde el texto: bien partidas y con la UPOS correcta (F1) | 94.40 % |

## Por categoría

Precisión: de las palabras a las que el etiquetador puso la categoría, cuántas la tenían. Cobertura: de las que la tenían, cuántas recibió.

| UPOS | En el corpus | Precisión | Cobertura |
|---|---|---|---|
| ADJ | 1249 | 90.7 % | 90.5 % |
| ADP | 1603 | 97.6 % | 99.3 % |
| ADV | 1058 | 93.3 % | 91.5 % |
| AUX | 691 | 89.8 % | 95.1 % |
| CCONJ | 460 | 97.3 % | 94.3 % |
| DET | 2264 | 98.2 % | 98.9 % |
| INTJ | 4 | 50.0 % | 25.0 % |
| NOUN | 3187 | 96.2 % | 92.8 % |
| NUM | 233 | 89.6 % | 96.1 % |
| PART | 210 | 99.5 % | 95.7 % |
| PRON | 705 | 98.8 % | 95.6 % |
| PROPN | 946 | 76.4 % | 90.2 % |
| PUNCT | 2366 | 99.8 % | 100.0 % |
| SCONJ | 168 | 93.9 % | 82.7 % |
| SYM | 4 | 100.0 % | 50.0 % |
| VERB | 1326 | 94.2 % | 90.7 % |
| X | 25 | 33.3 % | 4.0 % |

## Confusiones más frecuentes

| Debía ser | Salió | Veces |
|---|---|---|
| NOUN | PROPN | 202 |
| PROPN | NOUN | 83 |
| VERB | AUX | 74 |
| ADV | ADJ | 43 |
| ADJ | PROPN | 36 |
| VERB | ADJ | 36 |
| AUX | VERB | 33 |
| PRON | DET | 30 |
| ADJ | ADV | 26 |
| ADJ | VERB | 25 |

Modelo: perceptrón promediado, 6 vueltas, entrenado con UD_German-GSD r2.19 (train).
