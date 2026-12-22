"""Consultas del perfil de supervivencia: probabilidades, supervivientes esperados y edades de muerte."""
import functools
import modelo_ajuste
import modelo_lectura
from comun import comprobar_sexo, exportados
from consultas_esperanza import _periodo_que_cubre, _periodos_de_esperanza


def banda_esperanza(codigo, anio, edad=0, sexo="T"):
    """(bajo, alto) de la esperanza restante de `esperanza_restante`, o None si no hay dato o no tiene banda.

    Desde 1950 la banda es la discrepancia entre fuentes (el percentil 80); **antes de 1950 es un supuesto del
    proyecto**, no una medición: está para que ninguna cifra parezca más firme de lo que es. Mismas reglas y límites
    que `esperanza_restante`.
    """
    encontrado = _periodo_que_cubre(codigo, anio, edad, sexo)
    return None if encontrado is None else encontrado[2]


PARAMETROS_PERMITIDOS = frozenset({"codigo", "anio", "sexo", "edad", "desde_edad", "p", "nacidos"})


@functools.cache
def _perfil_de_periodo(codigo, desde, sexo):
    e0 = _periodos_de_esperanza().get((codigo, sexo, 0), ())
    e0 = next((fila[2] for fila in e0 if fila[0] == desde), None)
    l5 = next((fila[3] for fila in _periodos_de_esperanza().get((codigo, "T", 5), ()) if fila[0] == desde), None)
    if e0 is None or l5 is None:
        return None
    return modelo_ajuste.perfil((1 - l5) * 1000, e0, sexo)


def _perfil(codigo, anio, sexo):
    comprobar_sexo(sexo)
    for desde, hasta, *_ in _periodos_de_esperanza().get((codigo, sexo, 0), ()):
        if desde <= anio <= hasta:
            return _perfil_de_periodo(codigo, desde, sexo)
    return None


def _supervivencia_desde(codigo, anio, desde_edad, sexo):
    """(perfil, base): el perfil de esa década y la supervivencia a `desde_edad`; None si no hay datos o nadie llegaba a esa edad."""
    perfil = _perfil(codigo, anio, sexo)
    if perfil is None:
        return None
    base = modelo_lectura.supervivencia_en(perfil[0], desde_edad)
    return (perfil, base) if base > 0 else None


def probabilidad_de_llegar_a(codigo, anio, edad, sexo="T"):
    """Probabilidad (0 a 1) de que un recién nacido de esa década y ese país llegue con vida a `edad` (0 a 110).

    Devuelve None si no hay datos (hacen falta la esperanza al nacer y la mortalidad de 0 a 5 años de la década)."""
    perfil = _perfil(codigo, anio, sexo)
    return None if perfil is None else modelo_lectura.supervivencia_en(perfil[0], edad)


def supervivientes_esperados(codigo, anio, nacidos, edad, sexo="T"):
    """Cuántos de `nacidos` niños llegaban en promedio a `edad`: `nacidos` por `probabilidad_de_llegar_a`. Es un
    valor esperado de la población (de 6 nacimientos, «4,1»), no lo que pasó en una familia."""
    if nacidos < 0:
        raise ValueError(f"nacidos no puede ser negativo: {nacidos}")
    probabilidad = probabilidad_de_llegar_a(codigo, anio, edad, sexo)
    return None if probabilidad is None else nacidos * probabilidad


def fraccion_de_muertes_antes_de(codigo, anio, edad, desde_edad=0, sexo="T"):
    """De quienes llegaban a `desde_edad`, la fracción (0 a 1) que moría antes de cumplir `edad` en esa década.
    Con `desde_edad=0`, la fracción de todos los nacidos. Pide `edad >= desde_edad`."""
    if edad < desde_edad:
        raise ValueError(f"edad ({edad}) menor que desde_edad ({desde_edad})")
    encontrado = _supervivencia_desde(codigo, anio, desde_edad, sexo)
    if encontrado is None:
        return None
    perfil, base = encontrado
    return 1 - modelo_lectura.supervivencia_en(perfil[0], edad) / base


def edad_de_muerte_percentil(codigo, anio, p, desde_edad=0, sexo="T"):
    """La edad por debajo de la cual había muerto la fracción `p` (0 < p < 1) de quienes llegaban a `desde_edad`: con
    p = 0,5, la mediana de la edad de muerte. Devuelve como mucho 110. None si no hay datos."""
    if not 0 < p < 1:
        raise ValueError(f"p fuera de (0, 1): {p}")
    encontrado = _supervivencia_desde(codigo, anio, desde_edad, sexo)
    if encontrado is None:
        return None
    perfil, base = encontrado
    return modelo_lectura.edad_de_supervivencia(perfil[0], base * (1 - p))


def edades_de_muerte_comunes(codigo, anio, desde_edad=0, sexo="T"):
    """{"p10", "p25", "p50", "p75", "p90"}: las edades por debajo de las cuales moría el 10, 25, 50, 75 y 90 % de quienes
    llegaban a `desde_edad`. De p10 a p90 está el 80 % central de las muertes: lo «común» en esa década. None si no hay
    datos."""
    edades = {f"p{n}": edad_de_muerte_percentil(codigo, anio, n / 100, desde_edad, sexo) for n in (10, 25, 50, 75, 90)}
    return None if edades["p50"] is None else edades


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = exportados(globals(), __name__)
