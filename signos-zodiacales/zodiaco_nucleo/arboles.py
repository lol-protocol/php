"""Los árboles: el calendario celta, el horóscopo de los árboles y los rasgos de los 27 nakshatras."""
from .calendario import _en_rango, _exigir_fecha
from .datos import _copia, cargar_arboles
from .frases import _frase_de, _glosarios

# Tres sistemas distintos que no vienen del mismo sitio ni son antiguos los dos primeros (ver el README).
SISTEMAS_DE_ARBOLES = ("celta", "horoscopo", "nakshatra")


def _arbol(id_arbol):
    return {"id": id_arbol, **cargar_arboles()["arboles"][id_arbol]}


def arbol_celta(fecha):
    """El mes del calendario celta de los árboles (el de Robert Graves, 1948) al que pertenece una fecha.

    Devuelve {"mes": …, "arbol": …}: el mes de los datos (con su letra ogham, sus fechas y sus rasgos) y el árbol
    ({"id", "cientifico", "nombres"}). Son 13 meses de 28 días; el 23 de diciembre no pertenece a ninguno
    (es el «día del año») y devuelve None.
    """
    _exigir_fecha(fecha)
    clave = (fecha.month, fecha.day)
    celta = cargar_arboles()["calendario_celta"]
    if list(clave) == celta["dia_sin_arbol"]:
        return None
    for mes in celta["meses"]:
        if _en_rango(clave, mes["desde"], mes["hasta"]):
            return _copia({"mes": mes, "arbol": _arbol(mes["arbol"])})
    raise LookupError(f"ningún mes celta cubre el {fecha.day:02d}/{fecha.month:02d}")


def arbol_de_fecha(fecha):
    """El árbol del horóscopo de los árboles (el «druídico» o «galo», popular y de creación moderna) de una fecha.

    Devuelve {"arbol": …, "tramo": [[mes, día], [mes, día]], "rasgos": […]}: el árbol, el tramo de fechas que
    contiene a `fecha` (un árbol tiene uno, dos o tres) y las claves de sus rasgos. Cubre todos los días del año.
    """
    _exigir_fecha(fecha)
    clave = (fecha.month, fecha.day)
    for entrada in cargar_arboles()["horoscopo"]:
        for desde, hasta in entrada["tramos"]:
            if _en_rango(clave, desde, hasta):
                return _copia({"arbol": _arbol(entrada["arbol"]), "tramo": [desde, hasta], "rasgos": entrada["rasgos"]})
    raise LookupError(f"ningún árbol cubre el {fecha.day:02d}/{fecha.month:02d}")


def rasgos_de(sistema, clave, idioma):
    """Los rasgos de un mes celta, un árbol del horóscopo o un nakshatra en un idioma, en una frase.

    sistema es "celta" (clave: el id del mes, «beth»), "horoscopo" (clave: el id del árbol, «olivo») o
    "nakshatra" (clave: su id, «ashlesha»). Salen de los glosarios de arboles.json y de espiritus.json.
    """
    if sistema not in SISTEMAS_DE_ARBOLES:
        raise ValueError(f"sistema debe ser uno de {SISTEMAS_DE_ARBOLES}, no {sistema!r}")
    arb = cargar_arboles()
    entradas = (arb["calendario_celta"]["meses"] if sistema == "celta" else arb["horoscopo"] if sistema == "horoscopo"
                else arb["nakshatras"])
    return _frase_de(entradas, "arbol" if sistema == "horoscopo" else "id", clave, idioma, _glosarios(), arb["terminos"], sistema)
