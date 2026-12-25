"""Base de la validación de los CSV de datos/: columnas, el acumulador de errores y los lectores de valores.
Las reglas por campo (uno de, sin repetir, años, estado y fuente) están en validacion_campos.py."""
import re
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


# Solo cifras normales: int() y float() también leen «1_629», « 1629» o cifras de otros alfabetos, que PHP y JavaScript no.
RE_ENTERO = re.compile(r"-?[0-9]+")
RE_NUMERO = re.compile(r"-?[0-9]+(\.[0-9]+)?(e[-+]?[0-9]+)?")
# Los formatos de los identificadores y las fechas (se prueban con fullmatch).
RE_ID = re.compile(r"^[a-z0-9_]+$")
RE_CIE10 = re.compile(r"^[A-Z][0-9]{2}(\.[0-9])?$")
RE_PAIS = re.compile(r"^[A-Z]{2}$")
RE_MONDO = re.compile(r"^MONDO:[0-9]{7}$")
RE_OMIM = re.compile(r"^[0-9]{6}$")
RE_FECHA = re.compile(r"^[0-9]{4}-[0-9]{2}-[0-9]{2}$")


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
    if not RE_ENTERO.fullmatch(valor or ""):
        return None
    n = int(valor)
    if (minimo is not None and n < minimo) or (maximo is not None and n > maximo):
        return None
    return n


def como_numero(valor):
    """float del texto, o None si no es un número."""
    return float(valor) if RE_NUMERO.fullmatch(valor or "") else None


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
    for _, fila, aviso in recorrer_filas(nombre, filas, error):
        completar_fila(aviso, fila, columnas)
    return filas


def completar_fila(aviso, fila, columnas):
    """Anota si la fila tiene campos de más o de menos, y la deja con los justos (vacíos los que falten) para poder seguir
    revisándola. DictReader guarda los que sobran en la clave None y pone None en los que faltan."""
    sobran = fila.pop(None, [])
    faltan = [c for c in columnas if fila[c] is None]
    if sobran or faltan:
        aviso(f"tiene {len(columnas) + len(sobran) - len(faltan)} campos y deberían ser {len(columnas)} (¿una coma sin comillas?)")
    fila.update(dict.fromkeys(faltan, ""))


def leer_tabla(nombre, error):
    """Filas del CSV; ninguna si faltan columnas o sobran (el error ya quedó anotado, y no hay nada más que revisar)."""
    filas = leer_tabla_o_nada(nombre, error)
    return [] if filas is None else filas
