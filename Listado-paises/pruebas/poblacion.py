"""Pruebas del cálculo de nacidos (listado/poblacion/ e historia_poblacion.py)."""
import shutil
import unittest

import historia_poblacion
from listado.poblacion.banda import NATALIDAD_REGIONAL, natalidad_regional_antes_de_1800
from listado.poblacion.entradas import cargar_puntos
from listado.poblacion.nacimientos import B_DESDE_1750, nacimientos, natalidad_por_epoca, poblacion_en
from pruebas.ayudas import RUTAS, escribir_serie, leer_csv, rutas_temporales


class InterpolacionYNacimientos(unittest.TestCase):
    def test_interpolacion_geometrica_entre_puntos_positivos(self):
        self.assertAlmostEqual(poblacion_en([0, 100], [100, 400], 50), 200)

    def test_interpolacion_lineal_si_un_punto_es_cero(self):
        self.assertAlmostEqual(poblacion_en([0, 100], [0, 100], 50), 50)

    def test_cero_antes_del_primer_punto_y_ultimo_valor_despues(self):
        self.assertEqual(poblacion_en([100, 200], [50, 50], 10), 0.0)
        self.assertEqual(poblacion_en([100, 200], [50, 50], 999), 50)

    def test_natalidad_por_epoca_en_los_bordes(self):
        self.assertEqual([natalidad_por_epoca(t) for t in (-5000, 0, 1, 1649, 1650, 1749, 1750, 2000)],
                         [0.080, 0.080, 0.060, 0.060, 0.050, 0.050, 0.040, 0.040])

    def test_suma_con_la_natalidad_del_archivo_y_la_de_la_epoca_donde_falta(self):
        # 1000 personas desde -1000. Sin archivo: 1001 anios a 0,080 (hasta el 0), 1649 a 0,060,
        # 100 a 0,050 y 50 a 0,040 (1750-1799). Con archivo: 226 anios a 0,010 (1800-2025).
        natalidad = {t: 0.010 for t in range(1800, 2026)}
        esperado = 1000 * (0.08 * 1001 + 0.06 * 1649 + 0.05 * 100 + 0.04 * 50 + 0.010 * 226)
        self.assertAlmostEqual(nacimientos([(-1000, 1000.0), (0, 1000.0)], natalidad), esperado)

    def test_suma_sin_natalidad_usa_la_de_cada_epoca(self):
        # 50 personas desde el anio 100 hasta 2025: 1550 anios a 0,060, 100 a 0,050 y 276 a 0,040.
        esperado = 50 * (0.06 * 1550 + 0.05 * 100 + 0.04 * 276)
        self.assertAlmostEqual(nacimientos([(100, 50.0), (200, 50.0)], {}), esperado)

class CargaYCalculo(unittest.TestCase):
    def setUp(self):
        self.rutas = rutas_temporales(self)
        self.carpeta = self.rutas.raiz

    def test_un_anio_repetido_detiene_el_calculo(self):
        escribir_serie(self.carpeta / "s.csv", [("AA", 1000, 100), ("AA", 1000, 200), ("AA", 2000, 300)])
        with self.assertRaises(ValueError):
            cargar_puntos(self.carpeta / "s.csv")

    def test_puntos_desordenados_se_ordenan(self):
        escribir_serie(self.carpeta / "s.csv", [("AA", 2000, 300), ("AA", 1000, 100)])
        self.assertEqual(cargar_puntos(self.carpeta / "s.csv")["AA"], [(1000, 100.0), (2000, 300.0)])

    def test_sin_serie_larga_no_cambia_paises_csv(self):
        shutil.copy(RUTAS.paises, self.rutas.paises)
        antes = self.rutas.paises.read_bytes()
        historia_poblacion.main(self.rutas)
        self.assertEqual(self.rutas.paises.read_bytes(), antes)

    def test_serie_que_termina_antes_de_2000_se_salta_y_otra_se_calcula(self):
        shutil.copy(RUTAS.paises, self.rutas.paises)
        escribir_serie(self.rutas.poblacion_larga, [
            ("BB", 1000, 100), ("BB", 1800, 100),  # Barbados: termina en 1800, se salta
            ("CU", 1000, 100), ("CU", 2023, 100),  # Cuba: completa
        ])
        historia_poblacion.main(self.rutas)
        filas = {f["codigo"]: f for f in leer_csv(self.rutas.paises)}
        self.assertEqual(filas["BB"]["poblacion_historica_acumulada"], "")
        self.assertNotEqual(filas["CU"]["poblacion_historica_acumulada"], "")


    def test_banda_va_del_menor_al_mayor_escenario_y_deshace_el_ajuste_de_america(self):
        shutil.copy(RUTAS.paises, self.rutas.paises)
        escribir_serie(self.rutas.poblacion_larga, [
            ("MX", 1000, 2e6), ("MX", 1500, 2e6), ("MX", 2023, 2e6),
            ("CU", 1900, 1e6), ("CU", 2023, 1e6)])
        escribir_serie(self.rutas.ajuste_america, [("MX", 1500, 2.0)], ("codigo", "hasta", "factor"))
        historia_poblacion.main(self.rutas)
        detalle = {f["codigo"]: {k: float(v) for k, v in f.items() if k != "codigo"}
                   for f in leer_csv(self.rutas.banda_nacidos)}
        mx, cu = detalle["MX"], detalle["CU"]
        escenarios = [v for k, v in mx.items() if k not in ("minimo_millones", "maximo_millones")]
        self.assertEqual((mx["minimo_millones"], mx["maximo_millones"]), (min(escenarios), max(escenarios)))
        # Sin el ajuste, hasta 1500 la población es la mitad: menos nacidos que el central.
        self.assertLess(mx["sin_ajuste_america_millones"], mx["central_millones"])
        # Cuba empieza en 1900: sin ajuste ni años antes de 1800, solo la natalidad mueve la banda.
        self.assertEqual(cu["sin_ajuste_america_millones"], cu["central_millones"])
        self.assertEqual(cu["fija_40_antes_1800_millones"], cu["central_millones"])

class NatalidadRegional(unittest.TestCase):
    def test_la_tasa_de_la_region_vale_antes_de_1800_y_despues_la_de_siempre(self):
        tasa = natalidad_regional_antes_de_1800("Europa")
        self.assertEqual((tasa(1000), tasa(1799)), (0.035, 0.035))
        self.assertEqual(tasa(1800), B_DESDE_1750)
        self.assertEqual(natalidad_regional_antes_de_1800("África")(1500), 0.048)

    def test_el_escenario_regional_baja_a_europa_frente_a_las_epocas_del_prb(self):
        puntos = [(1000, 1e6), (1700, 1e6), (1800, 1e6)]
        central = nacimientos(puntos, {})
        regional = nacimientos(puntos, {}, natalidad_regional_antes_de_1800("Europa"))
        self.assertLess(regional, central)  # 35 por mil contra 80, 60 y 50
        self.assertEqual(set(NATALIDAD_REGIONAL), {"Europa", "Asia", "África", "América", "Oceanía"})
