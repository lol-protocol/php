"""Los 72 ángeles del Shem ha-Mephorash y los 72 demonios de la Goetia."""
import re
import unicodedata

from .datos import _copia, _exigir_posicion, cargar_datos, cargar_espiritus
from .frases import _frase_de
from .occidental import _signo_occidental, _signo_occidental_por_id
from .tramos import _largos_de_espiritus, _tramo_que_contiene, _tramos_del_signo
from .validacion import _exigir_entero, _exigir_uno_de

# Cada uno se atribuye a un tramo de 5° del zodiaco tropical: seis por signo, desde Aries. Aquí cada signo se
# parte en seis tramos de fechas casi iguales (los primeros se llevan el día que sobre en los signos de 31 o 32
# días), los mismos todos los años. Un ángel y el demonio del mismo número comparten tramo.

# Los 72 ángeles van de ocho en ocho en nueve coros, de los Serafines a los Ángeles. Las Potestades (33–40) van antes que
# las Virtudes (41–48), como en la tabla de Wikipedia: el orden de Dionisio, con las Virtudes antes, no es el de los 72.
COROS = ("serafines", "querubines", "tronos", "dominaciones", "potestades", "virtudes", "principados",
         "arcangeles", "angeles")
CHOROS = COROS  # @deprecated desde 1.5.0: estaba mal escrito; usa COROS
TIPOS_DE_ESPIRITU = ("angel", "demonio")

# La lista de espiritus.json donde está cada tipo.
_LISTAS = {"angel": "angeles", "demonio": "demonios"}
RANGOS = ("rey", "duque", "principe", "marques", "conde", "presidente", "caballero")


def tramos_de_espiritus(id_signo, anio=None, datos=None):
    """Los seis tramos de un signo occidental como [[mes, día] desde, [mes, día] hasta].

    Los ángeles y demonios del signo son los seis números que empiezan en (posición del signo × 6 + 1):
    Aries tiene del 1 al 6, Tauro del 7 al 12… Son los mismos todos los años: el 29/02 cuenta con el 28/02. El
    parámetro `anio` está @deprecated desde 1.3.1: antes elegía el año de las fechas y ahora no cambia nada (se
    sigue comprobando que sea un entero, para no romper quien lo pasaba).
    """
    if anio is not None:
        _exigir_entero("anio", anio)
    datos = datos or cargar_datos()
    return _tramos_del_signo(_signo_occidental_por_id(id_signo, datos), "tropical", _largos_de_espiritus)


def _coro_de(numero):
    """El coro del ángel de un número (1 a 72): van de ocho en ocho."""
    return COROS[(numero - 1) // 8]


def _espiritu_de_fecha(fecha, datos):
    """(número 1–72, signo, [desde, hasta] del tramo) de una fecha, en el zodiaco tropical."""
    signo = _signo_occidental(fecha, "tropical", datos)
    tramos = _tramos_del_signo(signo, "tropical", _largos_de_espiritus)
    k = _tramo_que_contiene(fecha, tramos)
    return _exigir_posicion(signo["id"], "occidental", datos) * 6 + k + 1, signo, tramos[k]


def angel_de_fecha(fecha, datos=None):
    """El ángel del Shem ha-Mephorash que rige una fecha (zodiaco tropical).

    Devuelve {"angel": …, "signo": …, "coro": …, "tramo": [[mes, día], [mes, día]]}: el ángel y el signo son
    los diccionarios de los datos, el coro es uno de COROS y el tramo, las fechas de ese ángel (el 29/02 cuenta
    con el 28/02). Las fechas son aproximadas, como las de los signos.
    """
    datos = datos or cargar_datos()
    numero, signo, tramo = _espiritu_de_fecha(fecha, datos)
    return _copia({"angel": cargar_espiritus()["angeles"][numero - 1], "signo": signo,
                   "coro": _coro_de(numero), "tramo": tramo})


def demonio_de_fecha(fecha, datos=None):
    """El demonio de la Goetia que se atribuye a una fecha: el del mismo número que su ángel.

    Devuelve {"demonio": …, "signo": …, "tramo": [[mes, día], [mes, día]]}. Esa correspondencia es del
    esoterismo moderno, no de los grimorios.
    """
    datos = datos or cargar_datos()
    numero, signo, tramo = _espiritu_de_fecha(fecha, datos)
    return _copia({"demonio": cargar_espiritus()["demonios"][numero - 1], "signo": signo, "tramo": tramo})


def clave_de_nombre(nombre):
    """El nombre sin mayúsculas, acentos, guiones ni espacios: «Nith-Haiah» y «nithhaiah» son la misma clave."""
    if not isinstance(nombre, str):
        raise TypeError(f"el nombre debe ser str, no {type(nombre).__name__}")
    return re.sub(r"[^a-z]", "", unicodedata.normalize("NFKD", nombre.lower()).encode("ascii", "ignore").decode())


def _nombres_de(entrada):
    """El nombre de un ángel o demonio y sus grafías alternativas, en una lista."""
    return [entrada["nombre"], *entrada.get("alias", [])]


def espiritu_por_nombre(nombre):
    """El ángel o el demonio que lleva ese nombre o una de sus grafías alternativas, o None si ninguno.

    Devuelve {"tipo": "angel" | "demonio", "entrada": …}; «entrada» es el diccionario de los datos. La búsqueda
    ignora mayúsculas, acentos, guiones y espacios. Las grafías alternativas están en el campo «alias» (la tabla
    de Reuchlin escribe «Jelial» donde otros escriben «Jeliel»).
    """
    clave = clave_de_nombre(nombre)
    if clave:
        datos = cargar_espiritus()
        for tipo, lista in _LISTAS.items():
            for entrada in datos[lista]:
                if clave in (clave_de_nombre(n) for n in _nombres_de(entrada)):
                    return _copia({"tipo": tipo, "entrada": entrada})
    return None


def cualidades_de(tipo, numero, idioma):
    """Las cualidades de un ángel o demonio en un idioma, en una frase: «Construcción, protección, nobleza».

    tipo es "angel" o "demonio"; numero, de 1 a 72. Las cualidades salen del glosario de espiritus.json, así
    que cada una se dice igual en todas las fichas.
    """
    _exigir_uno_de("tipo", tipo, TIPOS_DE_ESPIRITU)
    _exigir_entero("numero", numero)
    if not 1 <= numero <= 72:
        raise ValueError(f"numero debe estar entre 1 y 72, no {numero}")
    esp = cargar_espiritus()
    return _frase_de(esp[_LISTAS[tipo]], "numero", numero, idioma, [esp["cualidades"]], esp["terminos"], tipo)
