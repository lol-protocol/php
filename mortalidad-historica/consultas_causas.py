"""Consultas de causas de muerte, regiones, epidemias y hitos del registro civil."""
import functools
from comun import CONFIANZAS, IDIOMAS, REGIONES, filas_csv, exportados
from textos import normalizar


_ORDEN_CONFIANZA = {confianza: orden for orden, confianza in enumerate(CONFIANZAS)}   # de la más segura a la menos


@functools.cache
def _causas_por_termino(idioma):
    """{término normalizado: sus causas modernas, de más a menos segura} de un idioma del glosario.

    Va por idioma, y no de todo el glosario, para que la primera consulta normalice solo los términos del suyo.
    """
    modernas = {c["id"]: c for c in filas_csv("causas_modernas")}
    causas = {}
    for fila in filas_csv("causas_historicas"):
        if fila["idioma"] == idioma:
            moderna = modernas[fila["causa_id"]]
            causas.setdefault(normalizar(fila["termino"]), []).append({
                "causa_id": fila["causa_id"],
                "nombre": moderna["nombre_spa"],
                "cie10": moderna["cie10"].split(";"),
                "confianza": fila["confianza"],
                "nota": fila["nota"],
            })
    for encontradas in causas.values():
        encontradas.sort(key=lambda r: (_ORDEN_CONFIANZA[r["confianza"]], r["nombre"]))
    return causas


def causa_moderna(termino, idioma):
    """Causas modernas a las que puede corresponder un término histórico, de más a menos segura.

    Cada resultado es un dict con `causa_id`, `nombre`, `cie10` (lista), `confianza` y `nota`. La
    comparación ignora mayúsculas, tildes y diacríticos. Devuelve una lista vacía si el término no
    está; no inventa una causa. Lanza ValueError si el idioma no es uno de los 20 (ISO 639-3).
    """
    if idioma not in IDIOMAS:
        raise ValueError(f"idioma «{idioma}»: debe ser un código ISO 639-3 de {sorted(IDIOMAS)}")
    # Copias: quien llama puede cambiar lo que recibe sin tocar el índice.
    return [{**causa, "cie10": list(causa["cie10"])} for causa in _causas_por_termino(idioma).get(normalizar(termino), [])]


@functools.cache
def _region_por_pais():
    return {fila["codigo"]: fila["region"] for fila in filas_csv("paises")}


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
    for fila in filas_csv("epidemias"):
        desde = int(fila["desde"])
        hasta = int(fila["hasta"]) if fila["hasta"] else None
        regiones = fila["regiones"].split(";")
        paises = [c for c in fila["paises"].split(";") if c]
        if not (desde <= anio and (hasta is None or anio <= hasta)):
            continue
        if region is not None and region not in regiones:
            continue
        if pais is not None and not (pais in paises or (not paises and region_de(pais) in regiones)):
            continue
        resultado.append({**fila, "regiones": regiones, "paises": paises})
    return sorted(resultado, key=lambda fila: (int(fila["desde"]), fila["id"]))


def hitos_de(codigo):
    """Hitos de registro (civil o parroquial) de un país (ISO alfa-2), del más antiguo al más reciente."""
    return sorted((fila for fila in filas_csv("hitos_registro") if fila["codigo"] == codigo), key=lambda fila: int(fila["desde"]))


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = exportados(globals(), __name__)
