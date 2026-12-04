"""Consultas de Londres (Bills of Mortality) y de Inglaterra: muertes, tasas y años de mortalidad anormal."""
import functools
from comun import IDIOMAS, REGIONES, SEXOS, filas_csv, normalizar


@functools.cache
def _muertes_de_londres():
    return {int(f["anio"]): (int(f["muertes_totales"]), int(f["muertes_viruela"])) for f in filas_csv("londres_muertes")}


def muertes_londres(anio):
    """Muertes en Londres ese año, de las Bills of Mortality y los registros que las siguieron (1629-1902).

    Devuelve {"totales": int, "viruela": int}, o None si el año falta (hay huecos: 1637-1646, 1687-1700,
    1832-1837…). Es la ciudad de Londres de cada época, no el país.
    """
    muertes = _muertes_de_londres().get(anio)
    return None if muertes is None else {"totales": muertes[0], "viruela": muertes[1]}


def exceso_de_muertes_londres(anio, ventana=5):
    """Cuántas veces las muertes totales de ese año superan a las de sus vecinos (mediana de ±`ventana` años).

    Sirve para ver un año de mortalidad anormal (1665, la peste: casi seis veces lo normal). Un 1,0 es un
    año como los de al lado; la población crece, así que la comparación es con los años cercanos y no con el
    promedio de toda la serie. Devuelve None si el año falta o hay menos de 4 vecinos con dato.
    """
    serie = _muertes_de_londres()
    if anio not in serie:
        return None
    vecinos = sorted(serie[a][0] for a in range(anio - ventana, anio + ventana + 1) if a != anio and a in serie)
    if len(vecinos) < 4:
        return None
    mitad = len(vecinos) // 2
    mediana = vecinos[mitad] if len(vecinos) % 2 else (vecinos[mitad - 1] + vecinos[mitad]) / 2
    return serie[anio][0] / mediana


@functools.cache
def _tasas_de_inglaterra():
    return tuple((int(f["anio"]), float(f["natalidad"]), float(f["mortalidad"])) for f in filas_csv("inglaterra_tasas"))


def tasas_inglaterra(anio):
    """Tasas brutas de natalidad y de mortalidad (por mil habitantes) de Inglaterra (y Gales), de 1541 a 2015.

    Es la serie de Wrigley y Schofield (reconstrucción desde los registros parroquiales) y, desde 1838, el registro civil.
    Hasta 1861 hay **un punto cada cinco años** (1541, 1546, 1551…): cada uno resume un quinquenio, así que suaviza
    los picos de un solo año. Devuelve {"natalidad": float, "mortalidad": float}, o None si ese año no tiene punto.
    Es estadística de población: dice cuánto se moría en el país, no de qué ni quién.
    """
    for a, natalidad, mortalidad in _tasas_de_inglaterra():
        if a == anio:
            return {"natalidad": natalidad, "mortalidad": mortalidad}
    return None


def exceso_de_mortalidad_inglaterra(anio, vecinos=2):
    """Cuántas veces la tasa de mortalidad de ese punto supera a la de los `vecinos` puntos de cada lado (mediana).

    Los vecinos se cuentan en **puntos de la serie**, no en años (hasta 1861 cada punto es un quinquenio). Un 1,0 es un
    punto como los de al lado; 1,3 es una mortalidad muy por encima. Devuelve None si el año no tiene punto o hay menos
    de 4 vecinos con dato (los extremos de la serie).
    """
    serie = _tasas_de_inglaterra()
    for i, (a, _natalidad, mortalidad) in enumerate(serie):
        if a == anio:
            break
    else:
        return None
    valores = sorted(serie[j][2] for j in range(i - vecinos, i + vecinos + 1) if j != i and 0 <= j < len(serie))
    if len(valores) < 4:
        return None
    mitad = len(valores) // 2
    mediana = valores[mitad] if len(valores) % 2 else (valores[mitad - 1] + valores[mitad]) / 2
    return mortalidad / mediana


def anios_de_mortalidad_anormal_inglaterra(umbral=1.15):
    """Los años de la serie de Inglaterra cuyo exceso de mortalidad llega a `umbral` (por defecto, un 15 % sobre los vecinos).

    Devuelve una lista de {"anio": int, "exceso": float}, en orden. Como hasta 1861 la serie es quinquenal, un año
    de peste o de gripe aparece diluido: sirve para ver épocas, no para fechar un brote.
    """
    resultado = []
    for a, _natalidad, _mortalidad in _tasas_de_inglaterra():
        exceso = exceso_de_mortalidad_inglaterra(a)
        if exceso is not None and exceso >= umbral:
            resultado.append({"anio": a, "exceso": exceso})
    return resultado


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
