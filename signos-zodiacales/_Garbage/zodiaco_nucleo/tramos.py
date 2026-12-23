"""Tres funciones de zodiaco_nucleo/tramos.py. `_tramos_desde` llama a `_largos_de_tramos`, que sigue allí."""
import datetime

from .tramos import _largos_de_tramos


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
