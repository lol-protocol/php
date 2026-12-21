# Evaluación del etiquetador en texto literario: alemán

> Generado por `evaluar_literario.py --idioma deu`. No editar a mano.

Palabras con la UPOS correcta en `oro/deu-literario.conllu`: oraciones de novelas y poesía de dominio público, anotadas por Claude (no por una persona) con las convenciones de UD_German-GSD; ver `oro/LEEME.md`. La parte de **prueba** es la que vale: la de **ajuste** se usó para decidir los cambios del etiquetador.

| Conjunto | Prueba | Ajuste | Todo |
|---|---|---|---|
| Texto literario (`deu-literario`) | **93.63 %** (1271 palabras) | 93.52 % (895 palabras) | 93.58 % (2166 palabras) |

## Por fuente (prueba y ajuste juntas)

| Fuente | Palabras | Correctas |
|---|---|---|
| Eichendorff, Aus dem Leben eines Taugenichts (Proyecto Gutenberg n.º 35312) | 314 | 93.0 % |
| Fontane, Effi Briest (Proyecto Gutenberg n.º 5323) | 184 | 96.2 % |
| Goethe, Die Leiden des jungen Werther (Proyecto Gutenberg n.º 2407) | 257 | 93.4 % |
| Heine, Buch der Lieder (Proyecto Gutenberg n.º 3498) | 286 | 89.2 % |
| Kafka, Die Verwandlung (Proyecto Gutenberg n.º 22367) | 334 | 94.9 % |
| Mann, Buddenbrooks (Proyecto Gutenberg n.º 34811) | 238 | 97.5 % |
| Spyri, Heidis Lehr- und Wanderjahre (Proyecto Gutenberg n.º 7500) | 293 | 94.2 % |
| Storm, Der Schimmelreiter (Proyecto Gutenberg n.º 74008) | 260 | 91.5 % |

Confusiones más frecuentes en la parte de prueba:

| Debía ser | Salió | Veces |
|---|---|---|
| AUX | VERB | 10 |
| NOUN | PROPN | 7 |
| ADV | ADJ | 5 |
| PROPN | NOUN | 5 |
| VERB | ADJ | 5 |
| VERB | NOUN | 5 |
| ADJ | VERB | 4 |
| ADV | SCONJ | 4 |
