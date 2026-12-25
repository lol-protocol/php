"""El signo occidental de una fecha y las cúspides."""
import calendar
import datetime

from .calendario import _dia_de, _en_rango
from .datos import _copia, _exigir_posicion, _signos_de, cargar_datos
from .validacion import _es_entero, _exigir_fecha, _exigir_uno_de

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
    _exigir_uno_de("sistema", sistema, SISTEMAS)
    datos = datos or cargar_datos()
    clave = (fecha.month, fecha.day)
    for s in _signos_de("occidental", datos):
        if _en_rango(clave, s[sistema]["desde"], s[sistema]["hasta"]):
            return s
    raise LookupError(f"ningún signo {sistema} cubre el {fecha.day:02d}/{fecha.month:02d}")


def _signo_occidental_por_id(id_signo, datos):
    return _signos_de("occidental", datos)[_exigir_posicion(id_signo, "occidental", datos)]


def cuspide(fecha, sistema="tropical", margen=1, datos=None):
    """Los dos signos entre los que cae una fecha si está a `margen` días o menos de un cambio de signo.

    Devuelve (signo_anterior, signo_siguiente) o None. Sirve para no afirmar un signo que puede estar
    mal: las fechas límite varían un día según el año y la hora de nacimiento.
    """
    if not _es_entero(margen) or margen < 0:
        raise ValueError(f"margen debe ser un entero mayor o igual que 0, no {margen!r}")
    dia = _dia_de(fecha)
    # Se busca en un año del centro del calendario, tan bisiesto como el de la fecha: así date.min y date.max también tienen vecinos.
    dia = dia.replace(year=2000 if calendar.isleap(dia.year) else 2001)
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
