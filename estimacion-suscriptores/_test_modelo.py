"""Pruebas unitarias del embudo de estimación y de la distribución de ingreso."""
import unittest
from _ingreso import completar, fraccion_que_alcanza, perfiles_desde_pip
from _modelo import calibrar, capacidad_pago, peso

PERFIL = {"media": 20.0, "mediana": 14.0, "deciles": [0.02, 0.04, 0.05, 0.06, 0.07, 0.09, 0.11, 0.13, 0.17, 0.26]}
SUP = {"io_excluido_max": "1", "interes_5": "1.00", "operabilidad_5": "1.00", "operabilidad_3": "0.60"}

class PruebasModelo(unittest.TestCase):
	def test_mas_precio_menos_gente(self):
		valores = [fraccion_que_alcanza(PERFIL, m) for m in (10, 100, 300, 600, 1500, 5000)]
		self.assertEqual(valores, sorted(valores, reverse=True))
		self.assertTrue(all(0 <= v <= 1 for v in valores))

	def test_capacidad_usa_la_mayor_tarjeta_y_el_internet(self):
		fila = {"internet_pct": "50", "tarjeta_credito_pct": "20", "tarjeta_debito_pct": "70"}
		self.assertEqual(capacidad_pago(fila), 0.5)
		self.assertIsNone(capacidad_pago({**fila, "internet_pct": ""}))

	def test_compra_observada_solo_si_se_pide(self):
		fila = {"internet_pct": "90", "tarjeta_credito_pct": "30", "tarjeta_debito_pct": "64", "compro_online_pago_pct": "32"}
		self.assertAlmostEqual(capacidad_pago(fila), 0.64)
		self.assertAlmostEqual(capacidad_pago(fila, {"usar_compra_observada": "si"}), 0.32)

	def test_exclusion_por_operabilidad(self):
		self.assertEqual(peso("5", "1", SUP), 0.0)
		self.assertAlmostEqual(peso("5", "3", SUP), 0.60)

	def test_calibracion_reproduce_el_ancla(self):
		mercados = {"AAA": (200, 1.0), "BBB": (400, 0.5)}
		tasa = calibrar(mercados, 10, ["AAA", "BBB"])
		self.assertAlmostEqual(tasa * (200 * 1.0 + 400 * 0.5), 10)

	def test_perfil_nacional_antes_que_urbano(self):
		cabecera = "country_code,reporting_year,reporting_level,welfare_type,mean,median," + ",".join(f"decile{i}" for i in range(1, 11))
		filas = ["AAA,2024,urban,income,9,8" + ",0.1" * 10, "AAA,2019,national,income,7,6" + ",0.1" * 10]
		self.assertEqual(perfiles_desde_pip("\n".join([cabecera] + filas))[0][:3], ["AAA", "2019", "national"])

	def test_pais_sin_encuesta_toma_la_forma_de_su_grupo(self):
		perfiles = completar({"AAA": dict(PERFIL)}, {"AAA": ("alto", 40000), "BBB": ("alto", 20000), "CCC": ("bajo", 900)})
		self.assertAlmostEqual(perfiles["BBB"]["media"], 10.0)	# la mitad del PIB, la mitad del ingreso
		self.assertEqual(perfiles["BBB"]["fuente"], "estimado")
		self.assertNotIn("CCC", perfiles)	# sin ejemplos en su grupo no se inventa

if __name__ == "__main__":
	unittest.main()
