"""Validar los tres CSV juntos: cada error, con su archivo y su línea. Las reglas, en los validacion_*.py."""
import sys

from listado.tablas.columnas import ESCALA
from listado.tablas.validacion_cruzada import errores_entre_archivos
from listado.tablas.validacion_lenguas import errores_de_lenguas
from listado.tablas.validacion_paises import errores_de_paises
from listado.tablas.validacion_pos import errores_de_pos


def validar(paises, pos, lenguas):
    """Se detiene con todos los errores juntos; si no hay, devuelve lengua -> nivel. Los tres son lo que da
    leer(): pares (línea, fila)."""
    niveles = {f["lengua"]: int(f["nivel"]) for _, f in lenguas if f["nivel"] in ESCALA}
    errores = (errores_de_paises(paises) + errores_de_lenguas(lenguas) + errores_de_pos(pos, niveles)
               + errores_entre_archivos(paises, pos))
    if errores:
        sys.exit("Errores en los CSV:\n  " + "\n  ".join(errores))
    return niveles
