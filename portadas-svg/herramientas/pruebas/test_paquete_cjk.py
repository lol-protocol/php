"""Pruebas de paquete-cjk.py."""

import unittest

from apoyo import cargar


class PaqueteCjk(unittest.TestCase):
    """Los juegos de letras salen de los códecs de Python y no se solapan."""

    @classmethod
    def setUpClass(cls):
        cls.cjk = cargar("paquete-cjk")

    def test_cada_juego_tiene_las_letras_esperadas(self):
        ja, ko, zh = (set(self.cjk.juego(n)) for n in ("ja", "ko", "zh"))
        self.assertIn(ord("あ"), ja)
        self.assertIn(ord("カ"), ja)
        self.assertIn(ord("奥"), ja)
        self.assertEqual(2350, len(ko))
        self.assertIn(ord("한"), ko)
        self.assertIn(ord("们"), zh)

    def test_el_chino_no_repite_lo_del_japones(self):
        self.assertFalse(set(self.cjk.juego("ja")) & set(self.cjk.juego("zh")))

    def test_los_juegos_son_listas_ordenadas_sin_repetidos(self):
        for nombre in ("ja", "ko", "zh"):
            codigos = self.cjk.juego(nombre)
            self.assertEqual(sorted(set(codigos)), codigos)

    def test_un_juego_desconocido_falla(self):
        with self.assertRaises(SystemExit):
            self.cjk.juego("xx")
