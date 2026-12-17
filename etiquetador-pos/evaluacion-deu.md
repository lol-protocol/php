# Evaluación del etiquetador (alemán)

> Generado por `evaluar.py` contra la parte de prueba de UD_German-GSD r2.19 (977 oraciones, 16.499 palabras), que el modelo no vio al entrenar. No editar a mano.

| Medida | Resultado |
|---|---|
| Palabras con la UPOS correcta | **94.22 %** |
| Palabras que no aparecen en el entrenamiento (10.5 % del total) | 88.44 % |
| De punta a punta desde el texto: palabras bien partidas (F1) | 99.48 % |
| De punta a punta desde el texto: bien partidas y con la UPOS correcta (F1) | 93.85 % |

## Por categoría

Precisión: de las palabras a las que el etiquetador puso la categoría, cuántas la tenían. Cobertura: de las que la tenían, cuántas recibió.

| UPOS | En el corpus | Precisión | Cobertura |
|---|---|---|---|
| ADJ | 1249 | 87.2 % | 89.8 % |
| ADP | 1603 | 97.1 % | 98.9 % |
| ADV | 1058 | 93.4 % | 90.3 % |
| AUX | 691 | 90.2 % | 96.1 % |
| CCONJ | 460 | 97.1 % | 94.3 % |
| DET | 2264 | 97.3 % | 98.1 % |
| INTJ | 4 | 100.0 % | 25.0 % |
| NOUN | 3187 | 96.1 % | 92.8 % |
| NUM | 233 | 90.0 % | 96.6 % |
| PART | 210 | 98.5 % | 92.9 % |
| PRON | 705 | 97.2 % | 92.9 % |
| PROPN | 946 | 75.9 % | 88.1 % |
| PUNCT | 2366 | 99.7 % | 100.0 % |
| SCONJ | 168 | 92.6 % | 81.5 % |
| SYM | 4 | 100.0 % | 50.0 % |
| VERB | 1326 | 94.0 % | 89.8 % |
| X | 25 | 33.3 % | 4.0 % |

## Confusiones más frecuentes

| Debía ser | Salió | Veces |
|---|---|---|
| NOUN | PROPN | 200 |
| PROPN | NOUN | 93 |
| VERB | AUX | 70 |
| ADV | ADJ | 57 |
| VERB | ADJ | 55 |
| PRON | DET | 47 |
| ADJ | PROPN | 38 |
| ADJ | VERB | 35 |
| AUX | VERB | 23 |
| ADJ | ADV | 22 |

Modelo: perceptrón promediado, 6 vueltas, entrenado con UD_German-GSD r2.19 (train).
