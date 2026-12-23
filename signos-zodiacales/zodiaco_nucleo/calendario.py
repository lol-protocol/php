"""Fechas: qué día es, si cae en un rango, y el año de 365 días con que se reparten los signos."""
import datetime

HORA_DE_CHINA = datetime.timezone(datetime.timedelta(hours=8))

# Para repartir un signo en tramos (decanatos, los 72) se usa un año de 365 días: el 29/02 cuenta como el 28/02. Así un
# tramo es el mismo todos los años y su día no se corre en los bisiestos (antes dependía del año y la ficha, calculada
# para 2025, no coincidía con la función en un año bisiesto).
_DIAS_POR_MES = (31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31)


def _es_entero(n):
    """Si es un int de verdad: True y False también lo son para Python, pero aquí no cuentan."""
    return isinstance(n, int) and not isinstance(n, bool)


def _exigir_fecha(fecha):
    if not isinstance(fecha, datetime.date):
        raise TypeError(f"fecha debe ser datetime.date, no {type(fecha).__name__}")


def _dia_de(fecha, huso=None):
    """El día (datetime.date) de una fecha o un instante, según la regla de huso del proyecto.

    Cada tradición usa el huso que le corresponde (ver «Husos horarios» en el README):
      huso=None   el día del calendario de quien nació: un date tal cual; un datetime, su propio día, con el
                  huso que traiga o sin él. Signo, decanato, los 72, árboles y numerología van así.
      huso=X      un datetime CON huso se pasa a X antes de tomar el día (el Año Nuevo chino se cuenta a la
                  hora de China). Un date o un datetime SIN huso se toma tal cual: no se le inventa un huso.
    """
    _exigir_fecha(fecha)
    if huso is not None and isinstance(fecha, datetime.datetime) and fecha.tzinfo is not None:
        fecha = fecha.astimezone(huso)
    return datetime.date(fecha.year, fecha.month, fecha.day)


def _en_rango(mes_dia, desde, hasta):
    """Si (mes, día) cae entre desde y hasta, inclusive; el rango puede cruzar el fin de año."""
    desde, hasta = tuple(desde), tuple(hasta)
    if desde <= hasta:
        return desde <= mes_dia <= hasta
    return mes_dia >= desde or mes_dia <= hasta


def _dia_del_anio(mes_dia):
    """El día 1–365 de un [mes, día] en un año sin 29 de febrero (el 29/02 cuenta como el 28/02)."""
    mes, dia = mes_dia
    return sum(_DIAS_POR_MES[:mes - 1]) + min(dia, _DIAS_POR_MES[mes - 1])


def _mes_dia(dia_del_anio):
    """Lo inverso de _dia_del_anio(): el [mes, día] de un día 1–365 (pasarse de 365 da la vuelta al año)."""
    n = (dia_del_anio - 1) % 365 + 1
    for mes, dias in enumerate(_DIAS_POR_MES, 1):
        if n <= dias:
            return [mes, n]
        n -= dias
