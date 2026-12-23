"""Pruebas de la natalidad regional anterior a 1800 (listado/poblacion/banda.py)."""
import unittest

from listado.poblacion.banda import NATALIDAD_REGIONAL, natalidad_regional_antes_de_1800
from listado.poblacion.nacimientos import NATALIDAD_DESDE_1750, nacimientos


class NatalidadRegional(unittest.TestCase):
    def test_la_tasa_de_la_region_vale_antes_de_1800_y_despues_la_de_siempre(self):
        tasa = natalidad_regional_antes_de_1800("Europa")
        self.assertEqual((tasa(1000), tasa(1799)), (0.035, 0.035))
        self.assertEqual(tasa(1800), NATALIDAD_DESDE_1750)
        self.assertEqual(natalidad_regional_antes_de_1800("África")(1500), 0.048)

    def test_el_escenario_regional_baja_a_europa_frente_a_las_epocas_del_prb(self):
        puntos = [(1000, 1e6), (1700, 1e6), (1800, 1e6)]
        central = nacimientos(puntos, {})
        regional = nacimientos(puntos, {}, natalidad_regional_antes_de_1800("Europa"))
        self.assertLess(regional, central)  # 35 por mil contra 80, 60 y 50
        self.assertEqual(set(NATALIDAD_REGIONAL), {"Europa", "Asia", "África", "América", "Oceanía"})
