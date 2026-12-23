"""Validación de las epidemias, las revisiones y el modelo log-cuadrático."""
import re
from datetime import date

import modelo
from comun import CONFIANZAS, IDIOMAS, RE_FECHA, RESULTADOS_REVISION, REGIONES
from validacion_base import como_entero, recorrer_filas, leer_tabla, leer_tabla_o_nada
from validacion_campos import anios_de_fila, estado_y_fuente, ids_unicos, numero_entre, uno_de


def es_fecha(texto):
    """Si es AAAA-MM-DD y ese día existe. La forma se mira aparte: desde Python 3.11, fromisoformat acepta también «20261120»."""
    try:
        return RE_FECHA.fullmatch(texto) is not None and date.fromisoformat(texto) is not None
    except ValueError:
        return False


def validar_epidemias(error, causas, paises):
    filas = leer_tabla("epidemias", error)
    ids_unicos("epidemias", filas, error)
    for _, fila, aviso in recorrer_filas("epidemias", filas, error):
        anios_de_fila(aviso, fila)
        if fila["causa_id"] and fila["causa_id"] not in causas:
            aviso(f"causa_id «{fila['causa_id']}» no está en causas_modernas.csv")
        regiones = [r for r in fila["regiones"].split(";") if r]
        if not regiones:
            aviso("faltan las regiones")
        for r in regiones:
            uno_de(aviso, "región", r, REGIONES, femenino=True)
        for codigo in [c for c in fila["paises"].split(";") if c]:
            if codigo not in paises:
                aviso(f"país «{codigo}» no está en paises.csv")
            elif paises[codigo] not in regiones:
                aviso(f"país «{codigo}» es de {paises[codigo]}, que no está entre las regiones de la epidemia")
        uno_de(aviso, "confianza", fila["confianza"], CONFIANZAS, femenino=True)
        minimo, maximo = como_entero(fila["muertes_min"], 0), como_entero(fila["muertes_max"], 0)
        for campo, valor in (("muertes_min", minimo), ("muertes_max", maximo)):
            if fila[campo] and valor is None:
                aviso(f"{campo} «{fila[campo]}» no es un entero positivo")
        if (fila["muertes_min"] == "") != (fila["muertes_max"] == ""):
            aviso("muertes_min y muertes_max van juntas o ninguna")
        if minimo is not None and maximo is not None and minimo > maximo:
            aviso("muertes_min es mayor que muertes_max")
        estado_y_fuente(aviso, fila)
    return filas


def validar_revisiones(error):
    """Valida revisiones.csv. Una revisión de un término que ya no existe («huérfana») no es un error: sale en el informe."""
    filas = leer_tabla("revisiones", error)
    vistos = {}
    for i, fila, aviso in recorrer_filas("revisiones", filas, error):
        if fila["idioma"] not in IDIOMAS:
            aviso(f"idioma «{fila['idioma']}»: no es uno de los {len(IDIOMAS)} (ISO 639-3)")
        if not fila["termino"].strip() or not fila["causa_id"].strip():
            aviso("faltan el término o la causa")
        if not re.fullmatch(r"[0-9a-f]{8}", fila["huella"]):
            aviso(f"huella «{fila['huella']}»: debe ser 8 dígitos hexadecimales")
        uno_de(aviso, "resultado", fila["resultado"], RESULTADOS_REVISION)
        if not fila["revisor"].strip():
            aviso("falta el revisor")
        if not es_fecha(fila["fecha"]):
            aviso(f"fecha «{fila['fecha']}»: debe ser AAAA-MM-DD y existir en el calendario")
        if fila["resultado"] != "correcto" and not fila["nota"].strip():
            aviso(f"un resultado «{fila['resultado']}» necesita su nota")
        clave = (fila["revisor"].strip().casefold(), fila["idioma"], fila["termino"].casefold(), fila["causa_id"])
        if clave in vistos:
            aviso(f"el revisor ya revisó este término en la fila {vistos[clave]}: edita esa fila")
        vistos.setdefault(clave, i)
    return filas


def validar_modelo(error):
    filas = leer_tabla_o_nada("modelo_logcuadratico", error)
    if filas is None:
        return []
    esperadas = [(sexo, str(edad)) for sexo in modelo.SEXOS for edad in modelo.EDADES]
    if [(fila["sexo"], fila["edad"]) for fila in filas] != esperadas:
        error("modelo_logcuadratico", None, f"debe haber una fila por sexo {modelo.SEXOS} y grupo de edad {modelo.EDADES}, en ese orden")
    for _, fila, aviso in recorrer_filas("modelo_logcuadratico", filas, error):
        for columna in ("ax", "bx", "cx", "vx"):
            numero_entre(aviso, f"{columna} «{fila[columna]}» no es un número razonable", fila[columna], -100, 100)
    return filas
