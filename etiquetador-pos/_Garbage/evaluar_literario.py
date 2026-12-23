"""Dos funciones de evaluar_literario.py."""
from etiquetador.markdown import porcentaje


def _tabla_por_fuente(resultado):
    """Las líneas de la tabla de palabras y aciertos de cada fuente (prueba y ajuste juntas).

    @deprecated desde el 23 dic 2026: nadie la llama; la reemplaza `tabla_fuentes` de `etiquetador/markdown.py`, que
    comparten los dos informes de evaluación. Se conserva como referencia.
    """
    lineas = ["| Fuente | Palabras | Correctas |", "|---|---|---|"]
    for fuente, (bien, total) in sorted(resultado["fuentes"].items()):
        lineas.append(f"| {fuente} | {total} | {porcentaje(bien, total):.1f} % |")
    return lineas


def _tabla_confusiones(resultado):
    """Las líneas de la tabla de las 8 confusiones más frecuentes de la parte de prueba.

    @deprecated desde el 23 dic 2026: nadie la llama; la reemplaza `tabla_confusiones` de `etiquetador/markdown.py`, que
    comparten los dos informes de evaluación. Se conserva como referencia.
    """
    lineas = ["| Debía ser | Salió | Veces |", "|---|---|---|"]
    for (verdad, salio), veces in sorted(resultado["confusiones"].items(), key=lambda x: (-x[1], x[0]))[:8]:
        lineas.append(f"| {verdad} | {salio} | {veces} |")
    return lineas
