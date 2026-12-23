"""Validación de las series: Londres, Inglaterra y la esperanza de vida."""
from comun import CALIDADES, REGIONES, SEXOS
from modelo_lectura import EDAD_MAXIMA
from validacion_base import como_entero, recorrer_filas, leer_tabla, como_numero
from validacion_campos import anio_valido, anios_de_fila, estado_y_fuente, numero_entre, sin_repetir, uno_de


def validar_londres(error):
    filas = leer_tabla("londres_muertes", error)
    vistos = {}
    for i, fila, aviso in recorrer_filas("londres_muertes", filas, error):
        anio = anio_valido(aviso, fila, "anio", 1600, 1950)
        totales, viruela = como_entero(fila["muertes_totales"], 0), como_entero(fila["muertes_viruela"], 0)
        if anio is not None:
            sin_repetir(aviso, i, f"anio {anio}", vistos, anio)
        if totales is None or viruela is None:
            aviso("muertes_totales y muertes_viruela deben ser enteros no negativos")
        elif viruela > totales:
            aviso("las muertes por viruela superan las muertes totales")
        estado_y_fuente(aviso, fila)
    return filas


def validar_inglaterra(error):
    filas = leer_tabla("inglaterra_tasas", error)
    anterior = None
    for _, fila, aviso in recorrer_filas("inglaterra_tasas", filas, error):
        anio = anio_valido(aviso, fila, "anio", 1500, 2100)
        if anio is not None:
            if anterior is not None and anio <= anterior:
                aviso(f"anio {anio} repetido o fuera de orden (el anterior es {anterior})")
            anterior = anio
        for columna in ("natalidad", "mortalidad"):
            numero_entre(aviso, f"{columna} «{fila[columna]}» no es una tasa por mil razonable (entre 0 y 100)",
                          fila[columna], 0, 100, exclusivo=True)
        estado_y_fuente(aviso, fila)
    return filas


def validar_esperanza_vida(error, paises):
    filas = leer_tabla("esperanza_vida", error)
    vistos = {}
    for i, fila, aviso in recorrer_filas("esperanza_vida", filas, error):
        cod = fila["codigo"]
        if not (cod in paises or (cod.startswith("R:") and cod[2:] in REGIONES)):
            aviso(f"codigo «{cod}»: un país de paises.csv o R:<región> ({', '.join(REGIONES)})")
        desde, hasta = anios_de_fila(aviso, fila)
        if hasta is None and fila["hasta"] == "":
            aviso("falta hasta (un período siempre se cierra)")
        uno_de(aviso, "sexo", fila["sexo"], SEXOS)
        if como_entero(fila["edad"], 0, EDAD_MAXIMA) is None:
            aviso(f"edad «{fila['edad']}» debe ser un entero de 0 a {EDAD_MAXIMA}")
        esperanza = numero_entre(aviso, f"esperanza_restante «{fila['esperanza_restante']}» debe ser un número de 0 a 120",
                                  fila["esperanza_restante"], 0, 120)
        if fila["supervivencia_hasta_edad"]:
            numero_entre(aviso, "supervivencia_hasta_edad debe ser un número de 0 a 1",
                          fila["supervivencia_hasta_edad"], 0, 1)
        baja, alta = como_numero(fila["incertidumbre_baja"]), como_numero(fila["incertidumbre_alta"])
        for campo, valor in (("incertidumbre_baja", baja), ("incertidumbre_alta", alta)):
            if fila[campo] and valor is None:
                aviso(f"{campo} «{fila[campo]}» no es un número")
        if (fila["incertidumbre_baja"] == "") != (fila["incertidumbre_alta"] == ""):
            aviso("incertidumbre_baja e incertidumbre_alta van juntas o ninguna")
        elif baja is not None and alta is not None and esperanza is not None and not baja <= esperanza <= alta:
            aviso("la esperanza debe quedar entre incertidumbre_baja e incertidumbre_alta")
        uno_de(aviso, "calidad", fila["calidad"], CALIDADES, femenino=True)
        estado_y_fuente(aviso, fila)
        clave = (cod, fila["desde"], fila["hasta"], fila["sexo"], fila["edad"])
        sin_repetir(aviso, i, clave, vistos, clave)
    return filas
