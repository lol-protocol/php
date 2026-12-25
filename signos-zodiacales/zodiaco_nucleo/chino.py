"""El animal, el tronco y el elemento de un año del calendario chino."""
import re

from .calendario import HORA_DE_CHINA, _dia_de
from .datos import _copia, _exigir_posicion, _fechas_anio_nuevo, _signos_de, cargar_datos
from .validacion import _exigir_entero, _exigir_idioma

# 1984 fue 甲子 (madera, rata): el primer año de un ciclo de 60. El ciclo empieza en el año 4 de la era común.
_ANIO_BASE = 4


def animal_chino_de_fecha(fecha, datos=None):
    """Como animal_chino(), pero desde una fecha del calendario gregoriano (1900–2099).

    Usa las fechas del Año Nuevo lunar de datos/anio-nuevo-lunar.json: una fecha anterior al Año
    Nuevo de su año pertenece al año lunar anterior. Esas fechas son de la hora de China (UTC+8): un
    datetime con huso horario se pasa a esa hora antes de comparar (las 20:00 UTC del 16/02/2026
    ya son el 17/02 en China, Caballo). Una fecha o un datetime sin huso se toma tal cual.
    """
    try:
        dia = _dia_de(fecha, HORA_DE_CHINA)
    except OverflowError:  # al pasar a la hora de China se sale del calendario (año 1 o 9999): tampoco está en la tabla
        dia = _dia_de(fecha)
    tabla = _fechas_anio_nuevo()
    if dia.year not in tabla:
        raise ValueError(f"solo hay fechas del Año Nuevo lunar de {min(tabla)} a {max(tabla)}, no de {dia.year}")
    anio_lunar = dia.year if dia >= tabla[dia.year] else dia.year - 1
    return _copia({**_animal_chino(anio_lunar, datos), "anio_lunar": anio_lunar})


def animal_chino(anio_lunar, datos=None):
    """El animal, el tronco celeste y el elemento de un año del calendario chino.

    anio_lunar es el año lunar, que empieza con el Año Nuevo chino (entre el 21 de enero y el 20 de
    febrero). Para partir de una fecha de nacimiento, usa animal_chino_de_fecha(): quien nació en
    enero o principios de febrero puede pertenecer al año anterior.

    Devuelve un diccionario con:
      signo              el animal (los datos del signo chino)
      tronco             el tronco celeste del año ({"hanzi", "pinyin", "elemento", "polaridad"})
      elemento_del_anio  el elemento del año en el ciclo de 60, que no es el elemento fijo del animal
      polaridad          yang o yin del año
    """
    return _copia(_animal_chino(anio_lunar, datos))


def _animal_chino(anio_lunar, datos):
    """Como animal_chino(), pero devuelve los diccionarios de los datos y no copias (para uso interno)."""
    _exigir_entero("anio_lunar", anio_lunar)
    datos = datos or cargar_datos()
    signo = _signos_de("chino", datos)[_posicion_en_el_ciclo(anio_lunar, 12)]
    tronco = datos["troncos"][_posicion_en_el_ciclo(anio_lunar, 10)]
    return {
        "signo": signo,
        "tronco": tronco,
        "elemento_del_anio": tronco["elemento"],
        "polaridad": tronco["polaridad"],
    }


def _posicion_en_el_ciclo(anio_lunar, largo):
    """La posición (desde 0) de un año lunar en un ciclo de `largo`: 10 troncos o 12 animales."""
    return (anio_lunar - _ANIO_BASE) % largo


def nombre_del_anio(anio_lunar, idioma, datos=None):
    """El nombre del año en el ciclo de 60 en un idioma: «Caballo de Fuego», «Fire Horse», «火马».

    La forma sale de nombres_del_ciclo en los datos. Donde no hay una forma fija que no dependa de
    género o caso, es la genérica «Animal (Elemento)» y nombres_del_ciclo[idioma]["idiomatica"] es False.
    """
    datos = datos or cargar_datos()
    _exigir_idioma(idioma, datos["nombres_del_ciclo"])
    regla = datos["nombres_del_ciclo"][idioma]
    anio = _animal_chino(anio_lunar, datos)
    elemento = regla.get("elementos", {}).get(anio["elemento_del_anio"]) or datos["terminos"][anio["elemento_del_anio"]][idioma]
    animal = anio["signo"]["nombres"][idioma]
    nombre = regla["plantilla"].format(elemento=elemento, animal=animal, animal_minusculas=animal.lower())
    if regla.get("elision"):
        # «Rat de Eau» → «Rat d'Eau», «Topo di Acqua» → «Topo d'Acqua».
        nombre = re.sub(r"\b(?:de|di) (?=[AEIOUÉÈÊaeiouéèê])", "d'", nombre)
    return nombre


def anios_del_animal(id_animal, desde, hasta, datos=None):
    """Los años lunares entre desde y hasta (inclusive) que corresponden a un animal."""
    datos = datos or cargar_datos()
    posicion = _exigir_posicion(id_animal, "chino", datos)
    return [a for a in range(desde, hasta + 1) if _posicion_en_el_ciclo(a, 12) == posicion]
