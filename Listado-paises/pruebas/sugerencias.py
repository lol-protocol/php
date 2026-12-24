"""Pruebas del informe de sugerencias de índices (listado/sugerencias/)."""
import unittest

from listado.sugerencias.desvios import desvios, desvios_por_pais
from listado.sugerencias.informe import sugerencias_md
from listado.sugerencias.modelos import _escala, con_datos
from listado.sugerencias.regresion import ajustar, minimos_cuadrados


class Sugerencias(unittest.TestCase):
    def test_minimos_cuadrados_recupera_coeficientes_exactos(self):
        filas = [(a, b) for a in range(4) for b in range(3)]
        y = [1 + 2 * a - 3 * b for a, b in filas]
        for c, esperado in zip(minimos_cuadrados(filas, y), (1, 2, -3)):
            self.assertAlmostEqual(c, esperado, places=4)

    def test_marca_solo_los_que_se_apartan_y_deja_fuera_a_los_sin_datos(self):
        base = {"emi": None, "idh": None, "net": None, "alf": None, "fh": "", "cpi": None, "eiu": None,
                "cg": "", "cp": ""}
        registros = [{**base, "c": f"P{i}", "n": f"País {i}", "idh": i / 10, "net": 50.0, "il": 1 + i // 2}
                     for i in range(10)]
        registros[3]["il"] = 5  # se aparta del patrón
        registros.append({**base, "c": "SD", "n": "Sin datos", "il": 5})
        variables = [("IDH", _escala("idh")), ("internet", _escala("net", 100))]
        usados = con_datos(registros, variables)
        self.assertNotIn("SD", [d["c"] for d in usados])
        _, _, pred, _ = ajustar(usados, "il", variables)
        self.assertEqual([d["c"] for d, _ in desvios(usados, "il", pred)], ["P3"])

    def test_las_marcas_de_la_vista_son_los_paises_del_informe(self):
        base = {"emi": None, "idh": None, "net": 50.0, "alf": None, "fh": "", "cpi": None, "eiu": None,
                "cg": "", "cp": "", "ig": 3, "io": 3}
        registros = [{**base, "c": f"P{i}", "n": f"País {i}", "idh": i / 10, "il": 1 + i // 2} for i in range(10)]
        registros[3]["il"] = 5
        marcas = desvios_por_pais(registros)
        self.assertEqual(marcas, {"P3": {"il": marcas["P3"]["il"]}})
        informe = sugerencias_md(registros)
        self.assertIn("| País 3 | 5 |", informe)
        for dato in ("Emigrantes", "IDH", "Internet", "Alfabetización", "Libertad", "CPI", "Democracia"):
            self.assertIn(f"| {dato}", informe)  # todos los datos de los modelos, a la vista
