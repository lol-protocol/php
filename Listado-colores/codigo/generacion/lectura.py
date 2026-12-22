"""Lee los diez CSV de datos juntos: si varios están mal, los cuenta todos de una vez."""
import csv
import sys
import categorias
import revision
from constantes import (COLUMNAS_ANOTADA, COLUMNAS_COLISIONES, COLUMNAS_COMPLETA, COLUMNAS_CULTURALES, COLUMNAS_EVIDENCIA,
                        COLUMNAS_FUENTE_COMPLETA, COLUMNAS_LEXICO, COLUMNAS_REFERENCIAS, COLUMNAS_SIGNIFICADOS)
from lectura_csv import filas_de, leer


def leer_completa(ruta):
    """Lee nombres-completos.csv con la cabecera completa o solo con las tres columnas de la fuente."""
    with ruta.open(encoding="utf-8", newline="") as f:
        lector = csv.DictReader(f)
        if lector.fieldnames not in (COLUMNAS_FUENTE_COMPLETA, COLUMNAS_COMPLETA):
            sys.exit(f"{ruta.name}: cabecera inesperada {lector.fieldnames}")
        return [{c: fila[c] for c in COLUMNAS_FUENTE_COMPLETA} for fila in filas_de(lector, ruta)]


def leer_todos(rutas):
    """Lee los diez CSV de `rutas` (el diccionario de generar-tabla.py). Si varios fallan (cabecera inesperada, fila con
    campos de más o de menos), los cuenta todos en un solo mensaje."""
    pedidos = (("anotada", "ANOTADA", COLUMNAS_ANOTADA), ("traducidos", "SIGNIFICADOS", COLUMNAS_SIGNIFICADOS),
               ("lexico", "LEXICO", COLUMNAS_LEXICO), ("referencias", "REFERENCIAS", COLUMNAS_REFERENCIAS),
               ("evidencia", "EVIDENCIA", COLUMNAS_EVIDENCIA), ("culturales", "CULTURALES", COLUMNAS_CULTURALES),
               ("gramaticales", "CATEGORIAS", categorias.COLUMNAS), ("revisiones", "REVISIONES", revision.COLUMNAS),
               ("colisiones_revisadas", "COLISIONES_REVISADAS", COLUMNAS_COLISIONES))
    fallos, leidos = [], {}
    lecturas = [(nombre, leer, (rutas[ruta], columnas)) for nombre, ruta, columnas in pedidos]
    lecturas.insert(1, ("completa", leer_completa, (rutas["COMPLETA"],)))  # el orden en que se informan los fallos
    for nombre, lector, argumentos in lecturas:
        try:
            leidos[nombre] = lector(*argumentos)
        except SystemExit as salida:
            fallos.append(str(salida.code))
    if fallos:
        sys.exit("No se pudieron leer los CSV:\n  " + "\n  ".join(fallos))
    return leidos
