"""La calidad de un archivo: una regla automática de tres niveles, no una revisión de código."""

MAX_LOC = 100  # la regla de la carpeta: archivos de unas 30 a 100 líneas (CLAUDE.md)
NIVELES = (("🟢 alta", 0), ("🟡 media", 1), ("🔴 baja", 2))


def evaluar(es_python, loc, tiene_descripcion, tiene_comentarios, pendientes):
    """(nivel, nota). Sin problemas = alta, uno = media, dos o más = baja."""
    problemas = []
    if not tiene_descripcion:
        problemas.append("sin descripción en su cabecera")
    if es_python and loc > MAX_LOC:
        problemas.append(f"más de {MAX_LOC} líneas de código")
    if es_python and not tiene_comentarios:
        problemas.append("sin comentarios ni docstrings")
    if pendientes:
        problemas.append("tiene TODO/FIXME")
    nivel = NIVELES[min(len(problemas), 2)][0]
    return nivel, "; ".join(problemas) if problemas else "sin problemas según la regla"
