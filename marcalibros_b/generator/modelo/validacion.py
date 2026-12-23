"""Validar un diseño y la marca contra sus esquemas JSON (datos/estaticos/esquemas/)."""
from functools import cache

from jsonschema import Draft202012Validator, FormatChecker
from nucleo.escena import es_uno_a_siete
from nucleo.rutas import ESQUEMAS, cargar_json


@cache
def validador_de_esquema(nombre):
    esquema = cargar_json(ESQUEMAS / f"{nombre}.schema.json")
    return Draft202012Validator(esquema, format_checker=FormatChecker())


def errores_de_esquema(nombre, doc):
    return [f"{'/'.join(map(str, e.absolute_path)) or '(raíz)'}: {e.message}"
            for e in sorted(validador_de_esquema(nombre).iter_errors(doc), key=lambda e: list(map(str, e.absolute_path)))]


def validar_diseno(doc, piezas=None):
    """Errores del diseño. Con `piezas` (ids del manifest) también comprueba que las
    referencias a piezas existan y que los recortes de imagen sean 1:7."""
    errores = errores_de_esquema("diseno", doc)
    if errores:
        return errores
    if doc["origen"] == "catalogo" and doc["id"] != f"cat:{doc['pieza']}":
        errores.append("el id no coincide con la pieza")
    if piezas is not None:
        refs = [doc["pieza"]] if doc["origen"] == "catalogo" else []
        fondo = doc.get("receta", {}).get("fondo", {})
        if fondo.get("tipo") == "plantilla":
            refs.append(fondo["pieza"])
        errores += [f"pieza inexistente: {r}" for r in refs if r not in piezas]
    rec = doc.get("receta", {}).get("fondo", {}).get("recorte")
    if rec and not es_uno_a_siete(rec["ancho"], rec["alto"]):
        errores.append(f"el recorte no es 1:7 ({rec['ancho']}×{rec['alto']})")
    return errores


def validar_marca(doc):
    errores = errores_de_esquema("marca", doc)
    if not errores and doc["posicion"]["fin"] < doc["posicion"]["inicio"]:
        errores.append("posicion: fin anterior a inicio")
    return errores
