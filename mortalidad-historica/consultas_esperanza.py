"""Consultas de esperanza de vida y supervivencia por país, año, edad y sexo."""
import functools
from comun import IDIOMAS, REGIONES, SEXOS, filas_csv, normalizar


@functools.cache
def _periodos_de_esperanza():
    """{(código, sexo, edad): [(desde, hasta, esperanza, supervivencia o None, banda o None)]} de esperanza_vida.csv."""
    indice = {}
    for f in filas_csv("esperanza_vida"):
        supervivencia = float(f["supervivencia_hasta_edad"]) if f["supervivencia_hasta_edad"] else None
        banda = (float(f["incertidumbre_baja"]), float(f["incertidumbre_alta"])) if f["incertidumbre_baja"] else None
        indice.setdefault((f["codigo"], f["sexo"], int(f["edad"])), []).append(
            (int(f["desde"]), int(f["hasta"]), float(f["esperanza_restante"]), supervivencia, banda))
    return indice


def _periodo_que_cubre(codigo, anio, edad, sexo):
    if sexo not in SEXOS:
        raise ValueError(f"sexo «{sexo}»: debe ser uno de {SEXOS}")
    for desde, hasta, esperanza, supervivencia, banda in _periodos_de_esperanza().get((codigo, sexo, edad), ()):
        if desde <= anio <= hasta:
            return esperanza, supervivencia, banda
    return None


def esperanza_restante(codigo, anio, edad=0, sexo="T"):
    """Años que le quedaban por vivir, en promedio, a quien tenía esa edad en ese país y ese año.

    `codigo` es un ISO alfa-2; `sexo`, `M`, `F` o `T` (ambos). Es una cifra de **período** (la mortalidad de
    la década que contiene `anio`), no de una generación, y un promedio de toda la población: no dice cuánto
    iba a vivir una persona. Devuelve None si no hay dato: país sin serie, año sin cobertura (de 1800 a 2009, y
    desde 1540 solo la esperanza al nacer de Reino Unido, Suecia, Finlandia y Dinamarca), o una edad que todavía
    no está (hoy 0, 5, 15, 30, 45 y 60). Mujeres y hombres, solo desde 1950. No interpola entre edades. De los 15 años
    en adelante la cifra es **modelada** (ver modelo.py), no medida.
    """
    encontrado = _periodo_que_cubre(codigo, anio, edad, sexo)
    return None if encontrado is None else encontrado[0]


def supervivencia(codigo, anio, edad=5, sexo="T"):
    """Probabilidad de llegar con vida a esa edad (de 0 a 1), en la década que contiene `anio`.

    Mismas reglas y límites que `esperanza_restante`; se guarda desde la edad 5 (una mortalidad de
    0 a 5 años de 300 por mil es una supervivencia de 0,7). Devuelve None si no hay dato.
    """
    encontrado = _periodo_que_cubre(codigo, anio, edad, sexo)
    return None if encontrado is None else encontrado[1]


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
