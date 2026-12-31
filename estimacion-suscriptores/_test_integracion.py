"""Pruebas de integración sobre los datos versionados y los índices de Listado-paises."""
import unittest
from _entradas import DATOS, GENERADOS, cargar_indices, clave_valor, leer_tsv
from estimar import SALIDA, estimar

class PruebasIntegracion(unittest.TestCase):
	@classmethod
	def setUpClass(cls):
		cls.sup = clave_valor("supuestos.tsv")
		cls.filas = {r["iso3"]: r for r in leer_tsv(SALIDA)}

	def test_la_estimacion_esta_al_dia(self):
		self.assertEqual(SALIDA.read_text(encoding="utf-8"), estimar(), "corre python3 estimar.py")

	def test_reproduce_las_anclas(self):
		for producto in ("biblioteca", "genealogia"):
			paises = self.sup[f"ancla_{producto}_paises"].split(",")
			total = sum(float(self.filas[i][f"{producto}_mercado_base"]) for i in paises)
			self.assertAlmostEqual(total, float(self.sup[f"ancla_{producto}_subs"]), delta=len(paises))	# redondeo

	def test_minimo_base_maximo_en_orden(self):
		for iso3, r in self.filas.items():
			for p in ("biblioteca", "genealogia"):
				if r[f"{p}_mercado_base"]:
					valores = [float(r[f"{p}_mercado_{e}"]) for e in ("min", "base", "max")]
					self.assertEqual(valores, sorted(valores), iso3)

	def test_listado_paises_entrega_los_indices(self):
		indices = cargar_indices()
		self.assertEqual((indices["CHL"]["pais"], indices["CHL"]["ig"].isdigit()), ("Chile", True))
		self.assertGreater(len(indices), 190)

	def test_archivos_de_datos_bajo_1000_lineas(self):
		for ruta in list(DATOS.glob("*.tsv")) + list(GENERADOS.glob("*.tsv")):
			self.assertLessEqual(len(ruta.read_text(encoding="utf-8").splitlines()), 1000, ruta.name)

if __name__ == "__main__":
	unittest.main()
