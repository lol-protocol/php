"""Constantes, lectura y validación de los CSV."""
from pathlib import Path
import math
import sys
from collections import Counter
from comun import filas_csv, leer_csv


DETALLE = Path(__file__).resolve().parent / "datos_detalle.csv"
COLUMNAS_FINAL = [
    "codigo", "pais", "tipo", "region",
    "indice_genealogia", "indice_operabilidad", "prioridad_genealogia", "excluido_genealogia",
    "motivo_exclusion_genealogia",
    "indice_lectura", "indice_pos_local", "prioridad_pos", "excluido_pos", "motivo_exclusion_pos",
]


COLUMNAS_PAISES = [
    "codigo", "pais", "tipo", "region", "poblacion_millones",
    "poblacion_historica_acumulada", "idh", "pib_per_capita_usd", "pib_per_capita_ppa_usd",
    "alfabetizacion_adultos", "usuarios_internet", "emigrantes_pct", "libertad_fh", "democracia_eiu",
    "corrupcion_cpi", "indice_genealogia", "indice_operabilidad", "comentarios",
]


COLUMNAS_POS = ["codigo", "idioma_principal", "indice_lectura", "indice_pos", "indice_pos_local",
                "comentarios_pos"]


COLUMNAS_NIVELES = ["lengua", "codigos", "palabras_anotadas", "treebanks_ud", "paginas_web_pct", "nivel"]


TIPOS = {"estado", "territorio", "entidad disputada"}


NUMERICAS_PAISES = ["poblacion_millones", "poblacion_historica_acumulada", "idh",
                    "pib_per_capita_usd", "pib_per_capita_ppa_usd", "alfabetizacion_adultos",
                    "usuarios_internet", "emigrantes_pct", "democracia_eiu", "corrupcion_cpi"]


ESCALA = {"1", "2", "3", "4", "5"}  # los valores de los índices IG, IO, IL, IP e IP local


LIBERTADES = {"", "libre", "parcial", "no libre"}


RANGOS = {"idh": (0, 1), "alfabetizacion_adultos": (0, 100), "usuarios_internet": (0, 100),
          "emigrantes_pct": (0, 100), "democracia_eiu": (0, 100), "corrupcion_cpi": (0, 100)}


ESCALAS_PAISES = ["indice_genealogia", "indice_operabilidad"]


ESCALAS_POS = ["indice_lectura", "indice_pos", "indice_pos_local"]


UMBRAL_GENEALOGIA = 1  # IO <= 1: inviable para operar


UMBRAL_POS = 1  # IP local <= 1: la lengua local no tiene recursos; excluye solo si además IO <= 1


# Nivel de una lengua según sus palabras anotadas (Universal Dependencies + MasakhaPOS):
# (mínimo de palabras, nivel). Sin ninguna, nivel 1.
UMBRALES_NIVEL = [(500_000, 5), (100_000, 4), (10_000, 3), (1, 2)]


# Alfabetización de adultos (%) -> IL máximo: (mínimo, tope). Por debajo de 50, IL 1. Sin dato, sin tope.
TOPES_IL = [(97, 5), (90, 4), (75, 3), (50, 2)]


def nivel_por_palabras(palabras):
    for minimo, nivel in UMBRALES_NIVEL:
        if palabras >= minimo:
            return nivel
    return 1


def tope_il(alfabetizacion):
    for minimo, tope in TOPES_IL:
        if alfabetizacion >= minimo:
            return tope
    return 1


def prefijo_ip(lenguas, niveles):
    """«IP por <lengua> (mejor recurso listado).» si la mejor lengua supera a la local; si no, ""."""
    mejor = max(lenguas, key=lambda l: niveles[l])  # max devuelve la primera con el nivel más alto
    return f"IP por {mejor} (mejor recurso listado)." if niveles[mejor] > niveles[lenguas[0]] else ""


def leer(ruta, columnas):
    encabezado, filas = leer_csv(ruta)
    if encabezado != columnas:
        sys.exit(f"Encabezado inesperado en {ruta.name}: {encabezado}")
    return list(enumerate(filas, start=2))


def anios_tipicos():
    """columna -> año más frecuente en datos_detalle.csv: el que vale para casi todos los países.

    Los encabezados lo usan en vez de repetir los años de preparar_datos.py.
    """
    por_columna = {}
    for f in filas_csv(DETALLE):
        por_columna.setdefault(f["columna"], Counter())[f["anio"]] += 1
    return {columna: int(cuenta.most_common(1)[0][0]) for columna, cuenta in por_columna.items()}


def errores_de(nombre, linea, fila, escalas, numericas):
    if None in fila or any(v is None for v in fila.values()):
        return [f"{nombre} línea {linea}: número de columnas distinto del encabezado"]
    errs = []
    if len(fila["codigo"]) != 2:
        errs.append("codigo debe tener 2 letras (ISO 3166-1 alfa-2)")
    for campo in escalas:
        if fila[campo] not in ESCALA:
            errs.append(f"{campo} debe ser un entero de 1 a 5, es '{fila[campo]}'")
    for campo in numericas:
        if fila[campo]:
            try:
                valor = float(fila[campo])
            except ValueError:
                errs.append(f"{campo} no es numérico: '{fila[campo]}'")
                continue
            if not math.isfinite(valor):
                errs.append(f"{campo} no es un número finito: '{fila[campo]}'")
            elif valor < 0:
                errs.append(f"{campo} no puede ser negativo: '{fila[campo]}'")
    return [f"{nombre} línea {linea} ({fila['codigo']}): {e}" for e in errs]


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
