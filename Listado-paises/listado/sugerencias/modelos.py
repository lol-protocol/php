"""Los tres modelos (IG, IO, IL): de qué datos depende cada índice."""
import math

FALTANTES_MAXIMOS = 1  # un país con más datos faltantes que esto no entra en el ajuste ni en la lista
PUNTAJE_LIBERTAD = {"no libre": 0.0, "parcial": 1.0, "libre": 2.0}


def _log_emigrantes(d):
    return math.log1p(d["emi"]) if d["emi"] is not None else None


def _libertad(d):
    return PUNTAJE_LIBERTAD.get(d["fh"])


def _escala(clave, divisor=1.0):
    return lambda d: d[clave] / divisor if d[clave] is not None else None


# índice -> (nombre, clave del puntaje en los registros, [(variable, función)])
MODELOS = [
    ("IG", "ig", [("ln(1 + emigrantes %)", _log_emigrantes), ("IDH", _escala("idh")),
                  ("internet / 100", _escala("net", 100))]),
    ("IO", "io", [("libertad (0–2)", _libertad), ("CPI / 100", _escala("cpi", 100)),
                  ("EIU / 100", _escala("eiu", 100)), ("internet / 100", _escala("net", 100)),
                  ("IDH", _escala("idh"))]),
    ("IL", "il", [("alfabetización / 100", _escala("alf", 100)), ("internet / 100", _escala("net", 100)),
                  ("IDH", _escala("idh"))]),
]


def con_datos(registros, variables):
    """Los registros a los que no les faltan más de FALTANTES_MAXIMOS variables."""
    return [d for d in registros if sum(f(d) is None for _, f in variables) <= FALTANTES_MAXIMOS]


def alcanzan(usados, variables):
    """True si hay más países que coeficientes del modelo: con menos no se puede ajustar."""
    return len(usados) > len(variables) + 1

