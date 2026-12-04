"""Bandas de incertidumbre del modelo log-cuadrático."""
import modelo
from preparar_series import esperanza_a_los_5


def _atributos(objeto):
    """[(nombre, valor)] de los atributos de un objeto leído con leer_rda (la pareja ("attr", valor, pairlist))."""
    resultado, par = [], objeto[2]
    while par:
        _, nombre, valor, siguiente, _ = par
        resultado.append((nombre, valor))
        par = siguiente
    return resultado


def _extremos(valores):
    """(mínimo, máximo) de una lista de valores, o None si falta alguno."""
    return None if any(v is None for v in valores) else (min(valores), max(valores))


def _esquinas(q5_mil, e0, ancho_e0, rel_q5):
    """Los casos que acotan la banda: el centro, las dos combinaciones coherentes (menos esperanza al nacer con más
    mortalidad de 0 a 5 años, y al revés) y los dos extremos de la esperanza al nacer con la mortalidad intacta. Se
    dejan fuera «mucha esperanza con mucha mortalidad infantil» y su inverso, que se contradicen entre sí."""
    return [(q5_mil, e0),
            (q5_mil * (1 + rel_q5), e0 - ancho_e0), (q5_mil * (1 - rel_q5), e0 + ancho_e0),
            (q5_mil, e0 - ancho_e0), (q5_mil, e0 + ancho_e0)]


def banda_a_los_5(q5_mil, e0, ancho_e0, rel_q5):
    """(bajo, alto) de la esperanza restante a los 5 años por la identidad, con e0 y 5q0 en su banda."""
    return _extremos([esperanza_a_los_5(e, q)[0] for q, e in _esquinas(q5_mil, e0, ancho_e0, rel_q5)
                      if 0 <= q < 1000])


def modelo_con_bandas(q5_mil, e0, edades, sexo, ancho_e0, rel_q5):
    """({edad: (esperanza, supervivencia)}, {edad: (bajo, alto)}) del modelo para un país y una década, o (None, None)
    si el modelo no puede cuadrar la esperanza al nacer con la mortalidad de 0 a 5 años en el centro. Las esquinas que
    el modelo no puede cuadrar se ignoran (la banda queda más estrecha de lo que sería); si no queda ninguna, el
    valor sale sin banda ({})."""
    centro = modelo.esperanzas_por_edad(q5_mil, e0, edades, sexo)
    if centro is None:
        return None, None
    resultados = [r for r in (modelo.esperanzas_por_edad(q, e, edades, sexo)
                              for q, e in _esquinas(q5_mil, e0, ancho_e0, rel_q5)[1:]) if r is not None]
    if not resultados:
        return centro, {}
    bandas = {}
    for edad in edades:
        valores = [centro[edad][0]] + [r[edad][0] for r in resultados]
        bandas[edad] = (min(valores), max(valores))
    return centro, bandas


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
