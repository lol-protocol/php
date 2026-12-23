"""La banda de incertidumbre de los nacidos: el mismo cálculo en otros escenarios."""
from listado.poblacion.nacimientos import NATALIDAD_DESDE_1750, nacimientos


def natalidad_fija_antes_de_1800(t):
    """Escenario bajo: 40 por mil también antes de 1800, en vez de las épocas del PRB."""
    return NATALIDAD_DESDE_1750


# SUPUESTO PROPIO, no una fuente citable: natalidad antes de 1800 por región, por mil. Son órdenes de
# magnitud de la demografía histórica (sociedades preindustriales: Europa occidental unos 30–40,
# Asia unos 35–45, África y América unos 45–50). Solo alimenta un escenario de la banda
# (natalidad_regional), no el resultado central.
NATALIDAD_REGIONAL = {"Europa": 0.035, "Asia": 0.040, "África": 0.048, "América": 0.045, "Oceanía": 0.045}


def natalidad_regional_antes_de_1800(region):
    """La función de natalidad de época del escenario regional: la tasa de la región antes de 1800."""
    return lambda t: NATALIDAD_REGIONAL[region] if t < 1800 else NATALIDAD_DESDE_1750


def sin_ajuste(puntos, ajuste):
    """Los puntos con el ajuste de América deshecho (divididos por el factor hasta su año)."""
    if not ajuste:
        return puntos
    hasta, factor = ajuste
    return [(a, p / factor if a <= hasta else p) for a, p in puntos]


# (columna de poblacion_historica_detalle.csv, cálculo). Cada cálculo recibe puntos, natalidad del
# país, ajuste de América y región, y devuelve N.
ESCENARIOS_BANDA = [
    ("natalidad_baja", lambda pts, nat, aj, reg: 0.9 * nacimientos(pts, nat)),
    ("natalidad_alta", lambda pts, nat, aj, reg: 1.1 * nacimientos(pts, nat)),
    ("fija_40_antes_1800", lambda pts, nat, aj, reg: nacimientos(pts, nat, natalidad_fija_antes_de_1800)),
    ("natalidad_regional", lambda pts, nat, aj, reg: nacimientos(pts, nat, natalidad_regional_antes_de_1800(reg))),
    ("sin_ajuste_america", lambda pts, nat, aj, reg: nacimientos(sin_ajuste(pts, aj), nat)),
]
