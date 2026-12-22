"""Las consultas de epidemias y de las series de Londres e Inglaterra."""
from .apoyo import *  # noqa: F401,F403


class ConsultasEpidemiasYLondresTest(unittest.TestCase):
    def ids(self, *args, **kwargs):
        return [e["id"] for e in consultas.epidemias_en(*args, **kwargs)]

    def test_region_de(self):
        self.assertEqual(consultas.region_de("CL"), "América")
        self.assertEqual(consultas.region_de("IT"), "Europa")
        self.assertIsNone(consultas.region_de("ZZ"))

    def test_por_pais_una_epidemia_regional_alcanza_a_los_de_su_region(self):
        self.assertIn("peste_negra", self.ids(1348, pais="IT"))
        self.assertNotIn("peste_negra", self.ids(1348, pais="CL"))

    def test_por_pais_una_epidemia_con_paises_solo_alcanza_a_esos(self):
        self.assertIn("colera_chile_1886", self.ids(1887, pais="CL"))
        self.assertNotIn("colera_chile_1886", self.ids(1887, pais="AR"))
        self.assertIn("sudor_ingles", self.ids(1528, pais="GB"))
        self.assertNotIn("sudor_ingles", self.ids(1528, pais="FR"))

    def test_region_y_pais_a_la_vez(self):
        # Los dos filtros se cumplen a la vez: la peste negra es de Europa, pero Chile no.
        self.assertEqual(self.ids(1348, region="Europa", pais="CL"), [])
        self.assertIn("peste_negra", self.ids(1348, region="Europa", pais="IT"))
        # La quinta pandemia de cólera cubre Europa y América, así que sale con Chile y con Europa.
        self.assertIn("colera_quinta_pandemia", self.ids(1887, region="Europa", pais="CL"))

    def test_pais_invalido(self):
        with self.assertRaises(ValueError):
            consultas.epidemias_en(1900, pais="ZZ")

    def test_los_resultados_traen_los_paises_como_lista(self):
        e = next(e for e in consultas.epidemias_en(1847, pais="IE") if e["id"] == "tifus_irlanda_1846")
        self.assertEqual(e["paises"], ["IE", "GB"])

    def test_muertes_londres(self):
        self.assertEqual(consultas.muertes_londres(1665), {"totales": 97306, "viruela": 655})
        self.assertIsNone(consultas.muertes_londres(1640))  # hueco de la serie
        self.assertIsNone(consultas.muertes_londres(1900 + 3))

    def test_exceso_de_muertes_en_la_peste(self):
        self.assertGreater(consultas.exceso_de_muertes_londres(1665), 4)
        self.assertLess(consultas.exceso_de_muertes_londres(1666), 1)
        self.assertAlmostEqual(consultas.exceso_de_muertes_londres(1800), 1.0, delta=0.4)

    def test_tasas_de_inglaterra(self):
        self.assertEqual(consultas.tasas_inglaterra(1541), {"natalidad": 39.84, "mortalidad": 29.41})
        self.assertIsNone(consultas.tasas_inglaterra(1542))  # hasta 1861 solo hay un punto cada cinco años
        self.assertIsNotNone(consultas.tasas_inglaterra(1900))
        self.assertIsNone(consultas.tasas_inglaterra(1500))

    def test_la_serie_de_inglaterra_es_la_de_1541_a_2015_y_quinquenal_hasta_1861(self):
        anios = [a for a, _n, _m in consultas._tasas_de_inglaterra()]
        self.assertEqual((anios[0], anios[-1]), (1541, 2015))
        self.assertEqual(anios, sorted(set(anios)))
        self.assertTrue(all(b - a == 5 for a, b in zip(anios, anios[1:]) if b <= 1861))

    def test_exceso_de_mortalidad_en_inglaterra(self):
        self.assertIsNone(consultas.exceso_de_mortalidad_inglaterra(1541))  # extremo: sin vecinos de un lado
        self.assertIsNone(consultas.exceso_de_mortalidad_inglaterra(1542))
        # Los quinquenios de 1556 (gripe de 1557-59) y 1561 y el de 1681 sobresalen; 1900 no.
        for anio in (1556, 1561, 1681, 1918):
            self.assertGreater(consultas.exceso_de_mortalidad_inglaterra(anio), 1.15, anio)
        self.assertLess(consultas.exceso_de_mortalidad_inglaterra(1900), 1.1)

    def test_la_peste_de_londres_de_1665_no_se_nota_en_la_tasa_nacional(self):
        # El README lo cita: lo local no es lo nacional. Si cambian los datos, hay que cambiar el texto.
        self.assertLess(consultas.exceso_de_mortalidad_inglaterra(1661), 1.0)
        self.assertGreater(consultas.exceso_de_mortalidad_inglaterra(1561), 1.25)
        self.assertNotIn(1661, [a["anio"] for a in consultas.anios_de_mortalidad_anormal_inglaterra()])

    def test_anios_de_mortalidad_anormal_en_inglaterra(self):
        anormales = consultas.anios_de_mortalidad_anormal_inglaterra()
        anios = [a["anio"] for a in anormales]
        self.assertEqual(anios, sorted(anios))
        self.assertIn(1561, anios)
        self.assertIn(1918, anios)
        self.assertTrue(all(a["exceso"] >= 1.15 for a in anormales))
        mas_estricto = [a["anio"] for a in consultas.anios_de_mortalidad_anormal_inglaterra(1.2)]
        self.assertTrue(set(mas_estricto) < set(anios))
        self.assertEqual(consultas.anios_de_mortalidad_anormal_inglaterra(99), [])

    def test_exceso_de_inglaterra_con_una_serie_conocida(self):
        serie = ((1, 0, 10.0), (2, 0, 10.0), (3, 0, 30.0), (4, 0, 10.0), (5, 0, 10.0))
        with mock.patch.object(consultas_londres, "_tasas_de_inglaterra", lambda: serie):
            self.assertEqual(consultas.exceso_de_mortalidad_inglaterra(3), 3.0)
            self.assertIsNone(consultas.exceso_de_mortalidad_inglaterra(2))  # solo 3 vecinos con dato

    def test_exceso_con_una_serie_conocida(self):
        # Vecinos 100, 100, 100, 100 y el año a medir con 300: la mediana es 100 y el exceso, 3.
        serie = {a: (100, 0) for a in range(1, 6)} | {6: (300, 0)}
        with mock.patch.object(consultas_londres, "_muertes_de_londres", lambda: serie):
            self.assertEqual(consultas.exceso_de_muertes_londres(6), 3.0)

    def test_exceso_con_menos_de_cuatro_vecinos_o_sin_el_anio_es_none(self):
        serie = {1: (100, 0), 2: (100, 0), 3: (300, 0), 4: (100, 0)}
        with mock.patch.object(consultas_londres, "_muertes_de_londres", lambda: serie):
            self.assertIsNone(consultas.exceso_de_muertes_londres(3))   # solo 3 vecinos
            self.assertIsNone(consultas.exceso_de_muertes_londres(99))  # el año no está
