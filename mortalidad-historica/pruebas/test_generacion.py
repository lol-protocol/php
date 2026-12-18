"""La generación de archivos: tablas, huellas, fuentes fijadas y la vista HTML."""
from .apoyo import *  # noqa: F401,F403


class GeneracionTest(unittest.TestCase):
    """Sobre los datos reales del repositorio."""

    @classmethod
    def setUpClass(cls):
        cls.errores, cls.datos = validacion.validar()

    def test_datos_reales_validos(self):
        self.assertEqual(self.errores, [])

    def test_salida_al_dia(self):
        for ruta, contenido in g.salida_esperada(self.datos).items():
            self.assertTrue(ruta.exists(), ruta)
            self.assertEqual(ruta.read_text(encoding="utf-8"), contenido, f"{ruta.name} no está al día")

    def test_hay_una_pagina_por_idioma_y_son_veinte(self):
        self.assertEqual(len(comun.IDIOMAS), 20)
        for codigo in comun.IDIOMAS:
            self.assertEqual(len(codigo), 3, codigo)
            self.assertTrue((comun.POR_IDIOMA / f"{codigo}.md").exists(), codigo)

    def test_arabe_y_hebreo_van_de_derecha_a_izquierda(self):
        for codigo in ("ara", "heb"):
            self.assertIn('<div dir="rtl">', paginas_md.pagina_idioma(codigo, self.datos))
        self.assertNotIn("dir=", paginas_md.pagina_idioma("spa", self.datos))

    def test_todo_idioma_tiene_terminos(self):
        # No es una regla del validador (un idioma puede quedar vacío un tiempo), pero hoy se cumple y
        # el «Resumen» del README lo dice: si deja de cumplirse, que sea a propósito.
        self.assertEqual({f["idioma"] for f in self.datos["causas_historicas"]}, set(comun.IDIOMAS))

    def test_ningun_dato_se_da_por_verificado_sin_fuente(self):
        for tabla in ("causas_historicas", "epidemias", "hereditarias", "hitos_registro"):
            for f in self.datos[tabla]:
                if f["estado"] == "verificado":
                    self.assertTrue(f["fuente"], (tabla, f))

    def test_las_hereditarias_son_de_poblacion_no_de_personas(self):
        # Ninguna columna habla de una persona, y toda fila dice dónde es mayor la frecuencia.
        self.assertEqual(validacion_base.COLUMNAS["hereditarias"], [
            "id", "nombre_spa", "nombre_eng", "herencia", "omim", "mondo", "frecuencia_mayor_en", "inicio_tipico",
            "nota", "estado", "fuente"])
        self.assertTrue(all(f["frecuencia_mayor_en"] for f in self.datos["hereditarias"]))


class HuellaTest(unittest.TestCase):
    def test_valor_conocido(self):
        # FNV-1a de 32 bits de «|||»; el port a JS (js/mortalidad.test.js) da lo mismo con su propia implementación.
        self.assertEqual(textos.huella("", "", "", ""), "13fe3a3b")
        self.assertEqual(len(textos.huella("tisis", "spa", "tuberculosis", "alta")), 8)

    def test_cambia_con_cualquiera_de_los_cuatro_datos(self):
        base = textos.huella("tisis", "spa", "tuberculosis", "alta")
        for otra in (("Tisis", "spa", "tuberculosis", "alta"), ("tisis", "por", "tuberculosis", "alta"),
                     ("tisis", "spa", "viruela", "alta"), ("tisis", "spa", "tuberculosis", "media")):
            self.assertNotEqual(textos.huella(*otra), base)

    def test_las_revisiones_reales_son_validas_y_estan_al_dia_con_el_glosario(self):
        errores, datos = validacion.validar()
        self.assertEqual(errores, [])
        contadores, abiertas, caducadas, desacuerdos, huerfanas = revisiones_md.estado_de_revision(datos)
        self.assertEqual((caducadas, huerfanas), ([], []))   # nadie debe dejar revisiones que ya no corresponden


class FuentesTest(unittest.TestCase):
    def test_el_manifiesto_cubre_todas_las_fuentes(self):
        self.assertEqual(set(descargar_fuentes.leer_manifiesto()), set(descargar_fuentes.FUENTES))
        for huella in descargar_fuentes.leer_manifiesto().values():
            self.assertRegex(huella, r"^[0-9a-f]{64}$")

    def test_las_url_estan_fijadas_a_un_commit(self):
        for url in descargar_fuentes.FUENTES.values():
            self.assertRegex(url, r"/[0-9a-f]{40}/", url)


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

    def test_incrusta_el_modulo_js_tal_cual(self):
        self.assertIn((comun.RAIZ / "js" / "mortalidad.js").read_text(encoding="utf-8").rstrip("\n"), self.html)

    def test_los_datos_incrustados_son_los_de_los_csv(self):
        tablas = vista_html.tablas_para_la_vista(self.datos)
        self.assertEqual(len(tablas["esperanza_vida"]["filas"]), len(self.datos["esperanza_vida"]))
        self.assertEqual(len(tablas["epidemias"]["filas"]), len(self.datos["epidemias"]))
        self.assertEqual(tablas["epidemias"]["columnas"], validacion_base.COLUMNAS["epidemias"])
        for fila in tablas["esperanza_vida"]["filas"]:
            self.assertEqual(len(fila), len(tablas["esperanza_vida"]["columnas"]))

    def test_las_causas_delicadas_de_la_vista_son_causas_que_existen(self):
        import re as _re
        bloque = _re.search(r"var DELICADAS = \{([^}]*)\}", self.html).group(1)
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
        self.assertEqual(self.html.count("Mortalidad = "), 1)            # js/mortalidad.js
        for marca in ("/*MODULO*/", "/*VISTA*/", "/*TABLAS*/", "/*IDIOMAS*/"):
            self.assertNotIn(marca, self.html, marca)

    def test_la_vista_no_carga_nada_de_afuera(self):
        for prohibido in ("http://", "https://", "src=\"", "<link", "@import"):
            self.assertNotIn(prohibido, self.html.replace("http://www.w3.org/2000/svg", ""), prohibido)
