"""vista_html falla en voz alta si la plantilla o el JS no se pueden incrustar."""
from .apoyo import *  # noqa: F401,F403


class VistaErroresTest(unittest.TestCase):
    def test_un_js_que_cierra_el_script_es_un_error(self):
        with tempfile.TemporaryDirectory() as tmp:
            ruta = Path(tmp) / "malo.js"
            ruta.write_text("var x = '</SCRIPT>';\n", encoding="utf-8")
            with self.assertRaises(SystemExit) as error:
                vista_html._js_para_incrustar(ruta)
        self.assertIn("malo.js no puede contener «</script»", str(error.exception))

    def test_un_js_normal_se_devuelve_sin_el_salto_final(self):
        with tempfile.TemporaryDirectory() as tmp:
            ruta = Path(tmp) / "bueno.js"
            ruta.write_text("var x = 1;\n\n", encoding="utf-8")
            self.assertEqual(vista_html._js_para_incrustar(ruta), "var x = 1;")

    def test_una_plantilla_sin_una_marca_es_un_error(self):
        with tempfile.TemporaryDirectory() as tmp:
            plantilla = Path(tmp) / "plantilla.html"
            plantilla.write_text("/*MODULO*/ /*VISTA*/ /*TABLAS*/", encoding="utf-8")   # falta /*IDIOMAS*/
            with mock.patch.object(vista_html, "VISTA_PLANTILLA", plantilla):
                with self.assertRaises(SystemExit) as error:
                    vista_html.vista(validacion.validar()[1])
        self.assertIn("exactamente una marca /*IDIOMAS*/", str(error.exception))
