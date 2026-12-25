"""Consultas de esperanza de vida y supervivencia por país, año, edad y sexo."""
import collections
import functools
from comun import comprobar_sexo, exportados, filas_csv


_Periodo = collections.namedtuple("_Periodo", "desde hasta esperanza supervivencia banda")
_SIN_PERIODO = _Periodo(None, None, None, None, None)


@functools.cache
def _periodos_de_esperanza():
    """{(código, sexo, edad): [_Periodo]} de esperanza_vida.csv; la supervivencia y la banda son None si el CSV no las trae."""
    indice = {}
    for fila in filas_csv("esperanza_vida"):
        supervivencia = float(fila["supervivencia_hasta_edad"]) if fila["supervivencia_hasta_edad"] else None
        banda = (float(fila["incertidumbre_baja"]), float(fila["incertidumbre_alta"])) if fila["incertidumbre_baja"] else None
        indice.setdefault((fila["codigo"], fila["sexo"], int(fila["edad"])), []).append(
            _Periodo(int(fila["desde"]), int(fila["hasta"]), float(fila["esperanza_restante"]), supervivencia, banda))
    return indice


def _periodo_que_cubre(codigo, anio, edad, sexo):
    """El `_Periodo` de esa edad y ese sexo que contiene `anio`, o `_SIN_PERIODO` (todo None) si no hay."""
    comprobar_sexo(sexo)
    return next((p for p in _periodos_de_esperanza().get((codigo, sexo, edad), ()) if p.desde <= anio <= p.hasta), _SIN_PERIODO)


def esperanza_restante(codigo, anio, edad=0, sexo="T"):
    """Años que le quedaban por vivir, en promedio, a quien tenía esa edad en ese país y ese año.

    `codigo` es un ISO alfa-2; `sexo`, `M`, `F` o `T` (ambos). Es una cifra de **período** (la mortalidad de
    la década que contiene `anio`), no de una generación, y un promedio de toda la población: no dice cuánto
    iba a vivir una persona. Devuelve None si no hay dato: país sin serie, año sin cobertura (de 1800 a 2009, y
    desde 1540 solo la esperanza al nacer de Reino Unido, Suecia, Finlandia y Dinamarca), o una edad que todavía
    no está (hoy 0, 5, 15, 30, 45 y 60). Mujeres y hombres, solo desde 1950. No interpola entre edades. De los 15 años
    en adelante la cifra es **modelada** (ver modelo.py), no medida.
    """
    return _periodo_que_cubre(codigo, anio, edad, sexo).esperanza


def supervivencia(codigo, anio, edad=5, sexo="T"):
    """Probabilidad de llegar con vida a esa edad (de 0 a 1), en la década que contiene `anio`.

    Mismas reglas y límites que `esperanza_restante`; se guarda desde la edad 5 (una mortalidad de
    0 a 5 años de 300 por mil es una supervivencia de 0,7). Devuelve None si no hay dato.
    """
    return _periodo_que_cubre(codigo, anio, edad, sexo).supervivencia


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = exportados(globals(), __name__)
