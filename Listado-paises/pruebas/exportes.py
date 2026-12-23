"""Pruebas de los exportes JSON y SQL (listado/tablas/exportes.py)."""
import json
import unittest

from listado.comun import filas_csv
from listado.tablas import exportes as ex
from pruebas.ayudas import RUTAS
from pruebas.comparar_exportes import diferencias


class Exportes(unittest.TestCase):
    def test_literales_de_postgresql(self):
        self.assertEqual(ex.literal(None), "NULL")
        self.assertEqual(ex.literal(True), "TRUE")
        self.assertEqual(ex.literal(0.5), "0.5")
        self.assertEqual(ex.literal("Côte d'Ivoire"), "'Côte d''Ivoire'")
        self.assertEqual(ex.literal(["a", "b'c"]), "ARRAY['a', 'b''c']::TEXT[]")

    def test_filas_traen_tipos_y_los_exportes_cuadran_con_los_csv(self):
        lista = json.loads(RUTAS.exporte_json.read_text(encoding="utf-8"))["paises"]
        paises = filas_csv(RUTAS.paises)
        self.assertEqual([f["codigo"] for f in lista], [f["codigo"] for f in paises])
        for fila, f in zip(lista, paises):
            self.assertEqual(list(fila), [k for k, _ in ex.COLUMNAS])
            self.assertEqual(fila["poblacion_millones"], float(f["poblacion_millones"]) if f["poblacion_millones"] else None)
            self.assertIsInstance(fila["excluido_genealogia"], bool)
            self.assertIsInstance(fila["idiomas"], list)
            self.assertLessEqual(fila["nacidos_minimo_millones"], fila["poblacion_historica_acumulada"] + 0.01)
        sql = RUTAS.exporte_sql.read_text(encoding="utf-8")
        self.assertEqual(sql.count("\n  ('"), len(lista))
        self.assertTrue(sql.startswith("-- Generado por") and sql.rstrip().endswith("COMMIT;"))

    def test_la_comparacion_con_postgresql_ve_un_valor_distinto_y_un_pais_que_falta(self):
        esperados = [{"codigo": "AA", "idh": 0.5}, {"codigo": "BB", "idh": None}]
        self.assertEqual(diferencias(esperados, esperados[::-1]), [])
        self.assertEqual(diferencias(esperados, [{"codigo": "AA", "idh": 0.6}]),
                         ["BB: solo está en el JSON", "AA.idh: JSON 0.5, PostgreSQL 0.6"])
