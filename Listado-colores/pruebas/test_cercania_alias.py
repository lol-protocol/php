"""Los alias, las bandas de cercanía y que el cálculo coincida con nombres-completos.csv."""
from .apoyo import *  # noqa: F401,F403


def setUpModule():
    preparar()


class AliasYCercania(unittest.TestCase):
    def test_alias_de_los_colores_reales(self):
        alias = gt.alias_de(REAL["anotada"])
        self.assertEqual(alias["gray"], [("grey", "ortografia")])
        self.assertEqual(alias["grey"], [("gray", "ortografia")])
        self.assertEqual(alias["aqua"], [("cyan", "mismo_color")])
        self.assertEqual(alias["magenta"], [("fuchsia", "mismo_color")])
        self.assertEqual(alias["red"], [])
        self.assertEqual(sum(1 for otros in alias.values() if otros), 2 * 9, "nueve pares, cada uno visto desde sus dos lados")

    def test_el_alias_es_simetrico(self):
        alias = gt.alias_de(REAL["anotada"])
        for nombre, otros in alias.items():
            for otro, tipo in otros:
                self.assertIn((nombre, tipo), alias[otro])

    def test_alias_sintetico(self):
        anotada = [{"nombre_ingles": n, "hex": h} for n, h in (("a", "#000000"), ("b", "#000000"), ("c", "#FFFFFF"))]
        self.assertEqual(gt.alias_de(anotada), {"a": [("b", "mismo_color")], "b": [("a", "mismo_color")], "c": []})

    def test_bandas_de_cercania(self):
        for delta, mismo_hex, esperado in (
                (9.0, True, "exacto"), (0.0, False, "alta"), (3.0, False, "alta"), (3.01, False, "media"),
                (8.0, False, "media"), (8.01, False, "baja"), (60.0, False, "baja")):
            self.assertEqual(gt.cercania_de(delta, mismo_hex), esperado, (delta, mismo_hex))

    def test_cercanias_sinteticas_y_desempate_alfabetico(self):
        anotada = [{"nombre_ingles": "grey", "hex": "#808080"}, {"nombre_ingles": "gray", "hex": "#808080"},
                   {"nombre_ingles": "red", "hex": "#FF0000"}]
        completa = [{"nombre_ingles": "Mid", "hex": "#808080"}, {"nombre_ingles": "Casi rojo", "hex": "#FE0000"},
                    {"nombre_ingles": "Negro", "hex": "#000000"}]
        resultado = gt.calcular_cercanias(completa, anotada)
        self.assertEqual(resultado[0], ("gray", 0.0, "exacto"), "gray y grey empatan: gana gray")
        self.assertEqual(resultado[1][0], "red")
        self.assertEqual(resultado[1][2], "alta")
        self.assertEqual(resultado[2][0], "gray")
        self.assertEqual(resultado[2][2], "baja")

    def test_ningun_alias_sale_como_color_mas_cercano(self):
        # Los segundos de cada par (cyan, magenta, las siete variantes …grey) nunca ganan el desempate.
        muestra = [{"nombre_ingles": f["nombre"], "hex": f["hex"]} for f in
                   ({"nombre": n, "hex": h} for n, h in (("A", "#00FFFF"), ("B", "#FF00FF"), ("C", "#A9A9A9"), ("D", "#2F4F4F")))]
        cercanos = {css for css, _, _ in gt.calcular_cercanias(muestra, REAL["anotada"])}
        self.assertTrue(cercanos.isdisjoint({"cyan", "magenta", "darkgrey", "darkslategrey"}), cercanos)

    def test_el_calculo_coincide_con_lo_guardado_en_nombres_completos(self):
        with gt.COMPLETA.open(encoding="utf-8", newline="") as f:
            guardadas = list(csv.DictReader(f))
        muestra = guardadas[::150]
        calculadas = gt.calcular_cercanias([{c: g[c] for c in gt.COLUMNAS_FUENTE_COMPLETA} for g in muestra], REAL["anotada"])
        self.assertGreater(len(muestra), 200)
        for guardada, (css, distancia, cercania) in zip(muestra, calculadas):
            self.assertEqual((guardada["css_cercano"], guardada["delta_e"], guardada["cercania"]),
                             (css, f"{distancia:.2f}", cercania), guardada["nombre_ingles"])
