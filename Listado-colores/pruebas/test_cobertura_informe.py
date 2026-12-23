"""cobertura.md: la lista de colisiones revisadas, los lemas compartidos y que el informe resuma lo que calculan las funciones."""
from .apoyo import *  # noqa: F401,F403


def setUpModule():
    preparar()


class CoberturaInforme(unittest.TestCase):
    def hex_concepto(self):
        return {c: gt.hex_de_concepto(c, REAL["anotada"], REAL["completa"]) for c in gt.CONCEPTOS}

    def test_una_colision_nueva_o_corregida_hace_fallar_la_lista_revisada(self):
        anotada = [{"nombre_ingles": n, "forma_natural_en": n, "nombre_es": "Azul", "hex": h} for n, h in (("a", "#000001"), ("b", "#000002"))]
        def errores(revisadas):
            salida = []
            gt.validar_colisiones(revisadas, anotada, salida, [("es", "Español")])
            return salida
        self.assertEqual(errores([{"idioma": "es", "nombre": "azul", "colores": "a|b"}]), [])
        self.assertIn("colisión nueva sin revisar", errores([])[0])
        self.assertIn("ya no existe", errores([{"idioma": "es", "nombre": "azul", "colores": "a|b"},
                                                {"idioma": "es", "nombre": "rojo", "colores": "c|d"}])[0])
        self.assertIn("repetidas", errores([{"idioma": "es", "nombre": "azul", "colores": "a|b"}] * 2)[0])

    def test_las_colisiones_reales_estan_todas_revisadas(self):
        errores = []
        gt.validar_colisiones(REAL["colisiones_revisadas"], REAL["anotada"], errores)
        self.assertEqual(errores, [])
        self.assertEqual(len(REAL["colisiones_revisadas"]), 29)

    def test_cada_colision_y_lema_compartido_de_cobertura_esta_en_la_lista_dentro_de_un_idioma_de_ambiguedad(self):
        # Los dos informes miran lo mismo desde dos sitios: que uno no liste algo que el otro no ve.
        datos = datos_reales()
        reales = ambiguedad.calcular(exportes.filas_gazetteer(datos), [c for c, _ in gt.IDIOMAS])
        dentro = {(e["idioma"], e["forma"].casefold()) for e in reales["dentro"]}
        for idioma, lista in cobertura.colisiones_nombres(gt.IDIOMAS, REAL["anotada"]).items():
            for nombre, _ in lista:
                self.assertIn((idioma, nombre.casefold()), dentro, ("colisión de nombre CSS", idioma, nombre))
        for idioma, lista in cobertura.lemas_compartidos(gt.IDIOMAS, REAL["lexico"], self.hex_concepto()).items():
            for lema, _ in lista:
                self.assertIn((idioma, lema.casefold()), dentro, ("lema compartido", idioma, lema))

    def test_cada_informe_remite_al_otro(self):
        self.assertIn("ambiguedad.md", cobertura.informe(gt.IDIOMAS, REAL["anotada"], REAL["lexico"], REAL["categorias"], gt.CONCEPTOS, self.hex_concepto()))
        self.assertIn("cobertura.md", (AQUI / "generado" / "ambiguedad.md").read_text(encoding="utf-8"))

    def test_lemas_compartidos_reales(self):
        compartidos = cobertura.lemas_compartidos(gt.IDIOMAS, REAL["lexico"], self.hex_concepto())
        self.assertEqual(sum(len(v) for v in compartidos.values()), 25)  # las propuestas de IA no agregan ambigüedad
        self.assertIn(("violet", ["purple", "violet"]), compartidos["fr"])
        self.assertNotIn("es", compartidos)

    def test_un_lema_para_alias_no_es_compartido(self):
        lexico = [{"idioma": "es", "concepto": c, "tipo": "lema", "forma": "gris", "rasgos": ""} for c in ("gray", "grey")]
        self.assertEqual(cobertura.lemas_compartidos([("es", "Español")], lexico, {"gray": "#808080", "grey": "#808080"}), {})

    def test_el_informe_resume_lo_mismo_que_calculan_las_funciones(self):
        texto = cobertura.informe(gt.IDIOMAS, REAL["anotada"], REAL["lexico"], REAL["categorias"], gt.CONCEPTOS, self.hex_concepto())
        self.assertIn("21 idiomas tienen lema para todos; 9 tienen huecos (21 lemas en total).", texto)
        self.assertIn("2 idiomas (Inglés, Español); 28 sin ninguna.", texto)
        self.assertIn("29 casos en 18 idiomas.", texto)
        self.assertIn("25 casos en 17 idiomas.", texto)
        self.assertIn("| Suajili (`sw`) | 28 de 38 |", texto)
        self.assertIn("24 los llenó una propuesta de IA", texto)
        self.assertIn("| Suajili (`sw`) | `turquoise` | feruzi |", texto)
        self.assertIn("| Español (`es`) | 38 de 38 | — |", texto)
        self.assertIn("| Hebreo (`he`) | סגול | `purple`, `violet` |", texto)
