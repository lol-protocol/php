"""La vista HTML."""
from .apoyo import *  # noqa: F401,F403


class VistaTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.errores, cls.datos = validacion.validar()
        cls.html = vista_html.vista(cls.datos)

    def test_vista_html_esta_al_dia(self):
        self.assertEqual((comun.RAIZ / "vista.html").read_text(encoding="utf-8"), self.html)

    def test_no_quedan_marcas_sin_rellenar(self):
        for marca in ("/*MODULO*/", "/*TABLAS*/", "/*IDIOMAS*/"):
            self.assertNotIn(marca, self.html)

    def test_incrusta_los_modulos_js_tal_cual_y_en_su_orden(self):
        orden = json.loads((vista_html.MODULOS_JS / "modulos.json").read_text(encoding="utf-8"))
        rutas = [vista_html.MODULOS_JS / f"{nombre}.js" for nombre in orden] + [vista_html.MODULO_JS]
        puestos = [self.html.index(ruta.read_text(encoding="utf-8").rstrip("\n")) for ruta in rutas]
        self.assertEqual(puestos, sorted(puestos))
        self.assertEqual(len(orden), len(list(vista_html.MODULOS_JS.glob("*.js"))) - 1)  # todos menos registro.js

    def test_los_datos_incrustados_son_los_de_los_csv(self):
        tablas = vista_html.tablas_para_la_vista(self.datos)
        self.assertEqual(len(tablas["esperanza_vida"]["filas"]), len(self.datos["esperanza_vida"]))
        self.assertEqual(len(tablas["epidemias"]["filas"]), len(self.datos["epidemias"]))
        self.assertEqual(tablas["epidemias"]["columnas"], validacion_base.COLUMNAS["epidemias"])
        for fila in tablas["esperanza_vida"]["filas"]:
            self.assertEqual(len(fila), len(tablas["esperanza_vida"]["columnas"]))

    def test_las_causas_delicadas_de_la_vista_son_causas_que_existen(self):
        import re as _re
        bloque = _re.search(r"DELICADAS = \{([^}]*)\}", self.html).group(1)
        ids = set(_re.findall(r"(\w+): 1", bloque))
        self.assertEqual(ids, set(comun.CAUSAS_DELICADAS))
        self.assertLessEqual(ids, {c["id"] for c in self.datos["causas_modernas"]})
        self.assertIn('id="rev-delicadas"', self.html)

    def test_las_paginas_por_idioma_ponen_las_causas_delicadas_en_un_desplegable(self):
        for codigo in comun.IDIOMAS:
            pagina = paginas_md.pagina_idioma(codigo, self.datos)
            delicadas = [f for f in self.datos["causas_historicas"] if f["idioma"] == codigo and f["causa_id"] in comun.CAUSAS_DELICADAS]
            if not delicadas:
                self.assertNotIn("<details>", pagina, codigo)
                continue
            antes, _, despues = pagina.partition("<details>")
            self.assertIn("</details>", despues, codigo)
            for f in delicadas:
                self.assertNotIn(f"| {f['termino']} |", antes, (codigo, f["termino"]))
                self.assertIn(f"| {f['termino']} |", despues, (codigo, f["termino"]))
            self.assertIn(f"{len(delicadas)} términos de causas delicadas", despues, codigo)
        # La causa delicada sale solo en el desplegable: la tabla de arriba no la nombra.
        self.assertNotIn("Suicidio", paginas_md.pagina_idioma("spa", self.datos).partition("<details>")[0])

    def test_cie10_compacto(self):
        self.assertEqual(textos.cie10_compacto(["A15", "A16", "A17", "A18", "A19"]), "A15–A19")
        self.assertEqual(textos.cie10_compacto(["A50", "A51", "A52"]), "A50, A51, A52")  # 3 seguidos: no se acorta
        self.assertEqual(textos.cie10_compacto(["I50", "R60"]), "I50, R60")
        self.assertEqual(textos.cie10_compacto(["W74", "T75.1"]), "W74, T75.1")
        self.assertEqual(textos.cie10_compacto(["I60", "I61", "I62", "I63", "I64", "K00.7"]), "I60–I64, K00.7")
        self.assertEqual(textos.cie10_compacto([]), "")

    def test_los_cie10_de_sifilis_y_suicidio_estan_completos(self):
        cie = {c["id"]: c["cie10"].split(";") for c in self.datos["causas_modernas"]}
        self.assertEqual(cie["sifilis"], ["A50", "A51", "A52", "A53"])
        self.assertEqual(cie["suicidio"], [f"X{n}" for n in range(60, 85)])

    def test_un_cierre_de_script_en_los_datos_no_rompe_la_pagina(self):
        datos = {**self.datos, "causas_historicas": self.datos["causas_historicas"] + [
            {"termino": "</script><b>", "idioma": "spa", "causa_id": "vejez", "confianza": "alta", "desde": "",
             "hasta": "", "nota": "", "estado": "borrador", "fuente": ""}]}
        html = vista_html.vista(datos)
        self.assertEqual(html.lower().count("</script>"), 2)  # solo los dos de la plantilla

    def test_la_vista_lleva_el_modulo_y_las_secciones_incrustados(self):
        self.assertEqual(self.html.count("function iniciarVista("), 1)   # js/vista.js
        orden = json.loads((vista_html.SECCIONES_JS / "modulos.json").read_text(encoding="utf-8"))
        rutas = [vista_html.SECCIONES_JS / f"{nombre}.js" for nombre in orden] + [vista_html.VISTA_JS]
        puestos = [self.html.index(ruta.read_text(encoding="utf-8").rstrip("\n")) for ruta in rutas]
        self.assertEqual(puestos, sorted(puestos))                       # js/vista/*.js, en su orden, y luego js/vista.js
        self.assertEqual(len(orden), len(list(vista_html.SECCIONES_JS.glob("*.js"))))
        self.assertEqual(self.html.count("Mortalidad = "), 1)            # js/mortalidad.js
        for marca in ("/*MODULO*/", "/*VISTA*/", "/*TABLAS*/", "/*IDIOMAS*/"):
            self.assertNotIn(marca, self.html, marca)

    def test_la_vista_no_carga_nada_de_afuera(self):
        for prohibido in ("http://", "https://", "src=\"", "<link", "@import"):
            self.assertNotIn(prohibido, self.html.replace("http://www.w3.org/2000/svg", ""), prohibido)
