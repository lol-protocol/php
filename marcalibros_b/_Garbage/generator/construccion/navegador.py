"""De construccion/navegador.py: una función."""
from nucleo import muestreo


def recorte_franja(esc):
    """@deprecated desde diciembre de 2026: solo llamaba a muestreo.franja_colores, que ahora se usa directamente. Se conserva como referencia.

    Colores de la franja de texto, muestreados sin rasterizar (ver muestreo.py)."""
    return muestreo.franja_colores(esc)
