"""Validación de los catálogos: países, causas y hitos del registro civil."""
from comun import (
    exportados,
    CONFIANZAS, GRUPOS_CAUSA, HERENCIAS, IDIOMAS, INICIOS, escritura_coherente, RE_CIE10, RE_MONDO, RE_PAIS,
    REGIONES,
)
from validacion_base import _anios, _entero, _estado_y_fuente, _ids_unicos, _leer, _nombres_es_en, _sin_repetir, _uno_de


def validar_paises(error):
    """Valida paises.csv y devuelve {código: región}."""
    filas = _leer("paises", error)
    if filas is None:
        return {}
    vistos = {}
    for i, f in enumerate(filas, start=2):
        if not RE_PAIS.match(f["codigo"]):
            error("paises", i, f"codigo «{f['codigo']}» debe ser un ISO alfa-2 en mayúsculas")
        _sin_repetir("paises", i, error, f"codigo «{f['codigo']}»", vistos, f["codigo"])
        if not f["nombre"].strip():
            error("paises", i, "falta el nombre")
        _uno_de("paises", i, error, "region", f["region"], REGIONES, femenino=True)
    return {f["codigo"]: f["region"] for f in filas}


def validar_causas_modernas(error):
    filas = _leer("causas_modernas", error)
    if filas is None:
        return set()
    ids = _ids_unicos("causas_modernas", filas, error)
    for i, f in enumerate(filas, start=2):
        _nombres_es_en("causas_modernas", i, f, error)
        _uno_de("causas_modernas", i, error, "grupo", f["grupo"], GRUPOS_CAUSA)
        for codigo in f["cie10"].split(";"):
            if not RE_CIE10.match(codigo):
                error("causas_modernas", i, f"cie10 «{codigo}» no tiene la forma A00 ni A00.0")
    return ids


def validar_causas_historicas(error, causas):
    filas = _leer("causas_historicas", error)
    if filas is None:
        return []
    vistos = {}
    for i, f in enumerate(filas, start=2):
        if not f["termino"].strip():
            error("causas_historicas", i, "falta el término")
        if f["idioma"] not in IDIOMAS:
            error("causas_historicas", i, f"idioma «{f['idioma']}»: no es uno de los {len(IDIOMAS)} (ISO 639-3)")
        elif f["termino"].strip() and not escritura_coherente(f["termino"].strip(), f["idioma"]):
            error("causas_historicas", i, f"el término «{f['termino']}» no está escrito en la escritura de su idioma ({f['idioma']}): ¿idioma mal puesto?")
        if f["causa_id"] not in causas:
            error("causas_historicas", i, f"causa_id «{f['causa_id']}» no está en causas_modernas.csv")
        _uno_de("causas_historicas", i, error, "confianza", f["confianza"], CONFIANZAS, femenino=True)
        _anios("causas_historicas", i, f, error, desde_obligatorio=False)
        _estado_y_fuente("causas_historicas", i, f, error)
        clave = (f["termino"].strip().casefold(), f["idioma"], f["causa_id"])
        if clave in vistos:
            error("causas_historicas", i, f"«{f['termino']}» ({f['idioma']}) con la misma causa ya está en la fila {vistos[clave]}")
        vistos.setdefault(clave, i)
    return filas


def validar_hereditarias(error):
    filas = _leer("hereditarias", error)
    if filas is None:
        return []
    _ids_unicos("hereditarias", filas, error)
    for i, f in enumerate(filas, start=2):
        _nombres_es_en("hereditarias", i, f, error)
        _uno_de("hereditarias", i, error, "herencia", f["herencia"], HERENCIAS, femenino=True)
        if f["omim"] and not (f["omim"].isdigit() and len(f["omim"]) == 6):
            error("hereditarias", i, f"omim «{f['omim']}» debe tener 6 dígitos")
        if f["mondo"] and not RE_MONDO.match(f["mondo"]):
            error("hereditarias", i, f"mondo «{f['mondo']}» debe ser MONDO: y 7 dígitos")
        if f["omim"] and not f["mondo"]:
            error("hereditarias", i, "un código OMIM sin su término MONDO no está verificado (ver «Enfermedades hereditarias»)")
        if not f["frecuencia_mayor_en"].strip():
            error("hereditarias", i, "falta frecuencia_mayor_en (di «todas las poblaciones» si es el caso)")
        _uno_de("hereditarias", i, error, "inicio_tipico", f["inicio_tipico"], INICIOS)
        _estado_y_fuente("hereditarias", i, f, error)
    return filas


def validar_hitos(error, paises):
    filas = _leer("hitos_registro", error)
    if filas is None:
        return []
    vistos = {}
    for i, f in enumerate(filas, start=2):
        if f["codigo"] not in paises:
            error("hitos_registro", i, f"codigo «{f['codigo']}» no está en paises.csv")
        if f["tipo"] not in ("civil", "parroquial"):
            error("hitos_registro", i, f"tipo «{f['tipo']}»: debe ser civil o parroquial")
        if _entero(f["desde"], 0, 2100) is None:
            error("hitos_registro", i, f"desde «{f['desde']}» no es un año")
        _estado_y_fuente("hitos_registro", i, f, error)
        clave = (f["codigo"], f["tipo"])
        _sin_repetir("hitos_registro", i, error, clave, vistos, clave)
    return filas


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = exportados(globals(), __name__)
