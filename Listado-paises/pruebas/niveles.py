"""Pruebas de las reglas de nivel de lengua y los topes de IL (listado/niveles.py)."""
import unittest

from listado.niveles import nivel_por_palabras, prefijo_ip, tope_il


class ReglasDeNivel(unittest.TestCase):
    def test_nivel_por_palabras_en_cada_borde(self):
        casos = [(0, 1), (1, 2), (9_999, 2), (10_000, 3), (99_999, 3), (100_000, 4), (499_999, 4), (500_000, 5)]
        for palabras, nivel in casos:
            self.assertEqual(nivel_por_palabras(palabras), nivel, palabras)

    def test_tope_de_il_segun_la_alfabetizacion(self):
        casos = [(100, 5), (97, 5), (96.9, 4), (90, 4), (89.9, 3), (75, 3), (74.9, 2), (50, 2), (49.9, 1), (0, 1)]
        for alfabetizacion, tope in casos:
            self.assertEqual(tope_il(alfabetizacion), tope, alfabetizacion)

    def test_prefijo_de_ip_solo_si_la_mejor_lengua_supera_a_la_local(self):
        niveles = {"local": 2, "otra": 4, "igual": 2}
        self.assertEqual(prefijo_ip(["local", "otra"], niveles), "IP por otra (mejor recurso listado).")
        self.assertEqual(prefijo_ip(["local", "igual"], niveles), "")
        self.assertEqual(prefijo_ip(["otra", "local"], niveles), "")  # la local ya es la mejor
