# Evaluación del etiquetador en texto literario: francés

> Generado por `evaluar_literario.py --idioma fra`. No editar a mano.

Palabras con la UPOS correcta en `oro/fra-literario.conllu`: oraciones de novelas y poesía de dominio público, anotadas por Claude (no por una persona) con las convenciones de UD_French-GSD; ver `oro/LEEME.md`. La parte de **prueba** es la que vale: la de **ajuste** se usó para decidir los cambios del etiquetador.

| Conjunto | Prueba | Ajuste | Todo |
|---|---|---|---|
| Texto literario (`fra-literario`) | **95.48 %** (1305 palabras) | 96.51 % (830 palabras) | 95.88 % (2135 palabras) |

## Por fuente (prueba y ajuste juntas)

| Fuente | Palabras | Correctas |
|---|---|---|
| Baudelaire, Les Fleurs du mal (Proyecto Gutenberg n.º 6099) | 381 | 91.6 % |
| Dumas, Les Trois Mousquetaires (Proyecto Gutenberg n.º 13951) | 230 | 97.0 % |
| Flaubert, Madame Bovary (Proyecto Gutenberg n.º 14155) | 244 | 96.3 % |
| Hugo, Notre-Dame de Paris (Proyecto Gutenberg n.º 19657) | 224 | 96.9 % |
| Stendhal, Le Rouge et le Noir (Proyecto Gutenberg n.º 798) | 267 | 97.0 % |
| Verne, Le Tour du monde en quatre-vingts jours (Proyecto Gutenberg n.º 800) | 270 | 98.1 % |
| Voltaire, Candide (Proyecto Gutenberg n.º 4650) | 261 | 95.8 % |
| Zola, Germinal (Proyecto Gutenberg n.º 5711) | 258 | 96.5 % |

Confusiones más frecuentes en la parte de prueba:

| Debía ser | Salió | Veces |
|---|---|---|
| ADJ | NOUN | 8 |
| NOUN | ADJ | 6 |
| VERB | ADJ | 6 |
| NOUN | PROPN | 4 |
| NOUN | VERB | 4 |
| ADJ | VERB | 3 |
| ADV | SCONJ | 3 |
| VERB | PROPN | 3 |
