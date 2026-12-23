"""La versión mínima de Python que pide la sintaxis de un archivo, y la que se prueba en CI."""
import ast

VERSION_PROBADA = "3.13"  # la de .github/workflows/marcalibros-b.yml


def minima_python(texto):
    """Mira la sintaxis: match → 3.10, except* → 3.11, `type X = …` y genéricos de PEP 695 → 3.12; si no, 3.8."""
    minima = (3, 8)
    for n in ast.walk(ast.parse(texto)):
        if isinstance(n, ast.Match):
            minima = max(minima, (3, 10))
        elif isinstance(n, ast.TryStar):
            minima = max(minima, (3, 11))
        elif isinstance(n, ast.TypeAlias) or getattr(n, "type_params", None):
            minima = max(minima, (3, 12))
    return "{}.{}".format(*minima)
