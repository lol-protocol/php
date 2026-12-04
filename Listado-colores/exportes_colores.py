"""Exportes de colores: colores.jsonl y el gazetteer (forma, idioma, concepto y hex)."""
import csv
import io
import json
from md import orden_idiomas
from normalizacion import normalizar


# Orden de las fuentes en el gazetteer y significado de cada una.
FUENTES = ["css", "lexico"]


# forma_normalizada va al final: quien lea las columnas por posición sigue leyendo las mismas.
# hex_cotidiano, el último, es el matiz de uso corriente del concepto (vacío si no hay uno curado); ver README.
# categorias, aún más al final, es la lista de categorías gramaticales (UPOS) de la forma, separadas por comas.
COLUMNAS_GAZETTEER = ["forma", "idioma", "fuente", "tipo", "concepto", "hex", "rasgos", "forma_normalizada", "categorias", "hex_cotidiano"]


def _json(objeto):
    return json.dumps(objeto, ensure_ascii=False, separators=(",", ":"))


def _rgb(color):
    return [int(color[i:i + 2], 16) for i in (1, 3, 5)]


def colores_jsonl(d):
    """Una línea JSON por color CSS, con todo lo que se sabe de él en los 30 idiomas."""
    codigos = [c for c, _ in d["idiomas"]]
    gramaticales = {}
    for f in d["categorias"]:
        gramaticales.setdefault(f["concepto"], {}).setdefault(f["idioma"], []).append(
            {"forma": f["forma"], "categoria": f["categoria"], "ocurrencia": f["ocurrencia"], "ejemplo": f["ejemplo"]})
    lexico_por_concepto = {}
    for f in d["lexico"]:
        lexico_por_concepto.setdefault(f["concepto"], {}).setdefault(f["idioma"], []).append(
            {"forma": f["forma"], "tipo": f["tipo"], "rasgos": f["rasgos"]})
    culturales = {}
    for f in d["culturales"]:
        culturales.setdefault(f["color"], []).append(
            {"ambito": f["ambito"], "matiz": f["matiz"], "solidez": f["solidez"],
             "referencias": [i for i in f["referencias"].split(";") if i]})
    # Los alias (mismo hex: gray y grey) comparten las categorías de sus palabras.
    for nombre, otros in d["alias"].items():
        for otro, _ in otros:
            for idioma, lista in gramaticales.get(otro, {}).items():
                gramaticales.setdefault(nombre, {}).setdefault(idioma, lista)
    lineas = []
    for f in d["anotada"]:
        nombre = f["nombre_ingles"]
        e = d["evidencia"][nombre]
        natural = f["forma_natural_en"]
        objeto = {
            "id": nombre,
            "hex": f["hex"],
            "rgb": _rgb(f["hex"]),
            "forma_natural_en": natural,
            "forma_con_guion_en": natural.replace(" ", "-"),
            "alias": [{"id": otro, "tipo": tipo} for otro, tipo in d["alias"][nombre]],
            "nombres": {c: (natural if c == "en" else f[f"nombre_{c}"]) for c in codigos},
            "significados": {
                c: {"psicologico": f["significado_psicologico"], "mistico": f["significado_mistico"]} if c == "es"
                else dict(zip(("psicologico", "mistico"), d["significados"][(c, nombre)]))
                for c in codigos
            },
            "evidencia": {
                "psicologico": {"base": e["base_psicologico"],
                                "referencias": [i for i in e["referencias_psicologico"].split(";") if i]},
                "mistico": {"base": e["base_mistico"],
                            "referencias": [i for i in e["referencias_mistico"].split(";") if i]},
            },
            "culturales": culturales.get(nombre, []),
            "lexico": lexico_por_concepto.get(nombre, {}),
            "categorias": gramaticales.get(nombre, {}),
        }
        lineas.append(_json(objeto))
    return "\n".join(lineas) + "\n"


def filas_gazetteer(d):
    """Todas las formas de superficie conocidas (sin la lista completa) con su concepto y hex."""
    filas = []
    for f in d["anotada"]:
        nombre, color = f["nombre_ingles"], f["hex"]
        natural = f["forma_natural_en"]
        filas.append((nombre, "en", "css", "identificador", nombre, color, ""))
        filas.append((natural, "en", "css", "forma_natural", nombre, color, ""))
        if " " in natural:
            filas.append((natural.replace(" ", "-"), "en", "css", "forma_con_guion", nombre, color, ""))
        for codigo, _ in d["idiomas"]:
            if codigo != "en":
                filas.append((f[f"nombre_{codigo}"], codigo, "css", "nombre", nombre, color, ""))
    for f in d["lexico"]:
        filas.append((f["forma"], f["idioma"], "lexico", f["tipo"], f["concepto"], d["hex_concepto"][f["concepto"]], f["rasgos"]))
    orden_idioma = orden_idiomas(d["idiomas"])
    orden_fuente = {fuente: n for n, fuente in enumerate(FUENTES)}
    # Se descartan las filas idénticas (por ejemplo, un nombre CSS que coincide con la forma natural).
    unicas = sorted(set(filas), key=lambda r: (r[0].casefold(), r[0], orden_idioma[r[1]], orden_fuente[r[2]], r[3], r[4], r[6]))
    # Una forma tiene las categorías que dice categorias.csv para ella y su hex: así los alias (gray y grey) las comparten.
    hexes = {f["nombre_ingles"]: f["hex"] for f in d["anotada"]} | d["hex_concepto"]
    categorias, aportó = {}, {}
    for f in d["categorias"]:
        clave = (f["idioma"], f["forma"], hexes[f["concepto"]])
        if aportó.setdefault(clave, f["concepto"]) == f["concepto"]:  # si dos alias traen lo mismo, cuenta el primero
            categorias.setdefault(clave, []).append(f["categoria"])
    return [fila + (normalizar(fila[0], fila[1]), ",".join(categorias.get((fila[1], fila[0], fila[5]), [])),
                                  d["hex_cotidiano"].get(fila[4], "")) for fila in unicas]


def gazetteer_tsv(d, filas=None):
    """El gazetteer como TSV. `filas` son las de filas_gazetteer(d) si ya se calcularon (ordenarlas cuesta)."""
    salida = io.StringIO()
    escritor = csv.writer(salida, delimiter="\t", lineterminator="\n", quoting=csv.QUOTE_NONE, escapechar="\\")
    escritor.writerow(COLUMNAS_GAZETTEER)
    escritor.writerows(filas_gazetteer(d) if filas is None else filas)
    return salida.getvalue()


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
