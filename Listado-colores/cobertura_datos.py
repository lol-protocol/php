"""Qué falta o choca en los datos: propuestas de IA, huecos del léxico, colisiones de nombres y lemas compartidos."""



# Un lema con este rasgo lo propuso un asistente de IA y ningún hablante nativo lo ha revisado.
ORIGEN_IA = "origen=ia"


def propuestas_ia(lexico):
    """[(idioma, concepto, lema)] de los lemas propuestos por IA sin revisar, en el orden del archivo."""
    return [(f["idioma"], f["concepto"], f["forma"]) for f in lexico if f["tipo"] == "lema" and f["rasgos"] == ORIGEN_IA]


def huecos_lexico(idiomas, lexico, conceptos):
    """{código: [conceptos del léxico sin lema en ese idioma]}, solo los idiomas con huecos."""
    con_lema = {(f["idioma"], f["concepto"]) for f in lexico if f["tipo"] == "lema"}
    huecos = {c: [k for k in conceptos if (c, k) not in con_lema] for c, _ in idiomas}
    return {c: lista for c, lista in huecos.items() if lista}


def colisiones_nombres(idiomas, anotada):
    """{código: [(nombre, [colores CSS con hex distinto que se llaman así])]}: un mismo nombre para colores que no son el mismo."""
    resultado = {}
    for codigo, _ in idiomas:
        por_nombre = {}
        for f in anotada:
            nombre = f["forma_natural_en"] if codigo == "en" else f[f"nombre_{codigo}"]
            por_nombre.setdefault(nombre.casefold(), []).append(f)
        casos = [(lista[0]["forma_natural_en"] if codigo == "en" else lista[0][f"nombre_{codigo}"], [f["nombre_ingles"] for f in lista])
                 for lista in por_nombre.values() if len({f["hex"] for f in lista}) > 1]
        if casos:
            resultado[codigo] = sorted(casos, key=lambda c: c[0].casefold())
    return resultado


def lemas_compartidos(idiomas, lexico, hex_concepto):
    """{código: [(lema, [conceptos])]}: un lema del léxico que sirve a conceptos de distinto hex (violet para purple y violet)."""
    resultado = {}
    for codigo, _ in idiomas:
        por_lema = {}
        for f in lexico:
            if f["idioma"] == codigo and f["tipo"] == "lema":
                por_lema.setdefault(f["forma"].casefold(), []).append(f)
        casos = [(lista[0]["forma"], [f["concepto"] for f in lista]) for lista in por_lema.values()
                 if len({hex_concepto[f["concepto"]] for f in lista}) > 1]
        if casos:
            resultado[codigo] = sorted(casos, key=lambda c: c[0].casefold())
    return resultado


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
