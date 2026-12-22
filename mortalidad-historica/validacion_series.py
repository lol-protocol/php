"""Validación de las series: Londres, Inglaterra y la esperanza de vida."""
from comun import CALIDADES, REGIONES, SEXOS
from validacion_base import _entero, _filas, _leer, _numero
from validacion_campos import _anios, _estado_y_fuente, _numero_entre, _sin_repetir, _uno_de


def validar_londres(error):
    filas = _leer("londres_muertes", error)
    if filas is None:
        return []
    vistos = {}
    for i, f, aviso in _filas("londres_muertes", filas, error):
        anio = _entero(f["anio"], 1600, 1950)
        totales, viruela = _entero(f["muertes_totales"], 0), _entero(f["muertes_viruela"], 0)
        if anio is None:
            aviso(f"anio «{f['anio']}» no es un año")
        else:
            _sin_repetir(aviso, i, f"anio {anio}", vistos, anio)
        if totales is None or viruela is None:
            aviso("muertes_totales y muertes_viruela deben ser enteros no negativos")
        elif viruela > totales:
            aviso("las muertes por viruela superan las muertes totales")
        _estado_y_fuente(aviso, f)
    return filas


def validar_inglaterra(error):
    filas = _leer("inglaterra_tasas", error)
    if filas is None:
        return []
    anterior = None
    for i, f, aviso in _filas("inglaterra_tasas", filas, error):
        anio = _entero(f["anio"], 1500, 2100)
        if anio is None:
            aviso(f"anio «{f['anio']}» no es un año")
        elif anterior is not None and anio <= anterior:
            aviso(f"anio {anio} repetido o fuera de orden (el anterior es {anterior})")
        if anio is not None:
            anterior = anio
        for columna in ("natalidad", "mortalidad"):
            _numero_entre(aviso, f"{columna} «{f[columna]}» no es una tasa por mil razonable (entre 0 y 100)",
                          f[columna], 0, 100, exclusivo=True)
        _estado_y_fuente(aviso, f)
    return filas


def validar_esperanza_vida(error, paises):
    filas = _leer("esperanza_vida", error)
    if filas is None:
        return []
    vistos = {}
    for i, f, aviso in _filas("esperanza_vida", filas, error):
        cod = f["codigo"]
        if not (cod in paises or (cod.startswith("R:") and cod[2:] in REGIONES)):
            aviso(f"codigo «{cod}»: un país de paises.csv o R:<región> ({', '.join(REGIONES)})")
        desde, hasta = _anios(aviso, f)
        if hasta is None and f["hasta"] == "":
            aviso("falta hasta (un período siempre se cierra)")
        _uno_de(aviso, "sexo", f["sexo"], SEXOS)
        if _entero(f["edad"], 0, 110) is None:
            aviso(f"edad «{f['edad']}» debe ser un entero de 0 a 110")
        esperanza = _numero_entre(aviso, f"esperanza_restante «{f['esperanza_restante']}» debe ser un número de 0 a 120",
                                  f["esperanza_restante"], 0, 120)
        if f["supervivencia_hasta_edad"]:
            _numero_entre(aviso, "supervivencia_hasta_edad debe ser un número de 0 a 1",
                          f["supervivencia_hasta_edad"], 0, 1)
        baja, alta = _numero(f["incertidumbre_baja"]), _numero(f["incertidumbre_alta"])
        if (f["incertidumbre_baja"] == "") != (f["incertidumbre_alta"] == ""):
            aviso("incertidumbre_baja e incertidumbre_alta van juntas o ninguna")
        elif baja is not None and alta is not None and esperanza is not None and not baja <= esperanza <= alta:
            aviso("la esperanza debe quedar entre incertidumbre_baja e incertidumbre_alta")
        _uno_de(aviso, "calidad", f["calidad"], CALIDADES, femenino=True)
        _estado_y_fuente(aviso, f)
        clave = (cod, f["desde"], f["hasta"], f["sexo"], f["edad"])
        _sin_repetir(aviso, i, clave, vistos, clave)
    return filas
