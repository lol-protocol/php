"""Pruebas del cálculo país por país de los nacidos (listado/poblacion/calculo.py)."""
import unittest

from listado.poblacion.calculo import ANIO_MINIMO_SERIE, COLUMNAS_BANDA, calcular
from listado.poblacion.nacimientos import nacimientos


class CalculoPorPais(unittest.TestCase):
    def setUp(self):
        self.filas = [{"codigo": c, "region": "Europa", "poblacion_historica_acumulada": "VIEJO"} for c in "ABC"]
        self.puntos = {"A": [(1000, 10.0), (2020, 50.0)], "C": [(1000, 10.0), (ANIO_MINIMO_SERIE - 1, 50.0)]}

    def test_separa_los_paises_sin_serie_y_los_de_serie_corta_y_les_borra_el_valor_viejo(self):
        detalle, sin_datos, incompletas = calcular(self.filas, self.puntos, {}, {})
        self.assertEqual((sin_datos, incompletas), (["B"], ["C"]))
        self.assertEqual([f["poblacion_historica_acumulada"] for f in self.filas][1:], ["", ""])
        self.assertEqual([d[0] for d in detalle], ["A"])

    def test_la_banda_trae_una_columna_por_valor_y_encierra_el_central(self):
        detalle, _, _ = calcular(self.filas, self.puntos, {}, {})
        fila = dict(zip(COLUMNAS_BANDA, detalle[0]))
        self.assertEqual(len(detalle[0]), len(COLUMNAS_BANDA))
        self.assertEqual(float(fila["central_millones"]), round(nacimientos(self.puntos["A"], {}) / 1e6, 2))
        self.assertLessEqual(float(fila["minimo_millones"]), float(fila["central_millones"]))
        self.assertGreaterEqual(float(fila["maximo_millones"]), float(fila["central_millones"]))
