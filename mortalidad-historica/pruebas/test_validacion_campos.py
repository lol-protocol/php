"""Los ayudantes de validacion_campos.py, solos: números en un rango, valores permitidos y repetidos."""
from .apoyo import *  # noqa: F401,F403
from validacion_base import _filas
from validacion_campos import _numero_entre, _sin_repetir, _uno_de


class ValidacionCamposTest(unittest.TestCase):
    def setUp(self):
        self.errores = validacion_base.Errores()
        self.aviso = self.errores.en("t", 2)

    @property
    def anotados(self):
        return self.errores.lista

    def test_numero_entre_devuelve_el_numero_dentro_del_rango(self):
        self.assertEqual(_numero_entre(self.aviso, "malo", "12.5", 0, 100), 12.5)
        self.assertEqual(self.anotados, [])

    def test_numero_entre_incluye_los_extremos_salvo_que_sea_exclusivo(self):
        self.assertEqual(_numero_entre(self.aviso, "malo", "100", 0, 100), 100)
        self.assertIsNone(_numero_entre(self.errores.en("t", 3), "fuera", "100", 0, 100, exclusivo=True))
        self.assertEqual(self.anotados, ["t.csv fila 3: fuera"])

    def test_numero_entre_rechaza_lo_que_no_es_un_numero_razonable(self):
        for malo in ("", "abc", "nan", "inf", "-1", "101"):
            self.assertIsNone(_numero_entre(self.aviso, "malo", malo, 0, 100), malo)
        self.assertEqual(len(self.anotados), 6)

    def test_uno_de_dice_si_estaba(self):
        self.assertTrue(_uno_de(self.aviso, "sexo", "M", ("M", "F")))
        self.assertFalse(_uno_de(self.aviso, "sexo", "X", ("M", "F")))
        self.assertIn("t.csv fila 2: sexo «X»: debe ser uno de", self.anotados[0])

    def test_sin_repetir_anota_la_fila_del_primero(self):
        vistos = {}
        _sin_repetir(self.aviso, 2, "id «a»", vistos, "a")
        _sin_repetir(self.errores.en("t", 5), 5, "id «a»", vistos, "a")
        self.assertEqual(self.anotados, ["t.csv fila 5: id «a» repetido (ya está en la fila 2)"])
        self.assertEqual(vistos, {"a": 2})

    def test_filas_cuenta_desde_la_dos_y_ata_cada_aviso_a_su_fila(self):
        for i, f, aviso in _filas("t", [{"x": 1}, {"x": 2}], self.errores):
            aviso(f"x={f['x']}")
        self.assertEqual(self.anotados, ["t.csv fila 2: x=1", "t.csv fila 3: x=2"])
