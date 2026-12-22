"""Los ayudantes de validacion_campos.py, solos: números en un rango, valores permitidos y repetidos."""
from .apoyo import *  # noqa: F401,F403
from validacion_campos import _numero_entre, _sin_repetir, _uno_de


class ValidacionCamposTest(unittest.TestCase):
    def setUp(self):
        self.anotados = []

    def error(self, nombre, fila, mensaje):
        self.anotados.append((nombre, fila, mensaje))

    def test_numero_entre_devuelve_el_numero_dentro_del_rango(self):
        self.assertEqual(_numero_entre("t", 2, self.error, "malo", "12.5", 0, 100), 12.5)
        self.assertEqual(self.anotados, [])

    def test_numero_entre_incluye_los_extremos_salvo_que_sea_exclusivo(self):
        self.assertEqual(_numero_entre("t", 2, self.error, "malo", "100", 0, 100), 100)
        self.assertIsNone(_numero_entre("t", 3, self.error, "fuera", "100", 0, 100, exclusivo=True))
        self.assertEqual(self.anotados, [("t", 3, "fuera")])

    def test_numero_entre_rechaza_lo_que_no_es_un_numero_razonable(self):
        for malo in ("", "abc", "nan", "inf", "-1", "101"):
            self.assertIsNone(_numero_entre("t", 2, self.error, "malo", malo, 0, 100), malo)
        self.assertEqual(len(self.anotados), 6)

    def test_uno_de_dice_si_estaba(self):
        self.assertTrue(_uno_de("t", 2, self.error, "sexo", "M", ("M", "F")))
        self.assertFalse(_uno_de("t", 3, self.error, "sexo", "X", ("M", "F")))
        self.assertIn("sexo «X»: debe ser uno de", self.anotados[0][2])

    def test_sin_repetir_anota_la_fila_del_primero(self):
        vistos = {}
        _sin_repetir("t", 2, self.error, "id «a»", vistos, "a")
        _sin_repetir("t", 5, self.error, "id «a»", vistos, "a")
        self.assertEqual(self.anotados, [("t", 5, "id «a» repetido (ya está en la fila 2)")])
        self.assertEqual(vistos, {"a": 2})
