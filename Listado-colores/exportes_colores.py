"""El gazetteer de colores (forma, idioma, concepto y hex), en filas y como TSV."""
from md import orden_idiomas, tsv
from normalizacion import normalizar


# Orden de las fuentes en el gazetteer y significado de cada una.
FUENTES = ["css", "lexico"]


# forma_normalizada va al final: quien lea las columnas por posición sigue leyendo las mismas.
# hex_cotidiano, el último, es el matiz de uso corriente del concepto (vacío si no hay uno curado); ver README.
# categorias, aún más al final, es la lista de categorías gramaticales (UPOS) de la forma, separadas por comas.
COLUMNAS_GAZETTEER = ["forma", "idioma", "fuente", "tipo", "concepto", "hex", "rasgos", "forma_normalizada", "categorias", "hex_cotidiano"]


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
    return tsv(COLUMNAS_GAZETTEER, filas_gazetteer(d) if filas is None else filas)


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
