"""Exportes para procesamiento del lenguaje: patrones de spaCy, léxico en Universal Dependencies y ejemplos CoNLL-U."""
import csv
import io
import re
from md import orden_idiomas
from exportes_colores import _json, filas_gazetteer


# Las únicas características de lexico-basico.csv que son de Universal Dependencies (las demás, como Terminacion o
# region, son rasgos propios del proyecto y no pasan a feats).
RASGOS_UD = {"Animacy", "Gender", "Number"}


COLUMNAS_LEXICO_UD = ["forma", "lema", "upos", "feats", "idioma", "concepto"]


ETIQUETA_SPACY = "COLOR"


def spacy_patrones(d, filas=None):
    """{código: texto JSONL} con un patrón de EntityRuler de spaCy por cada forma de cada idioma, sacadas del gazetteer.

    El patrón es el texto de la forma (spaCy lo parte con el tokenizador del idioma del texto) y `id` lleva el concepto
    (el id del color CSS o del léxico); si la forma sirve para más de uno van separados por «;» y en orden alfabético.
    """
    conceptos = {}
    for forma, idioma, _, _, concepto, *_ in (filas_gazetteer(d) if filas is None else filas):
        conceptos.setdefault(idioma, {}).setdefault(forma, set()).add(concepto)
    return {codigo: "".join(
        _json({"label": ETIQUETA_SPACY, "pattern": forma, "id": ";".join(sorted(ids))}) + "\n"
        for forma, ids in conceptos[codigo].items()) for codigo, _ in d["idiomas"]}


def _feats_ud(rasgos):
    """Los rasgos del léxico («Gender=Fem;Number=Sing») como FEATS de CoNLL-U («Gender=Fem|Number=Sing», en orden alfabético) o «_»."""
    pares = [par for par in rasgos.split(";") if par]
    if not pares or any(par.split("=")[0] not in RASGOS_UD for par in pares):
        return "_"
    return "|".join(sorted(pares))


def lexico_ud(d):
    """Texto TSV con una fila (forma, lema, upos, feats, idioma, concepto) por cada forma con categoría gramatical.

    Salen las formas base de categorias.csv con cada una de sus categorías, las flexiones de esas palabras que trae
    lexico-basico.csv (solo como ADJ: los datos no dicen si la lectura de sustantivo se flexiona igual) y las formas
    flexionadas que salen en las frases de ejemplo (`ocurrencia`). Un nombre propio va con su mayúscula inicial.
    """
    flexiones = {}
    for f in d["lexico"]:
        if f["tipo"] == "flexion":
            flexiones.setdefault((f["idioma"], f["concepto"]), []).append((f["forma"], _feats_ud(f["rasgos"])))
    filas = set()
    for f in d["categorias"]:
        idioma, concepto, forma, categoria, ocurrencia = (f[c] for c in ("idioma", "concepto", "forma", "categoria", "ocurrencia"))
        base = ocurrencia if categoria == "PROPN" else forma
        filas.add((base, base, categoria, "_", idioma, concepto))
        if categoria != "PROPN" and ocurrencia.casefold() != forma.casefold():
            filas.add((ocurrencia.lower(), forma, categoria, "_", idioma, concepto))
        if categoria == "ADJ":
            filas.update((flexion, forma, "ADJ", feats, idioma, concepto) for flexion, feats in flexiones.get((idioma, concepto), []))
    orden_idioma = orden_idiomas(d["idiomas"])
    orden_upos = {u: n for n, u in enumerate(("ADJ", "NOUN", "PROPN", "VERB"))}
    ordenadas = sorted(filas, key=lambda r: (orden_idioma[r[4]], r[0].casefold(), r[0], r[1], orden_upos[r[2]], r[3], r[5]))
    salida = io.StringIO()
    escritor = csv.writer(salida, delimiter="\t", lineterminator="\n", quoting=csv.QUOTE_NONE, escapechar="\\")
    escritor.writerow(COLUMNAS_LEXICO_UD)
    escritor.writerows(ordenadas)
    return salida.getvalue()


def ejemplos_conllu(d):
    """Las frases de ejemplo de categorias.csv en CoNLL-U, con anotada solo la palabra de color (UPOS y lema).

    Las demás palabras llevan «_» en todas las columnas, así que el archivo no pasa el validador de Universal
    Dependencies: sirve para comprobar qué categoría da un etiquetador a la palabra de color. La separación en tokens es
    simple (cada grupo de letras y dígitos, y cada signo suelto); `categorias.py` exige que la ocurrencia sea uno de ellos.
    """
    bloques = []
    for f in d["categorias"]:
        texto = f["ejemplo"]
        fichas = list(re.finditer(r"\w+|[^\w\s]", texto))
        lema = f["ocurrencia"] if f["categoria"] == "PROPN" else f["forma"]
        lineas = [f"# sent_id = {f['idioma']}-{f['concepto']}-{f['categoria']}", f"# text = {texto}"]
        for n, ficha in enumerate(fichas, start=1):
            pegada = n < len(fichas) and fichas[n].start() == ficha.end()
            marcada = ficha.group() == f["ocurrencia"]
            columnas = [str(n), ficha.group(), lema if marcada else "_", f["categoria"] if marcada else "_",
                        "_", "_", "_", "_", "_", "SpaceAfter=No" if pegada else "_"]
            lineas.append("\t".join(columnas))
        bloques.append("\n".join(lineas) + "\n")
    return "\n".join(bloques) + "\n"  # el último bloque también termina en línea vacía


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
