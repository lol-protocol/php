"""Consultas de causas de muerte, regiones, epidemias y hitos del registro civil."""
import functools
from comun import IDIOMAS, REGIONES, SEXOS, filas_csv, normalizar


_ORDEN_CONFIANZA = {"alta": 0, "media": 1, "baja": 2}


def causa_moderna(termino, idioma):
    """Causas modernas a las que puede corresponder un término histórico, de más a menos segura.

    Cada resultado es un dict con `causa_id`, `nombre`, `cie10` (lista), `confianza` y `nota`. La
    comparación ignora mayúsculas, tildes y diacríticos. Devuelve una lista vacía si el término no
    está; no inventa una causa. Lanza ValueError si el idioma no es uno de los 20 (ISO 639-3).
    """
    if idioma not in IDIOMAS:
        raise ValueError(f"idioma «{idioma}»: debe ser un código ISO 639-3 de {sorted(IDIOMAS)}")
    modernas = {c["id"]: c for c in filas_csv("causas_modernas")}
    clave = normalizar(termino)
    encontradas = [
        {
            "causa_id": f["causa_id"],
            "nombre": modernas[f["causa_id"]]["nombre_spa"],
            "cie10": modernas[f["causa_id"]]["cie10"].split(";"),
            "confianza": f["confianza"],
            "nota": f["nota"],
        }
        for f in filas_csv("causas_historicas")
        if f["idioma"] == idioma and normalizar(f["termino"]) == clave
    ]
    return sorted(encontradas, key=lambda r: (_ORDEN_CONFIANZA[r["confianza"]], r["nombre"]))


@functools.cache
def _region_por_pais():
    return {f["codigo"]: f["region"] for f in filas_csv("paises")}


def region_de(pais):
    """Región (África, América, Asia, Europa u Oceanía) de un país por su ISO alfa-2, o None si no está."""
    return _region_por_pais().get(pais)


def epidemias_en(anio, region=None, pais=None):
    """Epidemias que cubren un año, filtradas por región y/o por país.

    `region` es una de África, América, Asia, Europa, Oceanía; `pais`, un ISO alfa-2 de paises.csv. Una
    epidemia sin `hasta` sigue abierta. Con `pais`, salen las que lo nombran en `paises` y las que no
    nombran ningún país pero cubren su región (la peste negra para Italia, no para Chile). Cada resultado
    es la fila del CSV (dict), con `regiones` y `paises` como listas. Lanza ValueError si la región o el
    país no existen.
    """
    if region is not None and region not in REGIONES:
        raise ValueError(f"región «{region}»: debe ser una de {REGIONES}")
    if pais is not None and region_de(pais) is None:
        raise ValueError(f"país «{pais}»: no está en paises.csv (ISO alfa-2 en mayúsculas)")
    resultado = []
    for f in filas_csv("epidemias"):
        desde = int(f["desde"])
        hasta = int(f["hasta"]) if f["hasta"] else None
        regiones = f["regiones"].split(";")
        paises = [c for c in f["paises"].split(";") if c]
        if not (desde <= anio and (hasta is None or anio <= hasta)):
            continue
        if region is not None and region not in regiones:
            continue
        if pais is not None and not (pais in paises or (not paises and region_de(pais) in regiones)):
            continue
        resultado.append({**f, "regiones": regiones, "paises": paises})
    return sorted(resultado, key=lambda f: (int(f["desde"]), f["id"]))


def hitos_de(codigo):
    """Hitos de registro (civil o parroquial) de un país (ISO alfa-2), del más antiguo al más reciente."""
    return sorted((f for f in filas_csv("hitos_registro") if f["codigo"] == codigo), key=lambda f: int(f["desde"]))


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
