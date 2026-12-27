# etiquetador-pos

Etiquetador POS (*part-of-speech*) de **Contrastocolor**, primera versión: recibe texto en español (y también en inglés, francés, portugués y alemán, ver [`idiomas.md`](idiomas.md)) y devuelve cada palabra con su categoría gramatical, con las 17 etiquetas UPOS de Universal Dependencies, las mismas que usan [`citas-pos/`](../citas-pos/) y [`Listado-colores/`](../Listado-colores/).

Python 3.10 o más, solo biblioteca estándar. El modelo de español ya entrenado viene en `modelo/spa.json.gz` (1,4 MB), y los de los otros idiomas al lado, así que para etiquetar no hace falta bajar nada.

## Por qué español y por qué así

- **Español** porque las 6 citas piloto de `citas-pos/` están en español, el léxico de colores tiene las categorías gramaticales solo de español e inglés, y `Listado-paises/` le da al español el nivel más alto de viabilidad (cerca de un millón de palabras anotadas en Universal Dependencies).
- **Un perceptrón promediado propio**, entrenado con el corpus UD_Spanish-AnCora, en vez de envolver spaCy o Stanza: el repositorio usa Python y PHP sin dependencias, el modelo pesa 1,4 MB, entrena en un par de minutos y da el mismo resultado en cualquier máquina, y acierta el 98 % de las palabras del corpus de prueba. Si un día hace falta más precisión, se puede cambiar el modelo sin cambiar la forma de la salida.

## Cómo se usa

Desde esta carpeta:

```sh
python3 etiquetar.py "Del cielo azul cayó una rosa."
echo "Me gusta el rosa." | python3 etiquetar.py
python3 etiquetar.py --formato json "La casa azul."      # tokens con su posición en el texto
python3 etiquetar.py --formato conllu < texto.txt
python3 etiquetar.py --sin-lexico "La falda naranja."    # sin el léxico de colores
python3 etiquetar.py --idioma eng "The sky turned pink."  # otro idioma: eng, fra, por o deu (ver idiomas.md)
```

La tabla trae una palabra por línea: la forma, la UPOS y de dónde salió la etiqueta (`modelo`; `diccionario`, una palabra frecuente que en el corpus tiene casi siempre la misma etiqueta; o `lexico-colores`, cuando el modelo eligió entre las categorías que el léxico de colores permite para esa palabra).

El JSON agrupa las palabras por oración y por token, con la posición de cada token en el texto (`inicio`, `fin`), para colorear el texto original sin reconstruirlo. «del» es un token con dos palabras, «de» (ADP) y «el» (DET), como en Universal Dependencies.

Como biblioteca:

```python
from etiquetador import Etiquetador

et = Etiquetador.cargar()
for token in et.etiquetar("Volvió del mercado para venderlo."):
    print(token.texto, [(p.forma, p.upos) for p in token.palabras])
```

## Qué tan bien etiqueta

Contra la parte de prueba de AnCora (53.622 palabras que el modelo no vio al entrenar), el detalle en [`evaluacion.md`](evaluacion.md):

- **98,35 %** de las palabras con la UPOS correcta.
- 94,0 % en las palabras que no aparecen en el entrenamiento.
- De punta a punta, desde el texto: 99,4 % de las palabras bien partidas y 97,8 % bien partidas y bien etiquetadas (F1).

Lo que más confunde: adjetivo con sustantivo, pronombre con determinante y «que» pronombre con «que» conjunción.

AnCora es prensa, así que también se mide con oraciones de novela, poesía y diálogo y con segunda persona (tú, vos, vosotros), que casi no sale en noticias. El detalle en [`evaluacion-literario.md`](evaluacion-literario.md), con las oraciones y sus fuentes en [`oro/`](oro/LEEME.md):

- **96,25 %** en texto literario.
- **94,58 %** en segunda persona.

**Ojo:** esas oraciones las anotó Claude, no una persona, y son pocas (unas 3.800 palabras), así que la cifra es aproximada. Sigue fallando más que en prensa: mayúsculas al comienzo del verso («Romped» como nombre propio), adjetivos antes del sustantivo en poesía y ortografía andaluza. Las citas de `citas-pos/` se siguen revisando a mano; este etiquetador no basta para publicar una cita sin revisión, y ninguna pieza debe decir que lo hace.

## API web

[`app.py`](app.py) lo sirve por HTTP: `POST /etiquetar` recibe el texto y el idioma y devuelve las mismas oraciones que `--formato json`. Solo biblioteca estándar; `python3 app.py` levanta un servidor de prueba en `http://127.0.0.1:8000`, y en el VPS corre con gunicorn detrás de Nginx, montado con los scripts de [`vps-setup/`](../vps-setup/README.md). Las rutas, los errores, la configuración y los pasos para el VPS están en [`api.md`](api.md).

```sh
curl -s http://127.0.0.1:8000/etiquetar -H 'Content-Type: application/json' \
     -d '{"texto": "The sky turned pink.", "idioma": "eng"}'
```

## Quién lo usa: `citas-pos/`

El revisor automático de [`citas-pos/`](../citas-pos/) lo usa como **segundo etiquetador**: compara las etiquetas puestas a mano en las citas con las que pone esta máquina. `citas-pos/` es PHP sin dependencias, así que no lo llama en cada uso: [`citas-pos/bin/segundo-etiquetador.php`](../citas-pos/bin/segundo-etiquetador.php) corre `etiquetar.py --formato json` una vez por frase en español (el texto por la entrada estándar) y guarda el resultado en [`citas-pos/datos/dinamicos/segundo-etiquetador.json`](../citas-pos/datos/dinamicos/segundo-etiquetador.json), con el nombre del modelo y los primeros dígitos de su SHA-256. `revisar-auto.php` lee ese archivo. Desde la raíz:

```sh
php citas-pos/bin/segundo-etiquetador.php               # etiqueta y reescribe el archivo, y muestra el acuerdo con las etiquetas a mano
php citas-pos/bin/segundo-etiquetador.php --comprobar   # sale con 1 si el archivo guardado no es el que sale
php citas-pos/bin/segundo-etiquetador.php --etiquetador=<carpeta> --python=<ejecutable>   # por omisión, etiquetador-pos/ y python3
```

Ahí cada palabra de la cita va entera, así que una contracción que este etiquetador parte («del», «hacerlo») se queda con la categoría de su primera parte y se anota aparte. El detalle está en [«Segundo etiquetador»](../citas-pos/docs/REVISIONES.md#segundo-etiquetador).

**Si cambias algo de aquí que cambie las etiquetas** (el modelo, el tokenizador o el léxico de colores), corre también `php citas-pos/bin/segundo-etiquetador.php` y sube el archivo que cambie: el workflow de `citas-pos/` corre cuando cambia esta carpeta o el léxico, y falla si el archivo no está al día. Que coincida con las etiquetas a mano no prueba que el etiquetador acierte en otros textos: ver «Ojo» más arriba.

## Cómo se entrena y se evalúa

El corpus no se guarda en el repositorio (53 MB). Se baja con git, en una versión fija, y se compara con `fuentes.sha256`:

```sh
python3 descargar_corpus.py --destino /tmp/ancora
python3 entrenar.py --corpus /tmp/ancora                  # reescribe modelo/spa.json.gz (un minuto y medio)
python3 evaluar.py --corpus /tmp/ancora --escribir        # reescribe evaluacion.md (unos 5 s)
python3 evaluar_literario.py --escribir                   # reescribe evaluacion-literario.md (sin corpus, unos 2 s)
python3 -m unittest -v pruebas                            # sin red, unos 10 s
```

`entrenar.py --comprobar` y `evaluar.py --comprobar` no escriben: fallan si el modelo o el informe guardados no son los que salen. El entrenamiento es determinista (barajado con semilla fija, pesos enteros, gzip sin fecha), así que el mismo corpus y el mismo código dan el mismo archivo byte a byte. La CI ([`pruebas-etiquetador-pos.yml`](../.github/workflows/pruebas-etiquetador-pos.yml)) corre las pruebas en Python 3.10 y 3.14, y en otro job baja el corpus y corre las dos comprobaciones (`entrenar.py --corpus … --comprobar` y `evaluar.py --corpus … --comprobar --minimo 97.5`), que fallan si el modelo o el informe no están al día o si la precisión baja de 97,5 %. Las pruebas sin red comprueban también que `evaluacion-literario.md` esté al día y que no baje de 95 % en literario ni de 93 % en segunda persona. Corre cuando cambia esta carpeta o `Listado-colores/exportes/lexico-ud.tsv`, y esos mismos cambios disparan también el workflow de `citas-pos/` (ver arriba).

Si cambias el código del modelo o del tokenizador, vuelve a entrenar y a evaluar, y sube el modelo, `evaluacion.md` y `evaluacion-literario.md` en el mismo commit. Los otros idiomas se entrenan y evalúan igual, con `--idioma` (ver [`idiomas.md`](idiomas.md)). Si cambias `Listado-colores/exportes/lexico-ud.tsv`, vuelve a evaluar.

## Archivos

| Archivo | Qué es |
|---|---|
| `etiquetar.py` | La línea de comandos. |
| `app.py`, `api.md` | La API web (WSGI) y su documentación. |
| `etiquetador/configuracion.py` | La configuración de la API: idiomas que se ofrecen, tamaño máximo y orígenes CORS, desde variables de entorno. |
| `etiquetador/peticion.py` | Lee y valida una petición a la API (cuerpo con su límite, URL, campos) y define `ErrorPeticion`. |
| `etiquetador/respuesta.py` | Arma las respuestas de la API: el JSON, las cabeceras fijas, CORS y la descripción de cada idioma. |
| `etiquetador/tokenizar.py` | Parte el texto en oraciones, tokens y palabras con las reglas de AnCora: puntuación aparte, números y abreviaturas enteros, «del» y «al» en dos, y los infinitivos y gerundios con pronombres pegados («hacerlo» → «hacer» + «lo») cuando la raíz es un verbo conocido. El imperativo con pronombres («dímelo») no se parte. |
| `etiquetador/perceptron.py` | El modelo: perceptrón promediado de izquierda a derecha (Collins 2002), con rasgos de la palabra, sus sufijos y prefijos, su forma gráfica, las palabras vecinas y las etiquetas ya puestas. En español suma rasgos ampliados: las categorías posibles de cada palabra según el corpus, la ortografía antigua sin tilde («á», «fué») y la palabra al comienzo de la oración. |
| `etiquetador/segunda_persona.py` | Genera por regla, desde los verbos de AnCora, formas de segunda persona que el corpus casi no trae («cantas», «cantaste», «cantáis», «cantás»), para que el modelo las tome como verbo. |
| `etiquetador/idiomas.py` | Los idiomas y el corpus fijado de cada uno (ver [`idiomas.md`](idiomas.md)). |
| `etiquetador/lexico.py` | Carga el léxico de colores de `Listado-colores/exportes/lexico-ud.tsv` (solo español) como restricción: para «rosa» el modelo elige entre ADJ y NOUN. Solo por forma exacta, así que «Rosa» con mayúscula puede seguir siendo un nombre. |
| `etiquetador/etiquetador.py` | Junta tokenizador, modelo y léxico; salidas JSON y CoNLL-U. |
| `etiquetador/conllu.py` | El único lector de archivos CoNLL-U (lo usan el corpus, `oro/` y Porttinari), y comparar las etiquetas de un corpus con las que salen. |
| `etiquetador/linea_de_comandos.py` | Lo que comparten los scripts: la opción `--idioma`, y guardar, comprobar o imprimir un informe. |
| `etiquetador/markdown.py` | Lo que comparten los dos informes de evaluación: porcentajes, miles y tablas Markdown (también la de confusiones y la de fuentes). |
| `modelo/spa.json.gz` | El modelo de español (los demás, `modelo/<código>.json.gz`), con lo que el tokenizador aprendió del corpus. Generado por `entrenar.py`. |
| `evaluacion.md` | La precisión medida en español (la de cada idioma, `evaluacion-<código>.md`). Generado por `evaluar.py`. |
| `oro/`, `evaluar_literario.py`, `evaluacion-literario.md` | Oraciones de texto literario y de segunda persona anotadas a mano, el script que mide contra ellas y su informe. |
| `descargar_corpus.py`, `fuentes.sha256` | Bajan el corpus fijado y lo comprueban. |
| `pruebas/` | Pruebas sin red. |

## Corpus y licencia

El modelo se entrena con **UD_Spanish-AnCora** r2.19 (commit `bdb41b5`), de [Universal Dependencies](https://github.com/UniversalDependencies/UD_Spanish-AnCora), bajo licencia [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/). Es una conversión de AnCora (Taulé, Martí y Recasens, «AnCora: Multilevel Annotated Corpora for Catalan and Spanish», LREC 2008), del CLiC de la Universidad de Barcelona. `modelo/spa.json.gz` es una obra derivada de ese corpus y lleva la misma atribución: si el modelo se distribuye o se usa en el producto, esta atribución tiene que acompañarlo.

## Qué falta

- **Texto que no sea prensa.** Ya se mide (ver «Qué tan bien etiqueta»), pero las oraciones de `oro/` las anotó Claude: falta que una persona las revise, y que haya más. Sumar UD_Spanish-GSD al entrenamiento empeoró las cifras y cambiaría la licencia del modelo a CC BY-SA 4.0.
- **Lema y rasgos** (género, número, tiempo): hoy solo da la UPOS.
- **Más idiomas.** Ya están inglés, francés, portugués y alemán; el árabe quedó fuera por la licencia de sus corpus. Lo que falta y cómo sumar uno, en [`idiomas.md`](idiomas.md).
- **Dónde corre para el usuario:** ya hay una API web en Python ([`api.md`](api.md)), pero falta decidir si el producto la usa, si etiqueta en el navegador o si sigue corriendo el script desde PHP, como `citas-pos/`.
