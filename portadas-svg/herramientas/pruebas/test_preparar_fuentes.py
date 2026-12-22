"""Pruebas de preparar-fuentes.py."""

import unittest

from apoyo import cargar, fuente_minima


class PrepararFuentes(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.modulo = cargar("preparar-fuentes")

    def test_rangos_agrupa_los_codigos_seguidos(self):
        self.assertEqual("U+20-7E,U+A0", self.modulo.rangos([0xA0] + list(range(0x20, 0x7F))))
        self.assertEqual("U+41", self.modulo.rangos([0x41]))
        self.assertEqual("U+41,U+43", self.modulo.rangos([0x43, 0x41]))

    def test_contornos_da_avance_y_trazado_en_milesimas_de_em(self):
        fuente = fuente_minima()
        resultado = self.modulo.contornos(fuente, [0x41, 0x42, 0x5A], fuente.getBestCmap(), 1000)
        self.assertEqual({"65", "66"}, set(resultado), "una letra que la fuente no tiene no sale")
        self.assertEqual(600, resultado["65"][0])
        self.assertEqual(700, resultado["66"][0])
        # La y va hacia abajo: el cuadrado de «A» (alto 500) sube a -500.
        self.assertIn("-500", resultado["65"][1])
        self.assertTrue(resultado["65"][1].startswith("M50 0"))

    def test_contornos_escala_otras_unidades_por_em(self):
        fuente = fuente_minima()
        # Si la fuente midiera 2000 unidades por em, los avances se reducen a la mitad.
        resultado = self.modulo.contornos(fuente, [0x41], fuente.getBestCmap(), 2000)
        self.assertEqual(300, resultado["65"][0])
