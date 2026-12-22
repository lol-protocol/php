"""modelo_lectura: la supervivencia y su inversa, en los bordes."""
from .apoyo import *  # noqa: F401,F403


class LecturaDelPerfilTest(unittest.TestCase):
    PERFIL = modelo_ajuste.perfil(50, 65.0, "T")[0]

    def test_la_supervivencia_nace_en_uno_y_no_sube(self):
        self.assertEqual(modelo_lectura.supervivencia_en(self.PERFIL, 0), 1.0)
        anterior = 1.0
        for edad in range(0, modelo_lectura.EDAD_MAXIMA + 1):
            actual = modelo_lectura.supervivencia_en(self.PERFIL, edad)
            self.assertLessEqual(actual, anterior, edad)
            anterior = actual

    def test_una_edad_fuera_de_rango_es_un_error(self):
        for edad in (-1, modelo_lectura.EDAD_MAXIMA + 1):
            with self.assertRaises(ValueError):
                modelo_lectura.supervivencia_en(self.PERFIL, edad)

    def test_la_inversa_devuelve_la_edad_y_acota_en_110(self):
        for edad in (5, 40, 70):
            objetivo = modelo_lectura.supervivencia_en(self.PERFIL, edad)
            self.assertAlmostEqual(modelo_lectura.edad_de_supervivencia(self.PERFIL, objetivo), edad, places=6)

    def test_la_inversa_si_el_modelo_no_baja_tanto_devuelve_110(self):
        sin_muertes = [1.0] * len(modelo.EDADES)
        self.assertEqual(modelo_lectura.edad_de_supervivencia(sin_muertes, 0.5), float(modelo_lectura.EDAD_MAXIMA))

    def test_la_inversa_con_un_tramo_plano_devuelve_donde_empieza(self):
        plano = [0.5] * len(modelo.EDADES)
        self.assertEqual(modelo_lectura.edad_de_supervivencia(plano, 0.5), float(modelo.EDADES[0]))

    def test_la_inversa_pide_una_proporcion_entre_cero_y_uno(self):
        for objetivo in (0, -0.1, 1.5):
            with self.assertRaises(ValueError):
                modelo_lectura.edad_de_supervivencia(self.PERFIL, objetivo)
