# Evaluación del etiquetador en texto literario: inglés

> Generado por `evaluar_literario.py --idioma eng`. No editar a mano.

Palabras con la UPOS correcta en treebanks de ficción de Universal Dependencies, anotados y revisados por personas, con las palabras ya partidas como en el treebank. El modelo se entrena con UD_English-EWT, que no trae ficción (ver `evaluacion-eng.md`).

| Conjunto | Prueba | Ajuste | Todo |
|---|---|---|---|
| *The Little Prince* (500 oraciones de la traducción inglesa) (`UD_English-LittlePrince`) | **96.30 %** (4167 palabras) | 95.90 % (2685 palabras) | 96.15 % (6852 palabras) |

Confusiones más frecuentes en la parte de prueba: *The Little Prince* (500 oraciones de la traducción inglesa):

| Debía ser | Salió | Veces |
|---|---|---|
| SCONJ | ADV | 14 |
| ADP | ADV | 9 |
| PROPN | NOUN | 8 |
| ADJ | NOUN | 7 |
| ADJ | VERB | 7 |
| NOUN | PROPN | 7 |
| VERB | NOUN | 7 |
| NUM | NOUN | 6 |
