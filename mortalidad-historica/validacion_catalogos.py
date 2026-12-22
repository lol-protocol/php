"""Validación de los catálogos: países, causas y hitos del registro civil."""
from comun import (
    CONFIANZAS, GRUPOS_CAUSA, HERENCIAS, IDIOMAS, INICIOS, RE_CIE10, RE_MONDO, RE_PAIS, REGIONES,
)
from textos import escritura_coherente
from validacion_base import _entero, _filas, _leer
from validacion_campos import _anios, _estado_y_fuente, _ids_unicos, _nombres_es_en, _sin_repetir, _uno_de


def validar_paises(error):
    """Valida paises.csv y devuelve {código: región}."""
    filas = _leer("paises", error)
    if filas is None:
        return {}
    vistos = {}
    for i, f, aviso in _filas("paises", filas, error):
        if not RE_PAIS.match(f["codigo"]):
            aviso(f"codigo «{f['codigo']}» debe ser un ISO alfa-2 en mayúsculas")
        _sin_repetir(aviso, i, f"codigo «{f['codigo']}»", vistos, f["codigo"])
        if not f["nombre"].strip():
            aviso("falta el nombre")
        _uno_de(aviso, "region", f["region"], REGIONES, femenino=True)
    return {f["codigo"]: f["region"] for f in filas}


def validar_causas_modernas(error):
    filas = _leer("causas_modernas", error)
    if filas is None:
        return set()
    ids = _ids_unicos("causas_modernas", filas, error)
    for i, f, aviso in _filas("causas_modernas", filas, error):
        _nombres_es_en(aviso, f)
        _uno_de(aviso, "grupo", f["grupo"], GRUPOS_CAUSA)
        for codigo in f["cie10"].split(";"):
            if not RE_CIE10.match(codigo):
                aviso(f"cie10 «{codigo}» no tiene la forma A00 ni A00.0")
    return ids


def validar_causas_historicas(error, causas):
    filas = _leer("causas_historicas", error)
    if filas is None:
        return []
    vistos = {}
    for i, f, aviso in _filas("causas_historicas", filas, error):
        if not f["termino"].strip():
            aviso("falta el término")
        if f["idioma"] not in IDIOMAS:
            aviso(f"idioma «{f['idioma']}»: no es uno de los {len(IDIOMAS)} (ISO 639-3)")
        elif f["termino"].strip() and not escritura_coherente(f["termino"].strip(), f["idioma"]):
            aviso(f"el término «{f['termino']}» no está escrito en la escritura de su idioma ({f['idioma']}): ¿idioma mal puesto?")
        if f["causa_id"] not in causas:
            aviso(f"causa_id «{f['causa_id']}» no está en causas_modernas.csv")
        _uno_de(aviso, "confianza", f["confianza"], CONFIANZAS, femenino=True)
        _anios(aviso, f, desde_obligatorio=False)
        _estado_y_fuente(aviso, f)
        clave = (f["termino"].strip().casefold(), f["idioma"], f["causa_id"])
        if clave in vistos:
            aviso(f"«{f['termino']}» ({f['idioma']}) con la misma causa ya está en la fila {vistos[clave]}")
        vistos.setdefault(clave, i)
    return filas


def validar_hereditarias(error):
    filas = _leer("hereditarias", error)
    if filas is None:
        return []
    _ids_unicos("hereditarias", filas, error)
    for i, f, aviso in _filas("hereditarias", filas, error):
        _nombres_es_en(aviso, f)
        _uno_de(aviso, "herencia", f["herencia"], HERENCIAS, femenino=True)
        if f["omim"] and not (f["omim"].isdigit() and len(f["omim"]) == 6):
            aviso(f"omim «{f['omim']}» debe tener 6 dígitos")
        if f["mondo"] and not RE_MONDO.match(f["mondo"]):
            aviso(f"mondo «{f['mondo']}» debe ser MONDO: y 7 dígitos")
        if f["omim"] and not f["mondo"]:
            aviso("un código OMIM sin su término MONDO no está verificado (ver «Enfermedades hereditarias»)")
        if not f["frecuencia_mayor_en"].strip():
            aviso("falta frecuencia_mayor_en (di «todas las poblaciones» si es el caso)")
        _uno_de(aviso, "inicio_tipico", f["inicio_tipico"], INICIOS)
        _estado_y_fuente(aviso, f)
    return filas


def validar_hitos(error, paises):
    filas = _leer("hitos_registro", error)
    if filas is None:
        return []
    vistos = {}
    for i, f, aviso in _filas("hitos_registro", filas, error):
        if f["codigo"] not in paises:
            aviso(f"codigo «{f['codigo']}» no está en paises.csv")
        if f["tipo"] not in ("civil", "parroquial"):
            aviso(f"tipo «{f['tipo']}»: debe ser civil o parroquial")
        if _entero(f["desde"], 0, 2100) is None:
            aviso(f"desde «{f['desde']}» no es un año")
        _estado_y_fuente(aviso, f)
        clave = (f["codigo"], f["tipo"])
        _sin_repetir(aviso, i, clave, vistos, clave)
    return filas
