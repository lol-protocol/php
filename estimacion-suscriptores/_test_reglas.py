"""Pruebas unitarias de las reglas de selección de dato y de coherencia de sueldos."""
import unittest
from _calidad import calidad_sueldo
from _derivar import valor_del_anio
from _wb_api import ultimo

CONFIG = {"razon_sueldo_min": "0.15", "razon_sueldo_max": "1.50", "anio_sueldo_antiguo": "2015"}

class PruebasReglas(unittest.TestCase):
	def test_cero_de_relleno(self):
		self.assertEqual(ultimo({2021: 66.7, 2024: 0}, 2024), (2021, 66.7))

	def test_cero_real_anterior_a_la_ola(self):
		self.assertEqual(ultimo({2017: 1.06, 2021: 0}, 2024), (2021, 0))

	def test_sueldo(self):
		casos = [(2018, 500, 1000, 30000, "plausible"), (2010, 500, 1000, 30000, "antiguo"),
			(2012, 0.1, 0.29, 8542, "incoherente"), (2003, 500, None, 30000, "incoherente")]
		for anio, oficial, ppp, pib, esperado in casos:
			with self.subTest(anio=anio):
				self.assertEqual(calidad_sueldo(anio, oficial, ppp, pib, CONFIG), esperado)

	def test_cambio_del_anio_del_sueldo(self):
		serie = {2010: 2.0, 2020: 4.0}
		self.assertEqual(valor_del_anio(serie, 2015), 2.0)	# el anterior más cercano
		self.assertEqual(valor_del_anio(serie, 2000), 2.0)	# si no hay anterior, el primero posterior
		self.assertIsNone(valor_del_anio(None, 2015))

if __name__ == "__main__":
	unittest.main()
