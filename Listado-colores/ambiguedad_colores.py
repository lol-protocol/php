"""Qué formas designan más de un color: distancias, colores por idioma y el cálculo final."""
import colorimetria
from md import celda, orden_idiomas
from ambiguedad_bandas import LISTAS, _agrupar, _clave_exacta, _clave_normalizada


def _distancia_maxima(colores):
    """La mayor distancia CIEDE2000 entre dos de los hex dados (0 si hay uno solo)."""
    labs = [colorimetria.hex_a_lab(c) for c in sorted(set(colores))]
    return max((colorimetria.ciede2000(a, b) for i, a in enumerate(labs) for b in labs[i + 1:]), default=0.0)


def _colores(por_hex):
    """[(hex, [conceptos ordenados])] ordenado por hex."""
    return [(color, sorted(conceptos)) for color, conceptos in sorted(por_hex.items())]


def _varios_colores_en_un_idioma(grupos):
    return {(idioma, clave) for clave, por_idioma in grupos.items()
            for idioma, datos in por_idioma.items() if len(datos["colores"]) > 1}


def _colores_distintos_entre_idiomas(grupos):
    return {clave for clave, por_idioma in grupos.items()
            if len(por_idioma) > 1 and len({frozenset(datos["colores"]) for datos in por_idioma.values()}) > 1}


def calcular(filas, codigos):
    """Las cuatro listas de ambigüedades (claves de LISTAS). `codigos` son los códigos de idioma, en el orden de las tablas.

    Cada elemento lleva `delta`, la distancia máxima entre sus colores. Los de las listas por idioma llevan `idioma`, `forma`
    (o `formas` y `clave` en la 3 y la 4) y `colores` [(hex, [conceptos])]; los de las listas entre idiomas, `idiomas`
    [(idioma, formas, colores)].
    """
    orden = orden_idiomas(codigos)
    exactas = _agrupar(filas, _clave_exacta)
    normalizadas = _agrupar(filas, _clave_normalizada)
    # Qué formas exactas (por idioma) tiene cada grupo normalizado: la 3 y la 4 no repiten lo que ya está en la 1 y la 2.
    exactas_de_norma = {}
    for fila in filas:
        exactas_de_norma.setdefault(fila[7], set()).add((fila[1], _clave_exacta(fila)))
    dentro_exactas = _varios_colores_en_un_idioma(exactas)
    entre_exactas = _colores_distintos_entre_idiomas(exactas)

    def por_idiomas(grupo):
        return [(idioma, sorted(grupo[idioma]["formas"]), _colores(grupo[idioma]["colores"])) for idioma in sorted(grupo, key=orden.get)]

    def union(grupo):
        return {color for datos in grupo.values() for color in datos["colores"]}

    resultado = {nombre: [] for nombre, _ in LISTAS}
    for idioma, clave in sorted(dentro_exactas, key=lambda par: (orden[par[0]], par[1])):
        datos = exactas[clave][idioma]
        resultado["dentro"].append({"idioma": idioma, "forma": min(datos["formas"]), "colores": _colores(datos["colores"]),
                                    "delta": _distancia_maxima(datos["colores"])})
    for clave in sorted(entre_exactas):
        grupo = exactas[clave]
        resultado["entre"].append({"forma": min(f for datos in grupo.values() for f in datos["formas"]), "idiomas": por_idiomas(grupo),
                                   "delta": _distancia_maxima(union(grupo))})
    for idioma, clave in sorted(_varios_colores_en_un_idioma(normalizadas), key=lambda par: (orden[par[0]], par[1])):
        if any(par in dentro_exactas for par in exactas_de_norma[clave] if par[0] == idioma):
            continue
        datos = normalizadas[clave][idioma]
        resultado["dentro_normalizada"].append({"idioma": idioma, "formas": sorted(datos["formas"]), "clave": clave,
                                                "colores": _colores(datos["colores"]), "delta": _distancia_maxima(datos["colores"])})
    for clave in sorted(_colores_distintos_entre_idiomas(normalizadas)):
        if any(exacta in entre_exactas for _, exacta in exactas_de_norma[clave]):
            continue
        grupo = normalizadas[clave]
        resultado["entre_normalizada"].append({"clave": clave, "idiomas": por_idiomas(grupo), "delta": _distancia_maxima(union(grupo))})
    return resultado


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
