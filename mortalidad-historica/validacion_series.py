"""Validación de las series: Londres, Inglaterra y la esperanza de vida."""
from comun import (
    CALIDADES, CAUSAS_DELICADAS, CONFIANZAS, DATOS, ESTADOS, GRUPOS_CAUSA, HERENCIAS, IDIOMAS, INICIOS, POR_IDIOMA, RAIZ,
    RE_FECHA, RESULTADOS_REVISION, cie10_compacto, escritura_coherente, huella,
    RE_CIE10, RE_ID, RE_MONDO, RE_PAIS, REGIONES, SEXOS, leer_csv,
)
from validacion_base import _anios, _entero, _estado_y_fuente, _leer, _numero


def validar_londres(error):
    filas = _leer("londres_muertes", error)
    if filas is None:
        return []
    vistos = {}
    for i, f in enumerate(filas, start=2):
        anio = _entero(f["anio"], 1600, 1950)
        totales, viruela = _entero(f["muertes_totales"], 0), _entero(f["muertes_viruela"], 0)
        if anio is None:
            error("londres_muertes", i, f"anio «{f['anio']}» no es un año")
        elif anio in vistos:
            error("londres_muertes", i, f"anio {anio} repetido (ya está en la fila {vistos[anio]})")
        else:
            vistos[anio] = i
        if totales is None or viruela is None:
            error("londres_muertes", i, "muertes_totales y muertes_viruela deben ser enteros no negativos")
        elif viruela > totales:
            error("londres_muertes", i, "las muertes por viruela superan las muertes totales")
        _estado_y_fuente("londres_muertes", i, f, error)
    return filas


def validar_inglaterra(error):
    filas = _leer("inglaterra_tasas", error)
    if filas is None:
        return []
    anterior = None
    for i, f in enumerate(filas, start=2):
        anio = _entero(f["anio"], 1500, 2100)
        if anio is None:
            error("inglaterra_tasas", i, f"anio «{f['anio']}» no es un año")
        elif anterior is not None and anio <= anterior:
            error("inglaterra_tasas", i, f"anio {anio} repetido o fuera de orden (el anterior es {anterior})")
        if anio is not None:
            anterior = anio
        for columna in ("natalidad", "mortalidad"):
            valor = _numero(f[columna])
            if valor is None or valor != valor or not 0 < valor < 100:
                error("inglaterra_tasas", i, f"{columna} «{f[columna]}» no es una tasa por mil razonable (entre 0 y 100)")
        _estado_y_fuente("inglaterra_tasas", i, f, error)
    return filas


def validar_esperanza_vida(error, paises):
    filas = _leer("esperanza_vida", error)
    if filas is None:
        return []
    vistos = {}
    for i, f in enumerate(filas, start=2):
        cod = f["codigo"]
        if not (cod in paises or (cod.startswith("R:") and cod[2:] in REGIONES)):
            error("esperanza_vida", i, f"codigo «{cod}»: un país de paises.csv o R:<región> ({', '.join(REGIONES)})")
        desde, hasta = _anios("esperanza_vida", i, f, error)
        if hasta is None and f["hasta"] == "":
            error("esperanza_vida", i, "falta hasta (un período siempre se cierra)")
        if f["sexo"] not in SEXOS:
            error("esperanza_vida", i, f"sexo «{f['sexo']}»: debe ser uno de {SEXOS}")
        if _entero(f["edad"], 0, 110) is None:
            error("esperanza_vida", i, f"edad «{f['edad']}» debe ser un entero de 0 a 110")
        esperanza = _numero(f["esperanza_restante"])
        if esperanza is None or esperanza < 0 or esperanza > 120:
            error("esperanza_vida", i, f"esperanza_restante «{f['esperanza_restante']}» debe ser un número de 0 a 120")
        if f["supervivencia_hasta_edad"]:
            s = _numero(f["supervivencia_hasta_edad"])
            if s is None or not 0 <= s <= 1:
                error("esperanza_vida", i, "supervivencia_hasta_edad debe ser un número de 0 a 1")
        baja, alta = _numero(f["incertidumbre_baja"]), _numero(f["incertidumbre_alta"])
        if (f["incertidumbre_baja"] == "") != (f["incertidumbre_alta"] == ""):
            error("esperanza_vida", i, "incertidumbre_baja e incertidumbre_alta van juntas o ninguna")
        elif baja is not None and alta is not None and esperanza is not None and not baja <= esperanza <= alta:
            error("esperanza_vida", i, "la esperanza debe quedar entre incertidumbre_baja e incertidumbre_alta")
        if f["calidad"] not in CALIDADES:
            error("esperanza_vida", i, f"calidad «{f['calidad']}»: debe ser una de {CALIDADES}")
        _estado_y_fuente("esperanza_vida", i, f, error)
        clave = (cod, f["desde"], f["hasta"], f["sexo"], f["edad"])
        if clave in vistos:
            error("esperanza_vida", i, f"{clave} repetido (ya está en la fila {vistos[clave]})")
        vistos.setdefault(clave, i)
    return filas


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
