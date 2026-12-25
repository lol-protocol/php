"""Secciones de las fichas."""
import zodiaco
from generar_exportar import publicos
from generar_fichas_base import _fechas, _fila


def _terminos_en(terminos, codigo):
    """{clave: texto} de un bloque de términos, en un idioma."""
    return {clave: por_idioma[codigo] for clave, por_idioma in terminos.items()}


def _seccion(titulo, nota, columnas, filas):
    """Una sección de la ficha: título, nota y una tabla de Markdown."""
    return [f"## {titulo}", "", nota, "", _fila(*columnas), _fila(*["---"] * len(columnas)), *(_fila(*f) for f in filas), ""]


def seccion_de_espiritus(codigo):
    """Las dos tablas al final de cada ficha: los 72 ángeles y los 72 demonios, en el idioma de la ficha."""
    esp = zodiaco.cargar_espiritus()
    t = _terminos_en(esp["terminos"], codigo)
    tramos = [_fechas(*tramo) for s in zodiaco._signos_de("occidental", zodiaco.cargar_datos())
              for tramo in zodiaco.tramos_de_espiritus(s["id"])]
    angeles = [
        (n, a["nombre"], t[f"coro_{zodiaco.CHOROS[(n - 1) // 8]}"], tramos[n - 1], zodiaco.cualidades_de("angel", n, codigo))
        for a in esp["angeles"] for n in [a["numero"]]
    ]
    demonios = [
        (n, d["nombre"], " / ".join(t[f"rango_{r}"] for r in d["rangos"]), "—" if d["legiones"] is None else d["legiones"],
         tramos[n - 1], zodiaco.cualidades_de("demonio", n, codigo))
        for d in esp["demonios"] for n in [d["numero"]]
    ]
    return (_seccion(t["angeles_titulo"], t["angeles_nota"],
                     ("#", t["col_nombre"], t["col_coro"], t["col_tramo"], t["col_cualidades"]), angeles)
            + _seccion(t["demonios_titulo"], t["demonios_nota"],
                       ("#", t["col_nombre"], t["col_rango"], t["col_legiones"], t["col_tramo"], t["col_cualidades"]), demonios))


def seccion_de_arboles(codigo):
    """Las tres tablas de árboles al final de cada ficha: el calendario celta, el horóscopo y los nakshatras."""
    arb = zodiaco.cargar_arboles()
    t = _terminos_en(arb["terminos"], codigo)

    def arbol(id_arbol):
        """El nombre del árbol en el idioma de la ficha y su nombre científico."""
        a = arb["arboles"][id_arbol]
        return zodiaco.mayuscula_inicial(a["nombres"][codigo], codigo), f"*{a['cientifico']}*"

    celta = [(n, *arbol(m["arbol"]), m["ogham"], _fechas(m["desde"], m["hasta"]), zodiaco.rasgos_de("celta", m["id"], codigo))
             for n, m in enumerate(arb["calendario_celta"]["meses"], 1)]
    horoscopo = [(*arbol(h["arbol"]), " · ".join(_fechas(*tramo) for tramo in h["tramos"]), zodiaco.rasgos_de("horoscopo", h["arbol"], codigo))
                 for h in arb["horoscopo"]]
    nakshatras = [(n["numero"], n["nombre"], n["arbol"] + (" \\*" if n["variable"] else ""), f"*{n['cientifico']}*",
                   zodiaco.rasgos_de("nakshatra", n["id"], codigo)) for n in arb["nakshatras"]]
    return (_seccion(t["celta_titulo"], t["celta_nota"],
                     ("#", t["col_arbol"], t["col_cientifico"], t["col_ogham"], t["col_fechas"], t["col_rasgos"]), celta)
            + [t["dia_nota"], ""]
            + _seccion(t["horoscopo_titulo"], t["horoscopo_nota"],
                       (t["col_arbol"], t["col_cientifico"], t["col_fechas"], t["col_rasgos"]), horoscopo)
            + _seccion(t["nakshatra_titulo"], t["nakshatra_nota"],
                       ("#", t["col_nakshatra"], t["col_arbol"], t["col_cientifico"], t["col_rasgos"]), nakshatras)
            + [t["variable_nota"].replace("*", "\\*", 1), ""])


def seccion_de_numerologia(codigo):
    """La tabla de numerología al final de cada ficha: los 12 números del camino de vida y sus rasgos."""
    num = zodiaco.cargar_numerologia()
    t = _terminos_en(num["terminos"], codigo)
    return _seccion(t["titulo"], t["nota"], (t["col_numero"], t["col_rasgos"]),
                    [(n["numero"], zodiaco.rasgos_de_numero(n["numero"], codigo)) for n in num["numeros"]])


__all__ = publicos(globals())
