"""Los CSV reales pasan los validadores, y los alias con el mismo significado."""
from .apoyo import *  # noqa: F401,F403


def setUpModule():
    preparar()


class DatosReales(unittest.TestCase):
    """Sin romper nada, los validadores no dan errores: es lo que hace significativas las pruebas siguientes."""

    def test_los_csv_reales_pasan_todos_los_validadores(self):
        errores, usadas = [], set()
        gt.validar_anotada(real("anotada"), errores)
        gt.validar_completa(real("completa"), errores)
        gt.validar_significados(real("significados"), real("anotada"), errores)
        gt.validar_lexico(real("lexico"), real("anotada"), real("completa"), errores)
        ids = gt.validar_referencias(real("referencias"), errores)
        gt.validar_evidencia(real("evidencia"), real("anotada"), ids, errores, usadas)
        gt.validar_culturales(real("culturales"), real("anotada"), ids, errores, usadas)
        categorias.validar(real("categorias"), real("anotada"), real("lexico"), [c for c, _ in gt.IDIOMAS], gt.CONCEPTOS, errores)
        revision.validar(real("revisiones"), [c for c, _ in gt.IDIOMAS], errores)
        self.assertEqual(errores, [])
        self.assertEqual(usadas, ids, "ninguna referencia sin usar")

    def test_tamanos_esperados(self):
        self.assertEqual(len(REAL["anotada"]), 148)
        self.assertEqual(len(gt.IDIOMAS), 30)
        self.assertEqual(len(REAL["significados"]), 148 * 29)
        self.assertEqual(len(REAL["evidencia"]), 148)

    def test_los_ambitos_usan_idiomas_conocidos(self):
        codigos = {c for c, _ in gt.IDIOMAS}
        for ambito, (etiqueta, idiomas) in gt.AMBITOS.items():
            self.assertTrue(etiqueta.strip(), ambito)
            self.assertTrue(idiomas and set(idiomas) <= codigos, ambito)


class AliasConElMismoSignificado(PruebaConErrores):
    def validar(self, anotada=None, traducidos=None):
        errores = []
        gt.validar_alias(anotada or real("anotada"), traducidos or real("significados"), errores)
        return errores

    def test_los_datos_reales_no_tienen_alias_con_significados_distintos(self):
        self.assertEqual(self.validar(), [])

    def test_aqua_y_cyan_en_espanol(self):
        for campo in ("significado_psicologico", "significado_mistico"):
            anotada = real("anotada")
            anotada[primera(anotada, nombre_ingles="aqua")][campo] += " distinto"
            self.assertSoloError(self.validar(anotada=anotada), "aqua y cyan tienen el mismo hex y deben tener los mismos significados en español")

    def test_fuchsia_y_magenta_en_otro_idioma(self):
        traducidos = real("significados")
        traducidos[primera(traducidos, idioma="ja", nombre_ingles="fuchsia")]["significado_mistico"] += "。"
        self.assertSoloError(self.validar(traducidos=traducidos), "fuchsia y magenta tienen el mismo hex y deben tener los mismos significados; difieren en ja")

    def test_gray_y_grey_tambien(self):
        traducidos = real("significados")
        for idioma in ("fr", "de"):
            traducidos[primera(traducidos, idioma=idioma, nombre_ingles="grey")]["significado_psicologico"] += "."
        self.assertSoloError(self.validar(traducidos=traducidos), "gray y grey tienen el mismo hex y deben tener los mismos significados; difieren en de, fr")

    def test_dos_colores_con_distinto_hex_pueden_decir_cosas_distintas(self):
        anotada = real("anotada")
        anotada[primera(anotada, nombre_ingles="red")]["significado_mistico"] += " distinto"
        self.assertEqual(self.validar(anotada=anotada), [])
