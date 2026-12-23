"""El número del camino de vida y el año personal."""
from .calendario import _es_entero, _exigir_fecha
from .datos import cargar_numerologia
from .frases import _frase_de, _glosarios

# La numerología actual se atribuye a Pitágoras, pero es del siglo XX y no tiene respaldo científico.
NUMEROS_MAESTROS = (11, 22, 33)


def reducir_numero(n, maestros=True):
    """Suma los dígitos de `n` una y otra vez hasta dejar uno solo. Con `maestros`, 11, 22 y 33 no se reducen."""
    if not _es_entero(n) or n < 0:
        raise ValueError(f"n debe ser un entero mayor o igual que 0, no {n!r}")
    while n > 9 and not (maestros and n in NUMEROS_MAESTROS):
        n = sum(int(c) for c in str(n))
    return n


def camino_de_vida(fecha):
    """El número del camino de vida de una fecha de nacimiento: 1 a 9, o uno de los maestros 11, 22 y 33.

    Se suman todos los dígitos del día, el mes y el año, y se repite con el resultado hasta quedar en un dígito,
    salvo que salga 11, 22 o 33, que se conservan. Existen otras formas de calcularlo (reducir antes cada parte,
    por ejemplo) que a veces dan otro número: esta es la de «sumar todos los dígitos».
    """
    _exigir_fecha(fecha)
    return reducir_numero(sum(int(c) for c in f"{fecha.year}{fecha.month}{fecha.day}"))


def anio_personal(fecha, anio):
    """El número del año personal (1 a 9) de quien nació en `fecha`, en el año `anio`.

    Se suman los dígitos del día y el mes de nacimiento y los del año que se consulta, y se reducen a uno solo
    (aquí sin números maestros: el año personal va de 1 a 9).
    """
    _exigir_fecha(fecha)
    if not _es_entero(anio) or anio < 1:
        raise ValueError(f"anio debe ser un entero positivo, no {anio!r}")
    return reducir_numero(sum(int(c) for c in f"{fecha.day}{fecha.month}{anio}"), maestros=False)


def rasgos_de_numero(numero, idioma):
    """Los rasgos de un número de la numerología (1–9, 11, 22 o 33) en un idioma, en una frase."""
    if not _es_entero(numero):
        raise TypeError(f"numero debe ser int, no {type(numero).__name__}")
    num = cargar_numerologia()
    return _frase_de(num["numeros"], "numero", numero, idioma, _glosarios(), num["terminos"], "numerología (son 1–9, 11, 22 y 33)")
