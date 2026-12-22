"""Validación de las epidemias, las revisiones y el modelo log-cuadrático."""
import re
import modelo
from comun import CONFIANZAS, IDIOMAS, RE_FECHA, RESULTADOS_REVISION, REGIONES
from validacion_base import _entero, _filas, _leer
from validacion_campos import _anios, _estado_y_fuente, _ids_unicos, _numero_entre, _uno_de


def validar_epidemias(error, causas, paises):
    filas = _leer("epidemias", error)
    if filas is None:
        return []
    _ids_unicos("epidemias", filas, error)
    for i, f, aviso in _filas("epidemias", filas, error):
        _anios(aviso, f)
        if f["causa_id"] and f["causa_id"] not in causas:
            aviso(f"causa_id «{f['causa_id']}» no está en causas_modernas.csv")
        regiones = [r for r in f["regiones"].split(";") if r]
        if not regiones:
            aviso("faltan las regiones")
        for r in regiones:
            _uno_de(aviso, "región", r, REGIONES, femenino=True)
        for codigo in [c for c in f["paises"].split(";") if c]:
            if codigo not in paises:
                aviso(f"país «{codigo}» no está en paises.csv")
            elif paises[codigo] not in regiones:
                aviso(f"país «{codigo}» es de {paises[codigo]}, que no está entre las regiones de la epidemia")
        _uno_de(aviso, "confianza", f["confianza"], CONFIANZAS, femenino=True)
        minimo, maximo = _entero(f["muertes_min"], 0), _entero(f["muertes_max"], 0)
        for campo, valor in (("muertes_min", minimo), ("muertes_max", maximo)):
            if f[campo] and valor is None:
                aviso(f"{campo} «{f[campo]}» no es un entero positivo")
        if (f["muertes_min"] == "") != (f["muertes_max"] == ""):
            aviso("muertes_min y muertes_max van juntas o ninguna")
        if minimo is not None and maximo is not None and minimo > maximo:
            aviso("muertes_min es mayor que muertes_max")
        _estado_y_fuente(aviso, f)
    return filas


def validar_revisiones(error):
    """Valida revisiones.csv. Una revisión de un término que ya no existe («huérfana») no es un error: sale en el informe."""
    filas = _leer("revisiones", error)
    if filas is None:
        return []
    vistos = {}
    for i, f, aviso in _filas("revisiones", filas, error):
        if f["idioma"] not in IDIOMAS:
            aviso(f"idioma «{f['idioma']}»: no es uno de los {len(IDIOMAS)} (ISO 639-3)")
        if not f["termino"].strip() or not f["causa_id"].strip():
            aviso("faltan el término o la causa")
        if not re.match(r"^[0-9a-f]{8}$", f["huella"]):
            aviso(f"huella «{f['huella']}»: debe ser 8 dígitos hexadecimales")
        _uno_de(aviso, "resultado", f["resultado"], RESULTADOS_REVISION)
        if not f["revisor"].strip():
            aviso("falta el revisor")
        if not RE_FECHA.match(f["fecha"]):
            aviso(f"fecha «{f['fecha']}»: debe ser AAAA-MM-DD")
        if f["resultado"] != "correcto" and not f["nota"].strip():
            aviso(f"un resultado «{f['resultado']}» necesita su nota")
        clave = (f["revisor"].strip().casefold(), f["idioma"], f["termino"].casefold(), f["causa_id"])
        if clave in vistos:
            aviso(f"el revisor ya revisó este término en la fila {vistos[clave]}: edita esa fila")
        vistos.setdefault(clave, i)
    return filas


def validar_modelo(error):
    filas = _leer("modelo_logcuadratico", error)
    if filas is None:
        return []
    esperadas = [(sexo, str(edad)) for sexo in modelo.SEXOS for edad in modelo.EDADES]
    if [(f["sexo"], f["edad"]) for f in filas] != esperadas:
        error("modelo_logcuadratico", None, f"debe haber una fila por sexo {modelo.SEXOS} y grupo de edad {modelo.EDADES}, en ese orden")
    for i, f, aviso in _filas("modelo_logcuadratico", filas, error):
        for columna in ("ax", "bx", "cx", "vx"):
            _numero_entre(aviso, f"{columna} «{f[columna]}» no es un número razonable", f[columna], -100, 100)
    return filas
