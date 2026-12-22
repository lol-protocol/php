"""Ayudantes para escribir el Markdown que genera generar_tabla.py: documento, cabecera, tablas y números."""
from comun import ENCABEZADO_GENERADO


def documento(lineas):
    """Las líneas unidas en un texto que termina en un solo salto de línea."""
    return "\n".join(lineas) + "\n"


def cabecera(titulo):
    """El título, la marca de «generado» y una línea en blanco, como abre toda página generada."""
    return [f"# {titulo}", "", ENCABEZADO_GENERADO, ""]


def tabla(columnas, filas):
    """Las líneas de una tabla Markdown: encabezado, separador y una línea por fila (cada fila, una lista de celdas)."""
    return [f"| {' | '.join(columnas)} |", "|" + "---|" * len(columnas),
            *(f"| {' | '.join(str(c) for c in fila)} |" for fila in filas)]


def con_espacios(n):
    """El entero con un espacio como separador de miles: 1 234 567."""
    return f"{int(n):,}".replace(",", " ")
