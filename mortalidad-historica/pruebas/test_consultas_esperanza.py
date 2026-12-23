"""Las consultas de esperanza de vida y el perfil del modelo."""
from .apoyo import *  # noqa: F401,F403


class ConsultasEsperanzaTest(unittest.TestCase):
    def test_cualquier_anio_de_la_decada_da_lo_mismo(self):
        self.assertEqual(consultas.esperanza_restante("SE", 1900), consultas.esperanza_restante("SE", 1909))
        self.assertNotEqual(consultas.esperanza_restante("SE", 1899), consultas.esperanza_restante("SE", 1900))

    def test_a_los_5_queda_mas_que_al_nacer_menos_5(self):
        e0 = consultas.esperanza_restante("CL", 1895, 0)
        e5 = consultas.esperanza_restante("CL", 1895, 5)
        self.assertGreater(e5 + 5, e0)

    def test_supervivencia(self):
        s = consultas.supervivencia("CL", 1895)
        self.assertTrue(0 < s < 1)
        self.assertEqual(consultas.supervivencia("CL", 1895, 0), None)  # al nacer no se guarda

    def test_por_sexo(self):
        mujeres = consultas.esperanza_restante("ES", 1985, 0, "F")
        hombres = consultas.esperanza_restante("ES", 1985, 0, "M")
        self.assertGreater(mujeres, hombres)

    def test_sin_dato_devuelve_none_no_inventa(self):
        self.assertIsNone(consultas.esperanza_restante("XX", 1900))       # país sin serie
        self.assertIsNone(consultas.esperanza_restante("CL", 1799))       # antes de 1800
        self.assertIsNone(consultas.esperanza_restante("CL", 2010))       # después de 2009
        self.assertIsNone(consultas.esperanza_restante("CL", 1900, 20))   # edad que no está
        self.assertIsNone(consultas.esperanza_restante("CL", 1900, 5, "F"))  # 5 años solo para ambos sexos
        self.assertIsNone(consultas.esperanza_restante("CL", 1900, 0, "F"))  # por sexo desde 1950

    def test_sexo_invalido(self):
        with self.assertRaises(ValueError):
            consultas.esperanza_restante("CL", 1900, 0, "X")
        with self.assertRaises(ValueError):
            consultas.banda_esperanza("CL", 1900, 0, "X")

    def test_banda_contiene_a_la_cifra(self):
        for codigo, anio, edad, sexo in (("SE", 1805, 0, "T"), ("SE", 1805, 15, "T"), ("SE", 1955, 60, "F"),
                                         ("GB", 1545, 0, "T"), ("JP", 1985, 5, "M")):
            bajo, alto = consultas.banda_esperanza(codigo, anio, edad, sexo)
            self.assertLessEqual(bajo, consultas.esperanza_restante(codigo, anio, edad, sexo))
            self.assertGreaterEqual(alto, consultas.esperanza_restante(codigo, anio, edad, sexo))

    def test_la_banda_es_mas_ancha_antes_de_1950(self):
        ancho = lambda anio: -(lambda b: b[0] - b[1])(consultas.banda_esperanza("SE", anio))
        self.assertGreater(ancho(1805), ancho(1905))
        self.assertGreater(ancho(1905), ancho(1955))

    def test_banda_sin_dato_es_none(self):
        self.assertIsNone(consultas.banda_esperanza("XX", 1900))
        self.assertIsNone(consultas.banda_esperanza("SE", 1805, 20))

    def test_reino_unido_antes_de_1800(self):
        self.assertAlmostEqual(consultas.esperanza_restante("GB", 1545), 36.4, places=1)
        self.assertIsNone(consultas.esperanza_restante("GB", 1545, 5))   # antes de 1800 solo al nacer
        self.assertIsNone(consultas.esperanza_restante("ES", 1545))      # España no tiene serie tan atrás

    def test_mujeres_y_hombres_a_los_15_desde_1950(self):
        self.assertIsNotNone(consultas.esperanza_restante("SE", 1955, 15, "F"))
        self.assertGreater(consultas.esperanza_restante("SE", 1955, 15, "F"), consultas.esperanza_restante("SE", 1955, 15, "M"))
        self.assertIsNone(consultas.esperanza_restante("SE", 1905, 15, "F"))


class PerfilDelModeloTest(unittest.TestCase):
    def test_interpolacion_y_su_inversa(self):
        lx, _ = modelo_ajuste.perfil(100.0, 55.0)
        for edad in (0, 0.5, 1, 3, 5, 17, 42.5, 80, 110):
            s = modelo_lectura.supervivencia_en(lx, edad)
            if 0 < s <= 1 and edad < 100:
                self.assertAlmostEqual(modelo_lectura.edad_de_supervivencia(lx, s), edad, places=6, msg=edad)

    def test_limites(self):
        lx, _ = modelo_ajuste.perfil(100.0, 55.0)
        self.assertEqual(modelo_lectura.supervivencia_en(lx, 0), 1.0)
        with self.assertRaises(ValueError):
            modelo_lectura.supervivencia_en(lx, 111)
        with self.assertRaises(ValueError):
            modelo_lectura.edad_de_supervivencia(lx, 0)
        self.assertEqual(modelo_lectura.edad_de_supervivencia(lx, 1.0), 0.0)
        self.assertIsNone(modelo_ajuste.perfil(0.0, 55.0))
        self.assertIsNone(modelo_ajuste.perfil(400.0, 90.0))
