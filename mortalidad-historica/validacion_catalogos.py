"""Validación de los catálogos: países, causas y hitos del registro civil."""
from comun import (
    CONFIANZAS, GRUPOS_CAUSA, HERENCIAS, IDIOMAS, INICIOS, RE_CIE10, RE_MONDO, RE_PAIS, REGIONES,
)
from textos import escritura_coherente
from validacion_base import como_entero, recorrer_filas, leer_tabla
from validacion_campos import anios_de_fila, estado_y_fuente, ids_unicos, nombres_es_en, sin_repetir, uno_de


def validar_paises(error):
    """Valida paises.csv y devuelve {código: región}."""
    filas = leer_tabla("paises", error)
    if filas is None:
        return {}
    vistos = {}
    for i, fila, aviso in recorrer_filas("paises", filas, error):
        if not RE_PAIS.match(fila["codigo"]):
            aviso(f"codigo «{fila['codigo']}» debe ser un ISO alfa-2 en mayúsculas")
        sin_repetir(aviso, i, f"codigo «{fila['codigo']}»", vistos, fila["codigo"])
        if not fila["nombre"].strip():
            aviso("falta el nombre")
        uno_de(aviso, "region", fila["region"], REGIONES, femenino=True)
    return {fila["codigo"]: fila["region"] for fila in filas}


def validar_causas_modernas(error):
    filas = leer_tabla("causas_modernas", error)
    if filas is None:
        return set()
    ids = ids_unicos("causas_modernas", filas, error)
    for _, fila, aviso in recorrer_filas("causas_modernas", filas, error):
        nombres_es_en(aviso, fila)
        uno_de(aviso, "grupo", fila["grupo"], GRUPOS_CAUSA)
        for codigo in fila["cie10"].split(";"):
            if not RE_CIE10.match(codigo):
                aviso(f"cie10 «{codigo}» no tiene la forma A00 ni A00.0")
    return ids


def validar_causas_historicas(error, causas):
    filas = leer_tabla("causas_historicas", error)
    if filas is None:
        return []
    vistos = {}
    for i, fila, aviso in recorrer_filas("causas_historicas", filas, error):
        if not fila["termino"].strip():
            aviso("falta el término")
        if fila["idioma"] not in IDIOMAS:
            aviso(f"idioma «{fila['idioma']}»: no es uno de los {len(IDIOMAS)} (ISO 639-3)")
        elif fila["termino"].strip() and not escritura_coherente(fila["termino"].strip(), fila["idioma"]):
            aviso(f"el término «{fila['termino']}» no está escrito en la escritura de su idioma ({fila['idioma']}): ¿idioma mal puesto?")
        if fila["causa_id"] not in causas:
            aviso(f"causa_id «{fila['causa_id']}» no está en causas_modernas.csv")
        uno_de(aviso, "confianza", fila["confianza"], CONFIANZAS, femenino=True)
        anios_de_fila(aviso, fila, desde_obligatorio=False)
        estado_y_fuente(aviso, fila)
        clave = (fila["termino"].strip().casefold(), fila["idioma"], fila["causa_id"])
        if clave in vistos:
            aviso(f"«{fila['termino']}» ({fila['idioma']}) con la misma causa ya está en la fila {vistos[clave]}")
        vistos.setdefault(clave, i)
    return filas


def validar_hereditarias(error):
    filas = leer_tabla("hereditarias", error)
    if filas is None:
        return []
    ids_unicos("hereditarias", filas, error)
    for _, fila, aviso in recorrer_filas("hereditarias", filas, error):
        nombres_es_en(aviso, fila)
        uno_de(aviso, "herencia", fila["herencia"], HERENCIAS, femenino=True)
        if fila["omim"] and not (fila["omim"].isdigit() and len(fila["omim"]) == 6):
            aviso(f"omim «{fila['omim']}» debe tener 6 dígitos")
        if fila["mondo"] and not RE_MONDO.match(fila["mondo"]):
            aviso(f"mondo «{fila['mondo']}» debe ser MONDO: y 7 dígitos")
        if fila["omim"] and not fila["mondo"]:
            aviso("un código OMIM sin su término MONDO no está verificado (ver «Enfermedades hereditarias»)")
        if not fila["frecuencia_mayor_en"].strip():
            aviso("falta frecuencia_mayor_en (di «todas las poblaciones» si es el caso)")
        uno_de(aviso, "inicio_tipico", fila["inicio_tipico"], INICIOS)
        estado_y_fuente(aviso, fila)
    return filas


def validar_hitos(error, paises):
    filas = leer_tabla("hitos_registro", error)
    if filas is None:
        return []
    vistos = {}
    for i, fila, aviso in recorrer_filas("hitos_registro", filas, error):
        if fila["codigo"] not in paises:
            aviso(f"codigo «{fila['codigo']}» no está en paises.csv")
        if fila["tipo"] not in ("civil", "parroquial"):
            aviso(f"tipo «{fila['tipo']}»: debe ser civil o parroquial")
        if como_entero(fila["desde"], 0, 2100) is None:
            aviso(f"desde «{fila['desde']}» no es un año")
        estado_y_fuente(aviso, fila)
        clave = (fila["codigo"], fila["tipo"])
        sin_repetir(aviso, i, clave, vistos, clave)
    return filas
