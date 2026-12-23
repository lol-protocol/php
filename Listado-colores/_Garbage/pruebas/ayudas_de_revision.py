"""Lo que las pruebas de la revisión tenían en bases.py, casos.py y test_cobertura_celdas.py."""
from pruebas.apoyo import *  # noqa: F401,F403
import revision  # noqa: E402

FILA_REVISADA = {"idioma": "es", "alcance": "nombres", "elemento": "aliceblue", "veredicto": "correcto",
                 "revisor": "Ana", "fecha": "2026-10-23", "nota": ""}



class PruebaDeRevision(PruebaConErrores):
    def validar(self, filas, **cambios):
        errores = []
        revision.validar(filas, [c for c, _ in gt.IDIOMAS], errores)
        return errores

    def fila(self, **campos):
        fila = {**FILA_REVISADA, **campos}
        fila.setdefault("huella", huellas_reales().get((fila["idioma"], fila["alcance"]), {}).get(fila["elemento"], "0123abcd"))
        return fila


def universo_revisable(**cambios):
    """Lo que se puede revisar según los CSV reales (o con alguno cambiado)."""
    datos = {"idiomas": gt.IDIOMAS, "anotada": real("anotada"), "lexico": real("lexico"), "categorias": real("categorias")}
    return revision.universo({**datos, **cambios})


def visor_real():
    """El HTML del visor con los datos reales: ya no se guarda en el repositorio, se construye con --visor."""
    if "visor" not in REAL:
        REAL["visor"] = revision.visor_html(datos_reales(), (AQUI / "plantillas" / "visor-plantilla.html").read_text(encoding="utf-8"))
    return REAL["visor"]


def huellas_reales():
    if "huellas" not in REAL:
        REAL["huellas"] = revision.huellas(datos_reales())
    return REAL["huellas"]


class CeldaDeLaRevision(unittest.TestCase):
    def test_la_barra_vertical_es_valida(self):
        errores = []
        revision.validar([{"idioma": "es", "alcance": "nombres", "elemento": "red", "veredicto": "correcto", "revisor": "A|na",
                           "fecha": "2026-10-23", "huella": "0123abcd", "nota": "ok | si"}], ["es"], errores)
        self.assertEqual(errores, [], "la barra vertical es válida en el revisor y en la nota")
