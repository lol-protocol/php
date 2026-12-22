"""Las consultas de epidemias, regiones y países."""
from .apoyo import *  # noqa: F401,F403


class ConsultasEpidemiasTest(unittest.TestCase):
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
