"""cobertura.md: huecos del léxico, colisiones de nombres y propuestas de IA."""
from .apoyo import *  # noqa: F401,F403


def setUpModule():
    preparar()


class CoberturaHuecos(unittest.TestCase):
    def test_huecos_del_lexico_reales(self):
        huecos = cobertura.huecos_lexico(gt.IDIOMAS, REAL["lexico"], gt.CONCEPTOS)
        self.assertEqual(sum(len(v) for v in huecos.values()), 21)
        self.assertEqual(len(huecos["sw"]), 10)
        self.assertNotIn("en", huecos)
        # coherencia con el validador: los 11 conceptos básicos nunca faltan
        self.assertTrue(all(c not in gt.BASICOS for lista in huecos.values() for c in lista))

    def test_huecos_con_datos_sinteticos(self):
        lexico = [{"idioma": "en", "concepto": "red", "tipo": "lema", "forma": "red", "rasgos": ""},
                  {"idioma": "en", "concepto": "blue", "tipo": "flexion", "forma": "blues", "rasgos": ""},
                  {"idioma": "es", "concepto": "red", "tipo": "lema", "forma": "rojo", "rasgos": ""},
                  {"idioma": "es", "concepto": "blue", "tipo": "lema", "forma": "azul", "rasgos": ""}]
        self.assertEqual(cobertura.huecos_lexico([("en", "Inglés"), ("es", "Español")], lexico, ["red", "blue"]), {"en": ["blue"]},
                         "una flexión no cuenta como lema")

    def test_colisiones_de_nombres_reales(self):
        colisiones = cobertura.colisiones_nombres(gt.IDIOMAS, REAL["anotada"])
        self.assertEqual(sum(len(v) for v in colisiones.values()), 29)
        self.assertEqual(len(colisiones), 18)
        self.assertNotIn("es", colisiones)
        self.assertIn(("סגול", ["purple", "violet"]), colisiones["he"])

    def test_las_propuestas_de_ia_son_las_filas_lema_con_origen_ia(self):
        lexico = [{"idioma": "sw", "concepto": "olive", "tipo": "lema", "forma": "zeituni", "rasgos": "origen=ia"},
                  {"idioma": "sw", "concepto": "red", "tipo": "lema", "forma": "nyekundu", "rasgos": ""},
                  {"idioma": "es", "concepto": "red", "tipo": "flexion", "forma": "rojos", "rasgos": "origen=ia"},
                  {"idioma": "es", "concepto": "blue", "tipo": "sinonimo", "forma": "x", "rasgos": "origen=ia"}]
        self.assertEqual(cobertura.propuestas_ia(lexico), [("sw", "olive", "zeituni")])
        reales = cobertura.propuestas_ia(REAL["lexico"])
        self.assertEqual(len(reales), 24)
        self.assertTrue(all(c in gt.CONCEPTOS for _, c, _ in reales))

    def test_las_propuestas_de_ia_no_repiten_el_lema_de_otro_concepto(self):
        # Una propuesta debe llenar un hueco, no sumar una ambigüedad (como «lilla» para `purple` y `lilac`).
        lemas = {}
        for f in REAL["lexico"]:
            if f["tipo"] == "lema":
                lemas.setdefault((f["idioma"], f["forma"].casefold()), []).append(f["concepto"])
        for idioma, concepto, lema in cobertura.propuestas_ia(REAL["lexico"]):
            self.assertEqual(lemas[(idioma, lema.casefold())], [concepto], (idioma, lema))

    def test_gray_y_grey_no_son_una_colision(self):
        anotada = [{"nombre_ingles": n, "forma_natural_en": n, "nombre_es": "gris", "hex": "#808080"} for n in ("gray", "grey")]
        self.assertEqual(cobertura.colisiones_nombres([("es", "Español")], anotada), {}, "mismo hex: es un alias")
        anotada[1]["hex"] = "#808081"
        self.assertEqual(cobertura.colisiones_nombres([("es", "Español")], anotada), {"es": [("gris", ["gray", "grey"])]})

    def test_nombres_iguales_solo_sin_distinguir_mayusculas(self):
        anotada = [{"nombre_ingles": "a", "forma_natural_en": "a", "nombre_es": "Azul", "hex": "#000001"},
                   {"nombre_ingles": "b", "forma_natural_en": "b", "nombre_es": "azul", "hex": "#000002"}]
        self.assertEqual(cobertura.colisiones_nombres([("es", "Español")], anotada), {"es": [("Azul", ["a", "b"])]})
