"""Un nombre con guion bajo es privado de su archivo: si otro módulo lo importa, tiene que llamarse sin él."""
import ast

from nucleo.rutas import RAIZ

CARPETAS = ("generator", "tests")


def _propios():
    """Los nombres de módulo y paquete del proyecto (para no confundirlos con la biblioteca estándar)."""
    nombres = set()
    for carpeta in (RAIZ / "generator", RAIZ / "generator" / "bin", RAIZ / "tests" / "apoyo"):
        nombres |= {p.stem for p in carpeta.glob("*.py")} | {p.name for p in carpeta.iterdir() if (p / "__init__.py").is_file()}
    return nombres


def _importados_con_guion_bajo():
    propios = _propios()
    for carpeta in CARPETAS:
        for archivo in sorted((RAIZ / carpeta).rglob("*.py")):
            for nodo in ast.walk(ast.parse(archivo.read_text(encoding="utf-8"))):
                if not isinstance(nodo, ast.ImportFrom) or not (nodo.level or (nodo.module or "").split(".")[0] in propios):
                    continue
                for alias in nodo.names:
                    if alias.name.startswith("_") and not alias.name.startswith("__"):
                        yield f"{archivo.relative_to(RAIZ)}:{nodo.lineno}: {nodo.module or '.'} importa {alias.name}"


def test_ningun_modulo_importa_nombres_con_guion_bajo_de_otro():
    assert list(_importados_con_guion_bajo()) == []
