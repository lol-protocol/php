"""Pruebas de las series de población que arma preparar_datos (listado/preparacion/serie.py)."""
import unittest

from listado.preparacion.constantes import EMPALME_MAXIMO
from listado.poblacion.entradas import cargar_puntos
from listado.preparacion.serie import (ajustar_america, al_territorio_actual, empalmar, empieza_poblado, extender,
                                       retroproyectar)
from pruebas.ayudas import RUTAS


class SeriesDePoblacion(unittest.TestCase):
    def test_extension_sigue_a_la_region_y_falla_claro_sin_poblacion_regional(self):
        region = [(2000, 100.0), (2010, 200.0), (2024, 300.0)]
        self.assertEqual(extender([(1990, 5.0), (2010, 20.0)], region, hasta=2024), [(2024, 30.0)])
        with self.assertRaises(SystemExit):
            retroproyectar([(1500, 10.0)], [(1000, 0.0), (1600, 0.0)])

    def test_poblamiento_es_una_serie_que_empieza_antes_de_1800_con_poca_gente(self):
        self.assertTrue(empieza_poblado([(1500, 373.0), (1600, 2000.0)]))
        self.assertFalse(empieza_poblado([(1600, 859_300.0)]))  # Sudán del Sur: hay gente antes
        self.assertFalse(empieza_poblado([(1800, 5000.0)]))  # micro-estado sin dato anterior
        self.assertFalse(empieza_poblado([(-10000, 10.0)]))
        self.assertFalse(empieza_poblado([]))

    def test_lo_anterior_a_un_cambio_de_territorio_se_lleva_al_actual(self):
        serie = [(1500, 100.0), (1920, 400.0), (1921, 300.0), (1922, 310.0)]
        self.assertEqual(al_territorio_actual(serie, 1921), [(1500, 75.0), (1920, 300.0), (1921, 300.0), (1922, 310.0)])
        self.assertEqual(al_territorio_actual(serie[2:], 1921), serie[2:])
        with self.assertRaises(SystemExit):
            al_territorio_actual(serie[:2], 1921)

    def test_irlanda_no_cuenta_irlanda_del_norte_antes_de_1921(self):
        irlanda = dict(cargar_puntos(RUTAS.poblacion_larga)["IE"])
        self.assertAlmostEqual(irlanda[1920], irlanda[1921], delta=1)
        self.assertLess(irlanda[1821], 7_200_000 * 0.8)  # los 7,2 millones de Maddison son de toda la isla

    def test_america_se_escala_a_denevan_hasta_1500_y_queda_igual_despues(self):
        series = {"MX": [(1000, 10e6), (1500, 34.348e6), (1600, 1e6)], "FR": [(1500, 15e6)]}
        factores = ajustar_america(series)
        self.assertEqual(set(factores), {"México"})  # sin países presentes, la región se salta
        self.assertAlmostEqual(factores["México"], 0.5)
        self.assertEqual([round(p) for _, p in series["MX"]], [5_000_000, 17_174_000, 1_000_000])
        self.assertEqual(series["FR"], [(1500, 15e6)])
        with self.assertRaises(SystemExit):
            ajustar_america({"MX": [(1600, 1e6)]})

    def test_retroproyeccion_usa_la_cuota_del_pais_en_su_region(self):
        # La región tiene 100 en el año 0 y 200 en el año 100; el país tiene 20 en el año 100
        # (cuota 0,1), así que en el año 0 se estima en 10.
        puntos = retroproyectar([(100, 20.0)], [(0, 100.0), (100, 200.0)])
        self.assertEqual(len(puntos), 1)
        self.assertEqual(puntos[0][0], 0)
        self.assertAlmostEqual(puntos[0][1], 10.0)

    def test_empalme_escala_los_puntos_viejos_para_coincidir_en_el_primer_anio_conocido(self):
        # La fuente vieja da 100 en 1800 y la conocida 110: sus puntos anteriores se escalan por 1,1.
        viejos = [(1500, 50.0), (1800, 100.0), (1900, 300.0)]
        self.assertEqual(empalmar(viejos, [(1800, 110.0)]), [(1500, 55.0)])

    def test_empalme_se_descarta_si_las_fuentes_difieren_demasiado(self):
        viejos = [(1500, 50.0), (1800, 100.0)]
        self.assertEqual(empalmar(viejos, [(1800, 100.0 * EMPALME_MAXIMO * 1.01)]), [])
        self.assertEqual(empalmar(viejos, [(1500, 50.0)]), [])  # nada anterior al primer año
