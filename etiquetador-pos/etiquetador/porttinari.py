"""Las diferencias de anotación entre Bosque y los treebanks literarios de Porttinari (portugués).

El modelo de portugués se entrena con UD_Portuguese-Bosque. Los dos treebanks de ficción que
hay con licencia libre, UD_Portuguese-Alienista y UD_Portuguese-PPrincipe, son de Porttinari
(USP) y anotan unas pocas palabras de otra manera. Contadas en las partes de entrenamiento:

- la preposición ante un infinitivo («de fazer», «para ver»): Bosque la marca SCONJ (93 %),
  Porttinari ADP;
- «onde»: Bosque PRON, Porttinari ADV;
- «quando»: Bosque casi siempre ADV, Porttinari SCONJ;
- «milhões», «milhão»: Bosque NUM, Porttinari NOUN.

Para sumar O Alienista al entrenamiento (entrenar.py), `a_bosque` lo pasa a las convenciones de
Bosque, que son las del modelo, salvo «quando», que Bosque también anota SCONJ y se deja como
viene. Para medir (evaluar_literario.py), `equivale` dice si la
etiqueta que puso el modelo es la de Bosque para lo que Porttinari anotó de otro modo: el informe
da las dos cifras, la estricta y la que no cuenta esas diferencias como error.
"""
PREPOSICIONES_INFINITIVO = frozenset({"de", "para", "a", "por", "sem", "até", "em", "ao", "pelo"})
MILLONES = frozenset({"milhões", "milhão"})


def leer(ruta):
    """Oraciones de un CoNLL-U como listas de [forma, upos, rasgos] (sin rangos ni nodos vacíos)."""
    oraciones, actual = [], []
    with open(ruta, encoding="utf-8") as f:
        for linea in f:
            linea = linea.rstrip("\n")
            if not linea:
                if actual:
                    oraciones.append(actual)
                actual = []
                continue
            if linea.startswith("#"):
                continue
            col = linea.split("\t")
            if "-" in col[0] or "." in col[0]:
                continue
            actual.append([col[1], col[3], col[5]])
    if actual:
        oraciones.append(actual)
    return oraciones


def a_bosque(ruta):
    """Las oraciones de un CoNLL-U de Porttinari como (palabras, etiquetas), con las etiquetas de Bosque."""
    salida = []
    for o in leer(ruta):
        for i, (forma, upos, _) in enumerate(o):
            minus = forma.lower()
            if (upos == "ADP" and minus in PREPOSICIONES_INFINITIVO and i + 1 < len(o)
                    and "VerbForm=Inf" in o[i + 1][2]):
                o[i][1] = "SCONJ"
            elif minus == "onde" and upos == "ADV":
                o[i][1] = "PRON"
            elif minus in MILLONES and upos == "NOUN":
                o[i][1] = "NUM"
        salida.append(([p[0] for p in o], [p[1] for p in o]))
    return salida


def equivale(oracion, i, salio):
    """¿`salio` es lo que Bosque pone donde Porttinari anotó la palabra i de `oracion` (de `leer`)?"""
    forma, verdad, _ = oracion[i]
    minus = forma.lower()
    siguiente = oracion[i + 1][2] if i + 1 < len(oracion) else ""
    return (
        (verdad, salio) == ("ADP", "SCONJ") and minus in PREPOSICIONES_INFINITIVO and "VerbForm=Inf" in siguiente
        or (verdad, salio) == ("ADV", "PRON") and minus == "onde"
        or (verdad, salio) == ("SCONJ", "ADV") and minus == "quando"
        or (verdad, salio) == ("NOUN", "NUM") and minus in MILLONES
    )
