"""La celda Markdown: escapes y que los validadores e informes usen la misma función."""
from .apoyo import *  # noqa: F401,F403


def setUpModule():
    preparar()


class CeldaMarkdown(unittest.TestCase):
    def test_escapa_la_barra_y_los_saltos_de_linea(self):
        import md  # noqa: PLC0415
        self.assertEqual(md.celda("a|b\nc"), "a&#124;b c")
        self.assertEqual(md.celda(5), "5")

    def test_texto_valido(self):
        import md  # noqa: PLC0415
        for valor, kwargs, esperado in (
                ("hola", {}, True), ("", {}, False), ("   ", {}, False), ("a|b", {}, False), ("a\nb", {}, False),
                (" hola", {}, True), (" hola", {"sin_espacios_sobrantes": True}, False), ("hola ", {"sin_espacios_sobrantes": True}, False),
                ("a|b", {"prohibidos": "\n"}, True), ("a\nb", {"prohibidos": "\n"}, False), ('di "x"', {"prohibidos": '|\n"'}, False),
                ('di "x"', {}, True)):
            self.assertEqual(md.texto_valido(valor, **kwargs), esperado, (valor, kwargs))

    def test_los_validadores_siguen_dando_los_mismos_avisos(self):
        # Antes de usar md.texto_valido cada uno tenía su condición; los casos límite no cambian.
        errores = []
        filas = real("lexico")
        filas[0]["forma"] = " blanco"
        gt.validar_lexico(filas, real("anotada"), REAL["completa"], errores)
        self.assertTrue(any("forma vacía, con espacios sobrantes" in e for e in errores))
        errores = []
        revision.validar([{"idioma": "es", "alcance": "nombres", "elemento": "red", "veredicto": "correcto", "revisor": "A|na",
                           "fecha": "2026-10-23", "huella": "0123abcd", "nota": "ok | si"}], ["es"], errores)
        self.assertEqual(errores, [], "la barra vertical es válida en el revisor y en la nota")

    def test_orden_idiomas_acepta_codigos_y_pares(self):
        import md  # noqa: PLC0415
        self.assertEqual(md.orden_idiomas(["es", "en"]), {"es": 0, "en": 1})
        self.assertEqual(md.orden_idiomas([("es", "Español"), ("en", "Inglés")]), {"es": 0, "en": 1})
        self.assertEqual(md.orden_idiomas(gt.IDIOMAS), {c: n for n, (c, _) in enumerate(gt.IDIOMAS)})
        self.assertEqual(md.orden_idiomas([]), {})

    def test_los_cuatro_informes_usan_la_misma_funcion(self):
        import md  # noqa: PLC0415
        import sys  # noqa: PLC0415
        for base in (ambiguedad, auditoria, categorias, revision):
            # Un informe puede estar repartido en varios módulos (revision.py, revision_informe.py…): se revisan todos.
            partes = [m for n, m in sys.modules.items() if n == base.__name__ or n.startswith(base.__name__ + "_")]
            con_celda = [m for m in partes if hasattr(m, "celda")]
            self.assertTrue(con_celda, f"{base.__name__}: ninguna de sus partes usa celda()")
            for modulo in partes:
                if hasattr(modulo, "celda"):
                    self.assertIs(modulo.celda, md.celda, modulo.__name__)
                self.assertFalse(hasattr(modulo, "_celda"), f"{modulo.__name__} conserva su copia")
