# Idiomas del etiquetador

El etiquetador etiqueta cinco idiomas. Cada uno tiene su modelo en `modelo/<código>.json.gz`, entrenado con un treebank de [Universal Dependencies](https://universaldependencies.org/) fijado por versión y commit en `etiquetador/idiomas.py`, y su informe de evaluación contra la parte de prueba de ese treebank, que el modelo no vio al entrenar.

```sh
python3 etiquetar.py --idioma eng "The sky turned pink."    # spa (por omisión), eng, fra, por, deu
```

Sin `--idioma` etiqueta en español, como siempre: `citas-pos/` sigue igual.

| Código | Idioma | Corpus (UD r2.19) | Licencia | Palabras de entrenamiento | UPOS correcta (test) | De punta a punta (F1) | Modelo | Informe |
|---|---|---|---|---|---|---|---|---|
| `spa` | español | UD_Spanish-AnCora | CC BY 4.0 | 453.040 | **98,35 %** | 97,79 % | 1,4 MB | [evaluacion.md](evaluacion.md) |
| `eng` | inglés | UD_English-EWT | CC BY-SA 4.0 | 204.578 | **94,57 %** | 92,51 % | 1,5 MB | [evaluacion-eng.md](evaluacion-eng.md) |
| `fra` | francés | UD_French-GSD | CC BY-SA 4.0 | 354.486 | **96,92 %** | 95,26 % | 1,7 MB | [evaluacion-fra.md](evaluacion-fra.md) |
| `por` | portugués | UD_Portuguese-Bosque | CC BY-SA 4.0 | 171.776 | **96,02 %** | 95,05 % | 1,3 MB | [evaluacion-por.md](evaluacion-por.md) |
| `deu` | alemán | UD_German-GSD | CC BY-SA 4.0 | 263.777 | **94,22 %** | 93,85 % | 2,3 MB | [evaluacion-deu.md](evaluacion-deu.md) |

«UPOS correcta» es el porcentaje de palabras con la categoría bien puesta cuando el etiquetador recibe las palabras del corpus; «de punta a punta» parte del texto, tokeniza y etiqueta. El detalle por categoría y las confusiones están en cada informe.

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

La atribución también va dentro de cada modelo (`metadatos.atribucion`, en los idiomas nuevos).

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
- Como en español, son corpus de prensa o de internet: el texto literario y la segunda persona salen peor. En español eso ya se mide y se corrigió en parte ([`evaluacion-literario.md`](evaluacion-literario.md)); en los demás idiomas no.

## Cómo se entrena y se evalúa

```sh
python3 descargar_corpus.py --idioma fra --destino /tmp/fr_gsd
python3 entrenar.py --idioma fra --corpus /tmp/fr_gsd                 # reescribe modelo/fra.json.gz
python3 evaluar.py --idioma fra --corpus /tmp/fr_gsd --escribir       # reescribe evaluacion-fra.md
```

Las sumas SHA-256 de todos los corpus están en `fuentes.sha256`. La CI entrena y evalúa cada idioma por separado y falla si el modelo o el informe guardados no son los que salen, o si la precisión baja del mínimo de ese idioma (en el workflow).

Para sumar un idioma: agrégalo a `etiquetador/idiomas.py` con un treebank de licencia CC BY o CC BY-SA, baja el corpus con `--escribir-manifiesto`, entrena, evalúa, agrega su línea a la matriz del workflow y su fila aquí.
