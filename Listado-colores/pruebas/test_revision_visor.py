"""El visor de revisiones: sus datos y que sea un HTML sin nada externo."""
from .apoyo import *  # noqa: F401,F403


def setUpModule():
    preparar()


class RevisionVisor(PruebaConErrores):
    def test_datos_del_visor(self):
        datos = datos_reales()
        v = revision.datos_visor(datos)
        self.assertEqual(v["huellas"]["es"]["nombres"]["aliceblue"], huellas_reales()[("es", "nombres")]["aliceblue"])
        self.assertNotIn("categorias", v["huellas"]["fr"], "fr no tiene categorías que revisar")
        self.assertEqual(v["idiomas"], [list(par) for par in gt.IDIOMAS])
        self.assertEqual(v["alcances"], list(revision.ALCANCES))
        self.assertEqual(v["veredictos"], list(revision.VEREDICTOS))
        self.assertEqual(list(v["colores"]), [f["nombre_ingles"] for f in REAL["anotada"]])
        alice = v["colores"]["aliceblue"]
        self.assertEqual((alice["hex"], alice["nombres"]["en"], alice["nombres"]["es"]), ("#F0F8FF", "alice blue", "azul alicia"))
        self.assertEqual(list(alice["nombres"]), [c for c, _ in gt.IDIOMAS])
        self.assertEqual(list(alice["significados"]), [c for c, _ in gt.IDIOMAS])
        original = next(f for f in REAL["anotada"] if f["nombre_ingles"] == "aliceblue")
        self.assertEqual(alice["significados"]["es"], [original["significado_psicologico"], original["significado_mistico"]])
        japones = next(f for f in REAL["significados"] if f["idioma"] == "ja" and f["nombre_ingles"] == "aliceblue")
        self.assertEqual(alice["significados"]["ja"], [japones["significado_psicologico"], japones["significado_mistico"]])
        self.assertEqual(v["lexico"]["es"]["white"]["formas"][0], ["blanco", "lema", ""])
        self.assertEqual(v["lexico"]["es"]["white"]["hex"], "#FFFFFF")
        self.assertEqual(v["categorias"]["en"]["lilac"][0][:2], ["lilac", "ADJ"])
        self.assertNotIn("fr", v["categorias"])

    def test_el_visor_lleva_los_datos_y_nada_externo(self):
        html = visor_real()
        plantilla = (AQUI / "plantillas" / "visor-plantilla.html").read_text(encoding="utf-8")
        self.assertIn(revision.MARCA_DATOS, plantilla)
        self.assertNotIn(revision.MARCA_DATOS, html)
        self.assertEqual(html.count("<script>"), 1)
        self.assertNotRegex(html, r"(?i)(src|href)\s*=\s*[\"']?(https?:)?//", "sin recursos externos")
        self.assertNotRegex(html, r"(?i)@import|url\(\s*[\"']?https?:", "sin estilos externos")
        trozo = html.split("const D = ", 1)[1].split(";\n  const COLUMNAS", 1)[0]
        datos = json.loads(trozo.replace("<\\/", "</"))
        self.assertEqual(sorted(datos), ["alcances", "categorias", "colores", "huellas", "idiomas", "lexico", "veredictos"])
        self.assertEqual(len(datos["colores"]), 148)
        self.assertEqual(datos["colores"]["aliceblue"]["nombres"]["en"], "alice blue")

    def test_los_datos_no_pueden_cerrar_el_script(self):
        plantilla = "<script>const D = /*DATOS*/null;</script>"
        datos = {"idiomas": [("en", "Inglés")], "anotada": [], "lexico": [], "categorias": [], "significados": {}, "hex_concepto": {}}
        html = revision.visor_html(dict(datos, idiomas=[("en", "</script><b>")]), plantilla)
        self.assertEqual(html.count("</script>"), 1, "el único cierre es el de la plantilla")
        self.assertIn("<\\/script>", html)

    def test_la_plantilla_debe_tener_la_marca_una_vez(self):
        datos = {"idiomas": [], "anotada": [], "lexico": [], "categorias": [], "significados": {}, "hex_concepto": {}}
        for plantilla in ("<script></script>", f"{revision.MARCA_DATOS} {revision.MARCA_DATOS}"):
            with self.assertRaises(ValueError):
                revision.visor_html(datos, plantilla)

    @unittest.skipUnless(shutil.which("node"), "node no está instalado")
    def test_el_script_del_visor_es_javascript_valido(self):
        html = visor_real()
        guion = html.split("<script>", 1)[1].split("</script>", 1)[0]
        with tempfile.TemporaryDirectory() as t:
            ruta = Path(t) / "visor.js"
            ruta.write_text(guion, encoding="utf-8")
            resultado = subprocess.run(["node", "--check", str(ruta)], capture_output=True, text=True)
        self.assertEqual((resultado.returncode, resultado.stderr), (0, ""))
