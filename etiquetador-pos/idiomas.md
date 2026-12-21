# Idiomas del etiquetador

El etiquetador etiqueta cinco idiomas. Cada uno tiene su modelo en `modelo/<código>.json.gz`, entrenado con un treebank de [Universal Dependencies](https://universaldependencies.org/) fijado por versión y commit en `etiquetador/idiomas.py`, y su informe de evaluación contra la parte de prueba de ese treebank, que el modelo no vio al entrenar.

```sh
python3 etiquetar.py --idioma eng "The sky turned pink."    # spa (por omisión), eng, fra, por, deu
```

Sin `--idioma` etiqueta en español, como siempre: `citas-pos/` sigue igual.

| Código | Idioma | Corpus (UD r2.19) | Licencia | Palabras de entrenamiento | UPOS correcta (test) | De punta a punta (F1) | Modelo | Informe |
|---|---|---|---|---|---|---|---|---|
| `spa` | español | UD_Spanish-AnCora | CC BY 4.0 | 453.040 | **98,35 %** | 97,79 % | 1,4 MB | [evaluacion.md](evaluacion.md) |
| `eng` | inglés | UD_English-EWT | CC BY-SA 4.0 | 204.578 | **95,11 %** | 93,08 % | 1,3 MB | [evaluacion-eng.md](evaluacion-eng.md) |
| `fra` | francés | UD_French-GSD | CC BY-SA 4.0 | 354.486 | **97,21 %** | 95,75 % | 1,6 MB | [evaluacion-fra.md](evaluacion-fra.md) |
| `por` | portugués | UD_Portuguese-Bosque (+ UD_Portuguese-Alienista) | CC BY-SA 4.0 | 171.776 + 10.629 | **96,23 %** | 95,21 % | 1,2 MB | [evaluacion-por.md](evaluacion-por.md) |
| `deu` | alemán | UD_German-GSD | CC BY-SA 4.0 | 263.777 | **94,79 %** | 94,40 % | 2,2 MB | [evaluacion-deu.md](evaluacion-deu.md) |

«UPOS correcta» es el porcentaje de palabras con la categoría bien puesta cuando el etiquetador recibe las palabras del corpus; «de punta a punta» parte del texto, tokeniza y etiqueta. El detalle por categoría y las confusiones están en cada informe.

## Texto literario

Los corpus de entrenamiento son prensa y web, así que cada idioma se mide también con novela y poesía (`evaluar_literario.py`). En inglés y portugués hay treebanks de ficción de Universal Dependencies con licencia libre, anotados por personas; en francés y alemán no (UD_German-LIT es CC BY-NC-SA 4.0, no comercial), así que se armó un set chico con libros de dominio público, anotado por Claude y todavía sin revisar por una persona ([`oro/LEEME.md`](oro/LEEME.md)).

| Código | Texto | UPOS correcta (prueba) | Antes de este cambio | Informe |
|---|---|---|---|---|
| `spa` | `oro/literario.conllu`, 10 libros | **96,25 %** | sin cambios | [evaluacion-literario.md](evaluacion-literario.md) |
| `eng` | UD_English-LittlePrince (*The Little Prince*) | **96,30 %** | 95,44 % | [evaluacion-literario-eng.md](evaluacion-literario-eng.md) |
| `fra` | `oro/fra-literario.conllu`, 8 libros | **95,48 %** | 94,18 % | [evaluacion-literario-fra.md](evaluacion-literario-fra.md) |
| `por` | UD_Portuguese-PPrincipe (*O pequeno príncipe*) | **93,14 %** (94,30 % con las convenciones de Bosque) | 90,29 % (91,40 %) | [evaluacion-literario-por.md](evaluacion-literario-por.md) |
| `deu` | `oro/deu-literario.conllu`, 8 libros | **93,63 %** | 92,68 % | [evaluacion-literario-deu.md](evaluacion-literario-deu.md) |

«Antes» es el modelo de cada idioma tal como estaba, medido con el mismo texto; el español no cambia. Lo que lo subió, sin bajar la prensa (la tabla de arriba):

- **Los rasgos que ya usaba el español** (ver `etiquetador/perceptron.py`): los signos que el corpus no trae son PUNCT, la mayúscula tras un signo de apertura cuenta como inicio de oración, la palabra desconocida se mira sin tilde, y cada palabra trae las etiquetas que tuvo en el corpus. Ahora los usan todos los idiomas.
- **La segunda persona** («tu parles», «du machst», «tu falavas»), que la prensa casi no trae: se generan por regla desde las formas del corpus, como en español (`etiquetador/segunda_persona.py`).
- **Portugués:** el modelo entrena también con la parte train de UD_Portuguese-Alienista (*O alienista*, de Machado de Assis), pasada a las convenciones de Bosque. Ese treebank y UD_Portuguese-PPrincipe son de Porttinari y anotan unas pocas palabras distinto que Bosque (`etiquetador/porttinari.py`); por eso el informe da dos cifras. La parte test de *O alienista* también se mide, pero es el mismo libro que se suma al entrenamiento y no cuenta como prueba.
- **Francés:** el tokenizador separa el pronombre de la inversión, como el corpus («dit-il» → «dit» + «-il», «a-t-il» → «a» + «-t-il», «est-ce» → «est» + «-ce»).

```sh
python3 evaluar_literario.py --idioma fra --escribir                      # francés o alemán: sin bajar nada
python3 descargar_corpus.py --idioma por --destino /tmp/pt                # baja Bosque, O alienista y O pequeno príncipe
python3 evaluar_literario.py --idioma por --corpus /tmp/pt --escribir     # inglés o portugués
```

## Por qué estos idiomas

El orden sale de [`Listado-paises/informes/tabla_pos.md`](../Listado-paises/informes/tabla_pos.md): para cada lengua, la suma de la prioridad POS (IL × IP local) de los países cuya lengua local es esa. Sale inglés (545), español (335, el que ya estaba), árabe (295), francés (120), portugués (100) y alemán (95); los siguientes, ya muy por debajo, son neerlandés (65) e italiano, ruso, coreano y rumano (40 cada uno).

De cada idioma se tomó el treebank más usado cuya licencia deja entrenar un modelo y distribuirlo dentro de un producto comercial:

- **Árabe: fuera.** UD_Arabic-PADT es CC BY-NC-SA 3.0 (no comercial) y UD_Arabic-NYUAD no trae el texto (hay que licenciarlo al LDC); UD_Arabic-PUD solo tiene 1.000 oraciones de prueba. Para sumarlo haría falta otro corpus o pagar esa licencia.
- **Inglés:** UD_English-EWT. UD_English-GUM, más grande, es CC BY-NC-SA 4.0.
- **Alemán:** UD_German-GSD. UD_German-HDT es mucho más grande, pero su texto solo se puede distribuir para uso académico, y el modelo guarda palabras del corpus.
- **Francés:** UD_French-GSD. **Portugués:** UD_Portuguese-Bosque.

## Licencias: qué obligan

Cada modelo es una obra derivada de su corpus y se distribuye con la misma atribución y, en los CC BY-SA, **bajo la misma licencia**: quien distribuya `eng.json.gz`, `fra.json.gz`, `por.json.gz` o `deu.json.gz` tiene que hacerlo bajo CC BY-SA 4.0 y citando el corpus. Esto toca solo a los archivos de modelo, no al código del etiquetador ni a lo que se etiquete con él. El modelo de español sigue bajo CC BY 4.0, que solo pide atribución.

| Código | Atribución |
|---|---|
| `spa` | UD_Spanish-AnCora: Taulé, Martí y Recasens, «AnCora: Multilevel Annotated Corpora for Catalan and Spanish», LREC 2008. |
| `eng` | UD_English-EWT: Silveira et al., «A Gold Standard Dependency Corpus for English», LREC 2014. |
| `fra` | UD_French-GSD: Guillaume, de Marneffe y Perrier, «Conversion et améliorations de corpus du français annotés en Universal Dependencies», TAL 60(2), 2019. |
| `por` | UD_Portuguese-Bosque: Afonso, Bick, Haber y Santos, «Floresta sintá(c)tica: a treebank for Portuguese», LREC 2002; conversión a UD de Rademaker et al. |
| `deu` | UD_German-GSD: McDonald et al., «Universal Dependency Annotation for Multilingual Parsing», ACL 2013. |
| `por` (entrenamiento, además) | UD_Portuguese-Alienista: Duran, Sydio, Lopes y Pardo, «Córpus Alienista: uma obra machadiana anotada com Universal Dependencies», ELC 2026. CC BY-SA 4.0. |

La atribución también va dentro de cada modelo (`metadatos.atribucion`, en los idiomas nuevos). Los treebanks que solo se usan para medir (UD_English-LittlePrince y UD_Portuguese-PPrincipe, los dos CC BY-SA 4.0, y la parte test de UD_Portuguese-Alienista) no entran al modelo ni al repositorio: se bajan con el corpus, fijados por commit y SHA-256 en `fuentes.sha256`.

## Qué cambia por idioma

El modelo es el mismo perceptrón para todos; lo que cambia es el tokenizador (y, en español, unos rasgos más y las formas de segunda persona: ver el README):

- **Español:** como antes (clíticos verbales, «del» y «al», abreviaturas escritas a mano).
- **Todos los demás:** las contracciones que el corpus parte en la mayoría de los casos («du» → «de le», «zum» → «zu dem», «no» → «em o», «don't» → «do n't») y las abreviaturas que el corpus escribe con punto salen del entrenamiento; los emoticonos y los signos repetidos («``», «--», «!!!») van como un token.
- **Inglés:** «Bush's» → «Bush» + «'s» y «shouldn't» → «should» + «n't» aunque no salgan en el corpus; el guion entre palabras va aparte («al-Qaeda»).
- **Francés:** la elisión va aparte («l'homme» → «l'» + «homme»), salvo «aujourd'hui» y parecidas.
- **Alemán:** el guion entre palabras va aparte («Bosnien-Herzegowina»).

El léxico de colores de `Listado-colores/` trae categorías solo de español e inglés, así que restringe a esos dos.

## Límites

- Los cuatro idiomas nuevos tienen menos texto de entrenamiento que el español y aciertan menos. El inglés de EWT es texto de internet (correos, foros, reseñas) y cuesta más: acierta el 80 % de las palabras que no vio. El alemán de GSD tiene anotación más ruidosa que la de otros treebanks alemanes.
- En francés, «des» se parte siempre en «de les», porque así sale en la mayoría del corpus; cuando es artículo, el etiquetador se equivoca en el token.
- Como en español, son corpus de prensa o de internet: el texto literario sale peor (ver «Texto literario»). En portugués la distancia sigue siendo la más grande. Las cifras de francés y alemán salen de unas 1.300 palabras de prueba anotadas por Claude: una persona tiene que revisarlas.

## Cómo se entrena y se evalúa

```sh
python3 descargar_corpus.py --idioma fra --destino /tmp/fr_gsd
python3 entrenar.py --idioma fra --corpus /tmp/fr_gsd                 # reescribe modelo/fra.json.gz
python3 evaluar.py --idioma fra --corpus /tmp/fr_gsd --escribir       # reescribe evaluacion-fra.md
python3 evaluar_literario.py --idioma fra --corpus /tmp/fr_gsd --escribir   # reescribe evaluacion-literario-fra.md
```

Las sumas SHA-256 de todos los corpus están en `fuentes.sha256`. La CI entrena y evalúa cada idioma por separado, también en texto literario, y falla si el modelo o los informes guardados no son los que salen, o si la precisión baja del mínimo de ese idioma (en el workflow).

Para sumar un idioma: agrégalo a `etiquetador/idiomas.py` con un treebank de licencia CC BY o CC BY-SA, baja el corpus con `--escribir-manifiesto`, entrena, evalúa, agrega su línea a la matriz del workflow y su fila aquí.
