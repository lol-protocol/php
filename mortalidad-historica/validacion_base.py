"""Base de la validación de los CSV de datos/: columnas, el acumulador de errores y los lectores de valores.
Las reglas por campo (uno de, sin repetir, años, estado y fuente) están en validacion_campos.py."""
from functools import partial

from comun import DATOS, leer_csv


COLUMNAS = {
    "paises": ["codigo", "nombre", "region"],
    "causas_modernas": ["id", "nombre_spa", "nombre_eng", "cie10", "grupo"],
    "causas_historicas": ["termino", "idioma", "causa_id", "confianza", "desde", "hasta", "nota", "estado", "fuente"],
    "epidemias": ["id", "nombre", "agente", "causa_id", "desde", "hasta", "regiones", "paises", "mortalidad",
                  "muertes_min", "muertes_max", "confianza", "nota", "estado", "fuente"],
    "revisiones": ["idioma", "termino", "causa_id", "huella", "resultado", "revisor", "fecha", "nota"],
    "hereditarias": ["id", "nombre_spa", "nombre_eng", "herencia", "omim", "mondo", "frecuencia_mayor_en",
                     "inicio_tipico", "nota", "estado", "fuente"],
    "hitos_registro": ["codigo", "tipo", "desde", "nota", "estado", "fuente"],
    "modelo_logcuadratico": ["sexo", "edad", "ax", "bx", "cx", "vx"],
    "londres_muertes": ["anio", "muertes_totales", "muertes_viruela", "estado", "fuente"],
    "inglaterra_tasas": ["anio", "natalidad", "mortalidad", "estado", "fuente"],
    "esperanza_vida": ["codigo", "desde", "hasta", "sexo", "edad", "esperanza_restante",
                       "supervivencia_hasta_edad", "incertidumbre_baja", "incertidumbre_alta", "calidad",
                       "estado", "fuente"],
}


class Errores:
    """Junta los errores con la fila en que ocurren, para decirlos todos de una vez."""

    def __init__(self):
        self.lista = []

    def __call__(self, archivo, fila, mensaje):
        donde = archivo if fila is None else f"{archivo}.csv fila {fila}"
        self.lista.append(f"{donde}: {mensaje}")

    def en(self, archivo, fila):
        """Un `aviso(mensaje)` ya atado a ese archivo y esa fila: lo que reciben las reglas por campo."""
        return partial(self, archivo, fila)


def como_entero(valor, minimo=None, maximo=None):
    """int del texto, o None si no es un entero (o sale del rango)."""
    try:
        n = int(valor)
    except (TypeError, ValueError):
        return None
    if (minimo is not None and n < minimo) or (maximo is not None and n > maximo):
        return None
    return n


def como_numero(valor):
    try:
        return float(valor)
    except (TypeError, ValueError):
        return None


def recorrer_filas(nombre, filas, error):
    """(número de fila, fila, aviso) de cada fila del CSV `nombre`; la fila 1 es el encabezado, así que se cuenta desde 2."""
    for i, fila in enumerate(filas, start=2):
        yield i, fila, error.en(nombre, i)


def leer_tabla_o_nada(nombre, error):
    """Filas del CSV, o None si faltan columnas o sobran (el error ya quedó anotado)."""
    columnas, filas = leer_csv(DATOS / f"{nombre}.csv")
    if columnas != COLUMNAS[nombre]:
        error(nombre, None, f"las columnas deberían ser {COLUMNAS[nombre]} y son {columnas}")
        return None
    return filas


def leer_tabla(nombre, error):
    """Filas del CSV; ninguna si faltan columnas o sobran (el error ya quedó anotado, y no hay nada más que revisar)."""
    filas = leer_tabla_o_nada(nombre, error)
    return [] if filas is None else filas
