"""La plausibilidad de las edades de muerte sobre los datos reales, y la normalización de términos."""
from .apoyo import *  # noqa: F401,F403


class PlausibilidadTest(unittest.TestCase):
    """Estadística de edades de muerte y supervivencia, por país y década (modelada)."""

    FUNCIONES = ("probabilidad_de_llegar_a", "supervivientes_esperados", "fraccion_de_muertes_antes_de",
                 "edad_de_muerte_percentil", "edades_de_muerte_comunes")

    @classmethod
    def setUpClass(cls):
        cls.muestra = [f for f in comun.filas_csv("esperanza_vida")
                       if f["sexo"] == "T" and f["edad"] == "5" and f["fuente"] == preparar_constantes.FUENTE_E5][::13]

    def test_el_contrato_ninguna_funcion_recibe_una_persona(self):
        # Solo país, año, sexo y edades o cantidades: nunca una ficha, un nombre, un apellido ni un origen.
        for nombre in self.FUNCIONES:
            parametros = set(inspect.signature(getattr(consultas, nombre)).parameters)
            self.assertLessEqual(parametros, consultas.PARAMETROS_PERMITIDOS, nombre)

    def test_llegar_a_los_5_es_la_supervivencia_guardada(self):
        self.assertGreater(len(self.muestra), 200)
        for f in self.muestra:
            anio = int(f["desde"]) + 3
            self.assertAlmostEqual(consultas.probabilidad_de_llegar_a(f["codigo"], anio, 5), float(f["supervivencia_hasta_edad"]), delta=6e-4, msg=f)

    def test_la_probabilidad_de_llegar_baja_con_la_edad_y_empieza_en_uno(self):
        for codigo, anio in (("SE", 1805), ("CL", 1895), ("JP", 1985), ("NG", 1955)):
            valores = [consultas.probabilidad_de_llegar_a(codigo, anio, e) for e in (0, 1, 5, 15, 40, 70, 90, 110)]
            self.assertEqual(valores[0], 1.0)
            self.assertTrue(all(a >= b for a, b in zip(valores, valores[1:])), (codigo, valores))

    def test_los_percentiles_estan_en_orden_y_dentro_de_0_a_110(self):
        for f in self.muestra[::6]:
            anio = int(f["desde"]) + 3
            comunes = consultas.edades_de_muerte_comunes(f["codigo"], anio)
            self.assertEqual(list(comunes), ["p10", "p25", "p50", "p75", "p90"])
            valores = list(comunes.values())
            self.assertEqual(valores, sorted(valores), f)
            self.assertTrue(0 <= valores[0] and valores[-1] <= 110, f)

    def test_percentil_y_fraccion_son_inversas(self):
        for codigo, anio, desde in (("SE", 1805, 0), ("CL", 1895, 15), ("ES", 1955, 40), ("JP", 1985, 0)):
            for p in (0.1, 0.5, 0.9):
                edad = consultas.edad_de_muerte_percentil(codigo, anio, p, desde)
                self.assertAlmostEqual(consultas.fraccion_de_muertes_antes_de(codigo, anio, edad, desde), p, places=9, msg=(codigo, anio, desde, p))

    def test_la_fraccion_respeta_la_edad_de_partida(self):
        self.assertEqual(consultas.fraccion_de_muertes_antes_de("SE", 1805, 15, 15), 0.0)
        self.assertGreater(consultas.fraccion_de_muertes_antes_de("SE", 1805, 110), 0.999)
        # De quien llegaba a los 15 moría antes de los 40 una fracción distinta de la de todos los nacidos.
        self.assertNotAlmostEqual(consultas.fraccion_de_muertes_antes_de("SE", 1805, 40, 15), consultas.fraccion_de_muertes_antes_de("SE", 1805, 40, 0), places=3)

    def test_antes_de_los_15_moria_mucha_gente_en_1805_y_poca_en_1995(self):
        antes = consultas.fraccion_de_muertes_antes_de("SE", 1805, 15)
        despues = consultas.fraccion_de_muertes_antes_de("SE", 1995, 15)
        self.assertGreater(antes, 0.3)
        self.assertLess(despues, 0.02)

    def test_supervivientes_esperados_es_lineal_en_los_nacidos(self):
        uno = consultas.supervivientes_esperados("SE", 1805, 1, 5)
        self.assertAlmostEqual(consultas.supervivientes_esperados("SE", 1805, 6, 5), 6 * uno, places=12)
        self.assertEqual(consultas.supervivientes_esperados("SE", 1805, 0, 5), 0)
        self.assertAlmostEqual(uno, consultas.probabilidad_de_llegar_a("SE", 1805, 5), places=12)

    def test_la_esperanza_por_trapecios_cuadra_con_la_guardada(self):
        edades = modelo.EDADES
        for codigo, anio in (("SE", 1805), ("CL", 1895), ("JP", 1985), ("NG", 1955)):
            l = [consultas.probabilidad_de_llegar_a(codigo, anio, e) for e in edades]
            area = sum((edades[i + 1] - edades[i]) * (l[i] + l[i + 1]) / 2 for i in range(len(edades) - 1))
            self.assertAlmostEqual(area, consultas.esperanza_restante(codigo, anio, 0), delta=0.5, msg=(codigo, anio))

    def test_las_mujeres_mueren_mas_tarde_que_los_hombres_casi_siempre(self):
        mas, total = 0, 0
        mujeres = [f for f in comun.filas_csv("esperanza_vida") if f["sexo"] == "F" and f["edad"] == "5" and int(f["desde"]) >= 1950]
        for f in mujeres[::6]:
            anio = int(f["desde"]) + 3
            m = consultas.edad_de_muerte_percentil(f["codigo"], anio, 0.5, 15, "M")
            w = consultas.edad_de_muerte_percentil(f["codigo"], anio, 0.5, 15, "F")
            if m is not None and w is not None:
                total += 1
                mas += w >= m
        self.assertGreater(total, 100)
        self.assertGreater(mas / total, 0.95)

    def test_sin_datos_es_none_no_un_error(self):
        for codigo, anio in (("GB", 1545), ("R:Europa", 1775), ("XX", 1900), ("SE", 1799), ("SE", 2010)):
            self.assertIsNone(consultas.probabilidad_de_llegar_a(codigo, anio, 5), (codigo, anio))
            self.assertIsNone(consultas.edades_de_muerte_comunes(codigo, anio), (codigo, anio))
        self.assertIsNone(consultas.probabilidad_de_llegar_a("SE", 1805, 5, "F"))   # mujeres, solo desde 1950

    def test_entradas_invalidas(self):
        for llamada in (lambda: consultas.probabilidad_de_llegar_a("SE", 1805, 111), lambda: consultas.probabilidad_de_llegar_a("SE", 1805, -1),
                        lambda: consultas.probabilidad_de_llegar_a("SE", 1805, 5, "X"), lambda: consultas.edad_de_muerte_percentil("SE", 1805, 0),
                        lambda: consultas.edad_de_muerte_percentil("SE", 1805, 1), lambda: consultas.supervivientes_esperados("SE", 1805, -1, 5),
                        lambda: consultas.fraccion_de_muertes_antes_de("SE", 1805, 10, 20)):
            with self.assertRaises(ValueError):
                llamada()


class NormalizarTest(unittest.TestCase):
    def test_normalizar(self):
        self.assertEqual(textos.normalizar("  Schlagfluß "), "schlagfluss")
        self.assertEqual(textos.normalizar("CÓLERA   morbo"), "colera morbo")
        self.assertEqual(textos.normalizar("اَلسُّلّ"), textos.normalizar("السل"))
