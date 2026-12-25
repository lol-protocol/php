"""Las comprobaciones de las entradas que comparten las consultas: cada una lanza la misma excepción con el mismo mensaje."""
import datetime


def _es_entero(n):
    """Si es un int de verdad: True y False también lo son para Python, pero aquí no cuentan."""
    return isinstance(n, int) and not isinstance(n, bool)


def _exigir_entero(nombre, valor):
    if not _es_entero(valor):
        raise TypeError(f"{nombre} debe ser int, no {type(valor).__name__}")


def _exigir_fecha(fecha):
    if not isinstance(fecha, datetime.date):
        raise TypeError(f"fecha debe ser datetime.date, no {type(fecha).__name__}")


def _exigir_uno_de(nombre, valor, validos):
    if valor not in validos:
        raise ValueError(f"{nombre} debe ser uno de {validos}, no {valor!r}")


def _exigir_idioma(idioma, por_idioma):
    """Que `idioma` sea una de las claves de `por_idioma` (un diccionario con una entrada por idioma)."""
    if idioma not in por_idioma:
        raise ValueError(f"idioma desconocido: {idioma!r}")
