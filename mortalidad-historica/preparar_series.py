"""Series por década: promedios, bandas y la esperanza a los 5 años derivada."""
from preparar_constantes import BANDAS, DECADAS, EDAD_MEDIA_MUERTE_ANTES_DE_5



def esperanza_a_los_5(e0, q5_por_mil, edad_media=EDAD_MEDIA_MUERTE_ANTES_DE_5):
    """(esperanza restante a los 5 años, probabilidad de llegar a los 5) desde e0 y la mortalidad 0-5.

    Parte de que la esperanza al nacer es el promedio de dos grupos: quienes mueren antes de los 5 años
    (una fracción q5, que viven en promedio `edad_media` años) y quienes llegan a los 5 (que viven 5 años
    más su esperanza restante e5):  e0 = q5 * edad_media + (1 - q5) * (5 + e5).  Se despeja e5.
    Siempre sale 5 + e5 >= e0: sobrevivir a la infancia nunca acorta la vida esperada.
    """
    q5 = q5_por_mil / 1000.0
    if not 0 <= q5 < 1:
        raise ValueError(f"mortalidad 0-5 fuera de rango: {q5_por_mil} por mil")
    return (e0 - q5 * edad_media) / (1 - q5) - 5, 1 - q5


def decada_de(anio):
    return anio - anio % 10


def promedios_por_decada(serie, desde=DECADAS[0], hasta=DECADAS[-1] + 9):
    """{década: promedio de sus 10 años} de {año: valor}; las décadas con algún año faltante se omiten."""
    por_decada = {}
    for anio, valor in serie.items():
        if desde <= anio <= hasta:
            por_decada.setdefault(decada_de(anio), {})[anio] = valor
    return {d: sum(v.values()) / 10 for d, v in sorted(por_decada.items()) if len(v) == 10}


def banda_de(decada):
    """(semiancho de e0 en años, semiancho relativo de 5q0, 'medida' o 'supuesto') para una década (año de inicio)."""
    for desde, e0, q5, origen in BANDAS:
        if decada >= desde:
            return e0, q5, origen
    raise ValueError(decada)


def promedios_con_datos(serie, desde, hasta):
    """{década: promedio de los años con dato} de {año: valor}, para décadas con al menos un año (series dispersas)."""
    por_decada = {}
    for anio, valor in serie.items():
        if desde <= anio <= hasta:
            por_decada.setdefault(decada_de(anio), []).append(valor)
    return {d: sum(v) / len(v) for d, v in sorted(por_decada.items())}


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
