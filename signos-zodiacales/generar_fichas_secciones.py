"""Secciones de las fichas."""
import zodiaco
from generar_fichas_base import _dia, _fila


def seccion_de_espiritus(codigo):
    """Las dos tablas al final de cada ficha: los 72 ángeles y los 72 demonios, en el idioma de la ficha."""
    esp = zodiaco.cargar_espiritus()
    t = {k: v[codigo] for k, v in esp["terminos"].items()}
    occidentales = [s["id"] for s in zodiaco.cargar_datos()["signos"] if s["tipo"] == "occidental"]
    tramos = [t_ for i in occidentales for t_ in zodiaco.tramos_de_espiritus(i)]

    def fechas(numero):
        desde, hasta = tramos[numero - 1]
        return f"{_dia(desde)} – {_dia(hasta)}"

    lineas = [f"## {t['angeles_titulo']}", "", t["angeles_nota"], "",
              _fila("#", t["col_nombre"], t["col_coro"], t["col_tramo"], t["col_cualidades"]), "| --- | --- | --- | --- | --- |"]
    for a in esp["angeles"]:
        coro = t[f"coro_{zodiaco.CHOROS[(a['numero'] - 1) // 8]}"]
        lineas.append(_fila(a["numero"], a["nombre"], coro, fechas(a["numero"]), zodiaco.cualidades_de("angel", a["numero"], codigo)))
    lineas += ["", f"## {t['demonios_titulo']}", "", t["demonios_nota"], "",
               _fila("#", t["col_nombre"], t["col_rango"], t["col_legiones"], t["col_tramo"], t["col_cualidades"]),
               "| --- | --- | --- | --- | --- | --- |"]
    for d in esp["demonios"]:
        rangos = " / ".join(t[f"rango_{r}"] for r in d["rangos"])
        legiones = "—" if d["legiones"] is None else d["legiones"]
        lineas.append(_fila(d["numero"], d["nombre"], rangos, legiones, fechas(d["numero"]), zodiaco.cualidades_de("demonio", d["numero"], codigo)))
    return lineas + [""]


def seccion_de_arboles(codigo):
    """Las tres tablas de árboles al final de cada ficha: el calendario celta, el horóscopo y los nakshatras."""
    arb = zodiaco.cargar_arboles()
    t = {k: v[codigo] for k, v in arb["terminos"].items()}

    def nombre(id_arbol):
        return zodiaco.mayuscula_inicial(arb["arboles"][id_arbol]["nombres"][codigo], codigo)

    def cientifico(texto):
        return f"*{texto}*"

    def rango(desde, hasta):
        return f"{_dia(desde)} – {_dia(hasta)}"

    lineas = [f"## {t['celta_titulo']}", "", t["celta_nota"], "",
              _fila("#", t["col_arbol"], t["col_cientifico"], t["col_ogham"], t["col_fechas"], t["col_rasgos"]),
              "| --- | --- | --- | --- | --- | --- |"]
    for n, m in enumerate(arb["calendario_celta"]["meses"], 1):
        lineas.append(_fila(n, nombre(m["arbol"]), cientifico(arb["arboles"][m["arbol"]]["cientifico"]), m["ogham"],
                            rango(m["desde"], m["hasta"]), zodiaco.rasgos_de("celta", m["id"], codigo)))
    lineas += ["", t["dia_nota"], "",
               f"## {t['horoscopo_titulo']}", "", t["horoscopo_nota"], "",
               _fila(t["col_arbol"], t["col_cientifico"], t["col_fechas"], t["col_rasgos"]), "| --- | --- | --- | --- |"]
    for h in arb["horoscopo"]:
        lineas.append(_fila(nombre(h["arbol"]), cientifico(arb["arboles"][h["arbol"]]["cientifico"]),
                            " · ".join(rango(d, f) for d, f in h["tramos"]), zodiaco.rasgos_de("horoscopo", h["arbol"], codigo)))
    lineas += ["", f"## {t['nakshatra_titulo']}", "", t["nakshatra_nota"], "",
               _fila("#", t["col_nakshatra"], t["col_arbol"], t["col_cientifico"], t["col_rasgos"]), "| --- | --- | --- | --- | --- |"]
    for n in arb["nakshatras"]:
        lineas.append(_fila(n["numero"], n["nombre"], n["arbol"] + (" \\*" if n["variable"] else ""), cientifico(n["cientifico"]),
                            zodiaco.rasgos_de("nakshatra", n["id"], codigo)))
    return lineas + ["", t["variable_nota"].replace("*", "\\*", 1), ""]


def seccion_de_numerologia(codigo):
    """La tabla de numerología al final de cada ficha: los 12 números del camino de vida y sus rasgos."""
    num = zodiaco.cargar_numerologia()
    t = {k: v[codigo] for k, v in num["terminos"].items()}
    lineas = [f"## {t['titulo']}", "", t["nota"], "", _fila(t["col_numero"], t["col_rasgos"]), "| --- | --- |"]
    for n in num["numeros"]:
        lineas.append(_fila(n["numero"], zodiaco.rasgos_de_numero(n["numero"], codigo)))
    return lineas + [""]


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
