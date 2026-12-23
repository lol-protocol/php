"""Los tramos en que se parte un signo: los tres decanatos y los seis de los ángeles y demonios."""
import datetime

from .calendario import _dia_del_anio, _en_rango, _mes_dia
from .datos import _copia, _posicion_de, _signos_de, cargar_datos
from .occidental import _signo_occidental

# Orden caldeo de los siete astros clásicos: regentes de los 36 decanatos, empezando por Marte en el
# primer decanato de Aries (Marte, Sol, Venus · Mercurio, Luna, Saturno · Júpiter, Marte, Sol…).
ORDEN_CALDEO = ("marte", "sol", "venus", "mercurio", "luna", "saturno", "jupiter")


def _tramos_del_signo(signo, sistema, largos):
    """Parte un signo en tramos de los largos que dé `largos(días del signo)`: [[mes, día] desde, [mes, día] hasta]."""
    inicio = _dia_del_anio(signo[sistema]["desde"])
    dias = (_dia_del_anio(signo[sistema]["hasta"]) - inicio) % 365 + 1
    tramos, acumulado = [], 0
    for n in largos(dias):
        tramos.append([_mes_dia(inicio + acumulado), _mes_dia(inicio + acumulado + n - 1)])
        acumulado += n
    return tramos


def _tramo_que_contiene(fecha, tramos):
    """La posición (desde 0) del tramo que contiene el día de `fecha`; el 29/02 cuenta como el 28/02."""
    clave = tuple(_mes_dia(_dia_del_anio((fecha.month, fecha.day))))
    return next(k for k, (desde, hasta) in enumerate(tramos) if _en_rango(clave, desde, hasta))


def _largos_de_decanatos(dias):
    """Los días de los tres decanatos de un signo de `dias` días: 10, 10 y los que queden (de 9 a 12)."""
    return [10, 10, dias - 20]


def _largos_de_tramos(dias):
    """Los días de cada uno de los seis tramos de un signo de `dias` días: los primeros se llevan el sobrante."""
    base, sobra = divmod(dias, 6)
    return [base + 1] * sobra + [base] * (6 - sobra)


def decanato(fecha, sistema="tropical", datos=None):
    """El decanato de una fecha: cada signo se parte en tres tramos de unos 10 días.

    Devuelve un diccionario con:
      signo          el signo occidental de la fecha
      numero         1, 2 o 3
      regente        el astro del decanato en el orden caldeo (clave de "terminos": "marte", "sol"…)
      signo_regente  el signo del mismo elemento que lo rige en el sistema por triplicidad
                     (Aries: Aries, Leo, Sagitario)
    Los tramos son aproximados, como las fechas de los signos, y son los mismos todos los años: el 29/02
    cuenta con el 28/02.
    """
    datos = datos or cargar_datos()
    signo = _signo_occidental(fecha, sistema, datos)
    numero = _tramo_que_contiene(fecha, _tramos_del_signo(signo, sistema, _largos_de_decanatos)) + 1
    posicion = _posicion_de(signo["id"], "occidental", datos)
    return _copia({
        "signo": signo,
        "numero": numero,
        "regente": regentes_de_decanatos(signo["id"], datos)[numero - 1],
        "signo_regente": _signos_de("occidental", datos)[(posicion + 4 * (numero - 1)) % 12],
    })


def regentes_de_decanatos(id_signo, datos=None):
    """Los astros regentes de los tres decanatos de un signo, en el orden caldeo."""
    datos = datos or cargar_datos()
    posicion = _posicion_de(id_signo, "occidental", datos)
    if posicion is None:
        raise ValueError(f"signo occidental desconocido: {id_signo!r}")
    return [ORDEN_CALDEO[(posicion * 3 + n) % 7] for n in range(3)]


def tramos_de_decanatos(signo, sistema="tropical", anio=None):
    """Los tres tramos de un signo como ([mes, día] desde, [mes, día] hasta).

    Son los mismos todos los años (el 29/02 cuenta con el 28/02). El parámetro `anio` está @deprecated desde 1.3.1:
    antes elegía el año con que se calculaban las fechas, y ahora no cambia nada; se conserva para no romper quien
    lo pasaba.
    """
    return [tuple(t) for t in _tramos_del_signo(signo, sistema, _largos_de_decanatos)]


def _inicio_del_signo(fecha, signo, sistema):
    """@deprecated desde 1.3.1: los tramos ya no se calculan con fechas reales (dependían del año bisiesto).

    Se conserva como referencia. La fecha en que empezó el tramo del signo que contiene a `fecha`.
    """
    mes, dia = signo[sistema]["desde"]
    inicio = datetime.date(fecha.year, mes, dia)
    return inicio if inicio <= fecha else datetime.date(fecha.year - 1, mes, dia)


def _fin_del_signo(inicio, signo):
    """@deprecated desde 1.3.1: los tramos ya no se calculan con fechas reales; se conserva como referencia."""
    mes, dia = signo["tropical"]["hasta"]
    fin = datetime.date(inicio.year, mes, dia)
    return fin if fin >= inicio else datetime.date(inicio.year + 1, mes, dia)


def _tramos_desde(inicio, signo):
    """@deprecated desde 1.3.1: los tramos ya no se calculan con fechas reales; se conserva como referencia.

    [(desde, hasta)] como fechas: los seis tramos del signo que empieza en `inicio`.
    """
    tramos, desde = [], inicio
    for dias in _largos_de_tramos((_fin_del_signo(inicio, signo) - inicio).days + 1):
        hasta = desde + datetime.timedelta(days=dias - 1)
        tramos.append((desde, hasta))
        desde = hasta + datetime.timedelta(days=1)
    return tramos
