"""Validación de las epidemias, las revisiones y el modelo log-cuadrático."""
import re
import modelo
from comun import (
    CALIDADES, CAUSAS_DELICADAS, CONFIANZAS, DATOS, ESTADOS, GRUPOS_CAUSA, HERENCIAS, IDIOMAS, INICIOS, POR_IDIOMA, RAIZ,
    RE_FECHA, RESULTADOS_REVISION, cie10_compacto, escritura_coherente, huella,
    RE_CIE10, RE_ID, RE_MONDO, RE_PAIS, REGIONES, SEXOS, leer_csv,
)
from validacion_base import _anios, _entero, _estado_y_fuente, _ids_unicos, _leer, _numero


def validar_epidemias(error, causas, paises):
    filas = _leer("epidemias", error)
    if filas is None:
        return []
    _ids_unicos("epidemias", filas, error)
    for i, f in enumerate(filas, start=2):
        _anios("epidemias", i, f, error)
        if f["causa_id"] and f["causa_id"] not in causas:
            error("epidemias", i, f"causa_id «{f['causa_id']}» no está en causas_modernas.csv")
        regiones = [r for r in f["regiones"].split(";") if r]
        if not regiones:
            error("epidemias", i, "faltan las regiones")
        for r in regiones:
            if r not in REGIONES:
                error("epidemias", i, f"región «{r}»: debe ser una de {REGIONES}")
        for codigo in [c for c in f["paises"].split(";") if c]:
            if codigo not in paises:
                error("epidemias", i, f"país «{codigo}» no está en paises.csv")
            elif paises[codigo] not in regiones:
                error("epidemias", i, f"país «{codigo}» es de {paises[codigo]}, que no está entre las regiones de la epidemia")
        if f["confianza"] not in CONFIANZAS:
            error("epidemias", i, f"confianza «{f['confianza']}»: debe ser una de {CONFIANZAS}")
        minimo, maximo = _entero(f["muertes_min"], 0), _entero(f["muertes_max"], 0)
        for campo, valor in (("muertes_min", minimo), ("muertes_max", maximo)):
            if f[campo] and valor is None:
                error("epidemias", i, f"{campo} «{f[campo]}» no es un entero positivo")
        if (f["muertes_min"] == "") != (f["muertes_max"] == ""):
            error("epidemias", i, "muertes_min y muertes_max van juntas o ninguna")
        if minimo is not None and maximo is not None and minimo > maximo:
            error("epidemias", i, "muertes_min es mayor que muertes_max")
        _estado_y_fuente("epidemias", i, f, error)
    return filas


def validar_revisiones(error):
    """Valida revisiones.csv. Una revisión de un término que ya no existe («huérfana») no es un error: sale en el informe."""
    filas = _leer("revisiones", error)
    if filas is None:
        return []
    vistos = {}
    for i, f in enumerate(filas, start=2):
        if f["idioma"] not in IDIOMAS:
            error("revisiones", i, f"idioma «{f['idioma']}»: no es uno de los {len(IDIOMAS)} (ISO 639-3)")
        if not f["termino"].strip() or not f["causa_id"].strip():
            error("revisiones", i, "faltan el término o la causa")
        if not re.match(r"^[0-9a-f]{8}$", f["huella"]):
            error("revisiones", i, f"huella «{f['huella']}»: debe ser 8 dígitos hexadecimales")
        if f["resultado"] not in RESULTADOS_REVISION:
            error("revisiones", i, f"resultado «{f['resultado']}»: debe ser uno de {RESULTADOS_REVISION}")
        if not f["revisor"].strip():
            error("revisiones", i, "falta el revisor")
        if not RE_FECHA.match(f["fecha"]):
            error("revisiones", i, f"fecha «{f['fecha']}»: debe ser AAAA-MM-DD")
        if f["resultado"] != "correcto" and not f["nota"].strip():
            error("revisiones", i, f"un resultado «{f['resultado']}» necesita su nota")
        clave = (f["revisor"].strip().casefold(), f["idioma"], f["termino"].casefold(), f["causa_id"])
        if clave in vistos:
            error("revisiones", i, f"el revisor ya revisó este término en la fila {vistos[clave]}: edita esa fila")
        vistos.setdefault(clave, i)
    return filas


def validar_modelo(error):
    filas = _leer("modelo_logcuadratico", error)
    if filas is None:
        return []
    esperadas = [(sexo, str(edad)) for sexo in modelo.SEXOS for edad in modelo.EDADES]
    if [(f["sexo"], f["edad"]) for f in filas] != esperadas:
        error("modelo_logcuadratico", None, f"debe haber una fila por sexo {modelo.SEXOS} y grupo de edad {modelo.EDADES}, en ese orden")
    for i, f in enumerate(filas, start=2):
        for columna in ("ax", "bx", "cx", "vx"):
            valor = _numero(f[columna])
            if valor is None or valor != valor or abs(valor) > 100:
                error("modelo_logcuadratico", i, f"{columna} «{f[columna]}» no es un número razonable")
    return filas


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
