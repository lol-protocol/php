"""Las paletas de los 15 movimientos y su ajuste de legibilidad."""
from nucleo.color import contraste
from .base import PALETAS as _BASE
from .realismo_a_simbolismo import PALETAS as _REALISMO_A_SIMBOLISMO
from .renacimiento_a_oriente import PALETAS as _RENACIMIENTO_A_ORIENTE

PALETAS = {**_BASE, **_REALISMO_A_SIMBOLISMO, **_RENACIMIENTO_A_ORIENTE}


MIN_CONTRASTE_FIGURA = 3.0


def paleta_legible(nombre):
    """Paleta con el color de las siluetas (`figura`) ajustado para que se distinga del
    cielo bajo y de la capa lejana, donde se apoyan los motivos. Si la figura oscura no
    llega a 3:1 (paletas nocturnas), las siluetas pasan al tono claro de la paleta."""
    p = dict(PALETAS[nombre])
    fondo = (p["cielo_bajo"], p["lejos"])
    peor = lambda c: min(contraste(c, f) for f in fondo)
    if peor(p["figura"]) < MIN_CONTRASTE_FIGURA and peor(p["sol"]) > peor(p["figura"]):
        p["figura"] = p["sol"]
    return p
