"""Lo que repiten varios módulos de pruebas de un mismo tema: las clases base por validador y los datos inventados."""
from .carga import *  # noqa: F401,F403
from .casos import *  # noqa: F401,F403

PURPURA, VIOLETA, LILA, VERDE, LIMA, GRIS = "#800080", "#EE82EE", "#CEA2FD", "#008000", "#00FF00", "#808080"
FILA_REVISADA = {"idioma": "es", "alcance": "nombres", "elemento": "aliceblue", "veredicto": "correcto",
                 "revisor": "Ana", "fecha": "2026-10-23", "nota": ""}


def fila_gazetteer(forma, idioma, concepto, color, tipo="lema", fuente="lexico"):
    return (forma, idioma, fuente, tipo, concepto, color, "", normalizacion.normalizar(forma, idioma))


def fila_completa(nombre, color="#000000", curada=""):
    return {"nombre_ingles": nombre, "hex": color, "curada": curada}


class PruebaDeCategorias(PruebaConErrores):
    def validar(self, filas):
        errores = []
        categorias.validar(filas, real("anotada"), real("lexico"), [c for c, _ in gt.IDIOMAS], gt.CONCEPTOS, errores)
        return errores


class PruebaDeLexico(PruebaConErrores):
    def validar(self, filas, completa=None):
        errores = []
        gt.validar_lexico(filas, real("anotada"), REAL["completa"] if completa is None else completa, errores)
        return errores


class PruebaDeRevision(PruebaConErrores):
    def validar(self, filas, **cambios):
        errores = []
        revision.validar(filas, [c for c, _ in gt.IDIOMAS], errores)
        return errores

    def fila(self, **campos):
        fila = {**FILA_REVISADA, **campos}
        fila.setdefault("huella", huellas_reales().get((fila["idioma"], fila["alcance"]), {}).get(fila["elemento"], "0123abcd"))
        return fila
