"""Pruebas de la geometría del mapa (listado/mapa/geometria.py)."""
import unittest

from listado.mapa.geometria import area, centro, simplificar


class Geometria(unittest.TestCase):
    def test_area_de_un_cuadrado_y_de_un_triangulo_sin_importar_el_sentido(self):
        cuadrado = [(0, 0), (4, 0), (4, 4), (0, 4)]
        self.assertEqual(area(cuadrado), 16)
        self.assertEqual(area(cuadrado[::-1]), 16)
        self.assertEqual(area([(0, 0), (4, 0), (0, 3)]), 6)

    def test_centro_es_el_de_la_caja_que_encierra_el_anillo(self):
        self.assertEqual(centro([(0, 0), (4, 0), (4, 2), (0, 2)]), (2, 1))

    def test_simplificar_quita_los_puntos_casi_alineados_y_conserva_los_extremos(self):
        recta = [(0, 0), (1, 0.01), (2, -0.01), (3, 0)]
        self.assertEqual(simplificar(recta, 0.1), [(0, 0), (3, 0)])
        esquina = [(0, 0), (5, 5), (10, 0)]
        self.assertEqual(simplificar(esquina, 0.1), esquina)
        self.assertEqual(simplificar([(0, 0), (1, 1)], 0.1), [(0, 0), (1, 1)])
