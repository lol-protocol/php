"""El signo occidental de una fecha y las cúspides."""
import datetime

from .calendario import _en_rango, _es_entero, _exigir_fecha
from .datos import _copia, _signos_de, cargar_datos

SISTEMAS = ("tropical", "sideral")


def signo_occidental(fecha, sistema="tropical", datos=None):
    """El signo occidental de una fecha.

    sistema es "tropical" (el zodiaco occidental habitual) o "sideral" (el de la astrología védica,
    unos 24 días más tarde). Las fechas límite son aproximadas: varían un día según el año y la hora.
    """
    return _copia(_signo_occidental(fecha, sistema, datos))


def _signo_occidental(fecha, sistema, datos):
    """Como signo_occidental(), pero devuelve el diccionario de los datos y no una copia (para uso interno)."""
    _exigir_fecha(fecha)
    if sistema not in SISTEMAS:
        raise ValueError(f"sistema debe ser uno de {SISTEMAS}, no {sistema!r}")
    datos = datos or cargar_datos()
    clave = (fecha.month, fecha.day)
    for s in _signos_de("occidental", datos):
        if _en_rango(clave, s[sistema]["desde"], s[sistema]["hasta"]):
            return s
    raise LookupError(f"ningún signo {sistema} cubre el {fecha.day:02d}/{fecha.month:02d}")


def _signo_occidental_por_id(id_signo, datos):
    for s in _signos_de("occidental", datos):
        if s["id"] == id_signo:
            return s
    raise ValueError(f"signo occidental desconocido: {id_signo!r}")


def cuspide(fecha, sistema="tropical", margen=1, datos=None):
    """Los dos signos entre los que cae una fecha si está a `margen` días o menos de un cambio de signo.

    Devuelve (signo_anterior, signo_siguiente) o None. Sirve para no afirmar un signo que puede estar
    mal: las fechas límite varían un día según el año y la hora de nacimiento.
    """
    if not _es_entero(margen) or margen < 0:
        raise ValueError(f"margen debe ser un entero mayor o igual que 0, no {margen!r}")
    _exigir_fecha(fecha)
    dia = datetime.date(fecha.year, fecha.month, fecha.day)
    propio = _signo_occidental(dia, sistema, datos)
    for d in range(1, margen + 1):
        antes = _signo_occidental(dia - datetime.timedelta(days=d), sistema, datos)
        if antes["id"] != propio["id"]:
            return _copia((antes, propio))
        despues = _signo_occidental(dia + datetime.timedelta(days=d), sistema, datos)
        if despues["id"] != propio["id"]:
            return _copia((propio, despues))
    return None


def es_cuspide(fecha, sistema="tropical", margen=1, datos=None):
    """Si la fecha está a `margen` días o menos de un cambio de signo."""
    return cuspide(fecha, sistema, margen, datos) is not None
