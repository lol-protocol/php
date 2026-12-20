# Evaluación del etiquetador en texto literario: portugués

> Generado por `evaluar_literario.py --idioma por`. No editar a mano.

Palabras con la UPOS correcta en treebanks de ficción de Universal Dependencies, anotados y revisados por personas, con las palabras ya partidas como en el treebank. El modelo se entrena con UD_Portuguese-Bosque, que no trae ficción (ver `evaluacion-por.md`).

Estos dos treebanks son de Porttinari y anotan unas pocas palabras distinto que Bosque, con el que se entrena el modelo (la preposición ante infinitivo, «onde», «quando», «milhões»: ver `etiquetador/porttinari.py`). La última columna no cuenta esas diferencias como error.

| Conjunto | Prueba | Ajuste | Prueba, con las convenciones de Bosque |
|---|---|---|---|
| *O alienista*, Machado de Assis (1882) (`UD_Portuguese-Alienista`) ¹ | **94.65 %** (10099 palabras) | — | 95.43 % |
| *O pequeno príncipe* (traducción brasileña, entera) (`UD_Portuguese-PPrincipe`) | **93.14 %** (16800 palabras) | — | 94.30 % |

¹ Mismo libro que la parte train que se suma al entrenamiento: no cuenta como prueba independiente.

Confusiones más frecuentes en la parte de prueba: *O alienista*, Machado de Assis (1882):

| Debía ser | Salió | Veces |
|---|---|---|
| ADP | SCONJ | 79 |
| ADJ | VERB | 58 |
| PRON | DET | 53 |
| ADJ | NOUN | 50 |
| SCONJ | PRON | 26 |
| NOUN | ADJ | 21 |
| AUX | VERB | 16 |
| PRON | SCONJ | 16 |

Confusiones más frecuentes en la parte de prueba: *O pequeno príncipe* (traducción brasileña, entera):

| Debía ser | Salió | Veces |
|---|---|---|
| ADP | SCONJ | 143 |
| VERB | NOUN | 92 |
| PRON | DET | 82 |
| ADJ | VERB | 70 |
| NOUN | ADJ | 67 |
| ADJ | NOUN | 58 |
| AUX | VERB | 52 |
| SCONJ | PRON | 46 |
