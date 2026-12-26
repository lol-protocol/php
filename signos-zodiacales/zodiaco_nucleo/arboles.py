"""Los árboles: el calendario celta, el horóscopo de los árboles y los rasgos de los 27 nakshatras."""
from .calendario import _el_que_cubre
from .datos import _copia, cargar_arboles
from .frases import _frase_de, _glosarios
from .validacion import _exigir_fecha, _exigir_uno_de

# Tres sistemas distintos que no vienen del mismo sitio ni son antiguos los dos primeros (ver el README).
SISTEMAS_DE_ARBOLES = ("celta", "horoscopo", "nakshatra")


def _arbol(id_arbol):
    return {"id": id_arbol, **cargar_arboles()["arboles"][id_arbol]}


def _entradas_de(sistema, arb):
    """Las entradas de un sistema de árboles: los 13 meses celtas, los 21 árboles del horóscopo o los 27 nakshatras."""
    if sistema == "celta":
        return arb["calendario_celta"]["meses"]
    return arb["horoscopo" if sistema == "horoscopo" else "nakshatras"]


def _campo_clave_de(sistema):
    """El campo que identifica una entrada: el árbol en el horóscopo y el id en los otros dos."""
    return "arbol" if sistema == "horoscopo" else "id"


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
    mes = _el_que_cubre(clave, ((m["desde"], m["hasta"], m) for m in celta["meses"]), "ningún mes celta")
    return _copia({"mes": mes, "arbol": _arbol(mes["arbol"])})


def arbol_de_fecha(fecha):
    """El árbol del horóscopo de los árboles (el «druídico» o «galo», popular y de creación moderna) de una fecha.

    Devuelve {"arbol": …, "tramo": [[mes, día], [mes, día]], "rasgos": […]}: el árbol, el tramo de fechas que
    contiene a `fecha` (un árbol tiene uno, dos o tres) y las claves de sus rasgos. Cubre todos los días del año.
    """
    _exigir_fecha(fecha)
    tramos = ((*tramo, (entrada, tramo)) for entrada in cargar_arboles()["horoscopo"] for tramo in entrada["tramos"])
    entrada, tramo = _el_que_cubre((fecha.month, fecha.day), tramos, "ningún árbol")
    return _copia({"arbol": _arbol(entrada["arbol"]), "tramo": tramo, "rasgos": entrada["rasgos"]})


def rasgos_de(sistema, clave, idioma):
    """Los rasgos de un mes celta, un árbol del horóscopo o un nakshatra en un idioma, en una frase.

    sistema es "celta" (clave: el id del mes, «beth»), "horoscopo" (clave: el id del árbol, «olivo») o
    "nakshatra" (clave: su id, «ashlesha»). Salen de los glosarios de arboles.json y de espiritus.json.
    """
    _exigir_uno_de("sistema", sistema, SISTEMAS_DE_ARBOLES)
    arb = cargar_arboles()
    return _frase_de(_entradas_de(sistema, arb), _campo_clave_de(sistema), clave, idioma, _glosarios(), arb["terminos"], sistema)
