"""Los helpers compartidos de codigo/nucleo/: tabla_md, Avisos y exportables."""
from .apoyo import *  # noqa: F401,F403
import avisos
import md


class TablaMd(unittest.TestCase):
    def test_cabecera_separador_y_filas(self):
        self.assertEqual(md.tabla_md(["A", "B"], [["1", 2], ["x", "y"]]), ["| A | B |", "|---|---|", "| 1 | 2 |", "| x | y |"])

    def test_celda_vacia_y_celda_none(self):
        self.assertEqual(md.tabla_md(["A", "B"], [["", "z"], ["a", None]])[2:], ["|  | z |", "| a | |"])

    def test_sin_filas_con_y_sin_texto_de_vacio(self):
        self.assertEqual(md.tabla_md(["A"], []), ["| A |", "|---|"])
        self.assertEqual(md.tabla_md(["A"], [], vacio="Ninguno."), ["Ninguno."])
        self.assertEqual(len(md.tabla_md(["A"], [["x"]], vacio="Ninguno.")), 3)


class AvisosDeTabla(unittest.TestCase):
    def setUp(self):
        self.errores = []
        self.av = avisos.Avisos("x.csv", self.errores)

    def test_linea_y_general(self):
        self.av.linea(3, "mal")
        self.av.general("peor")
        self.assertEqual(self.errores, ["x.csv línea 3: mal", "x.csv: peor"])

    def test_repetido_avisa_la_segunda_vez(self):
        vistos = set()
        for n in (2, 3):
            self.av.repetido(vistos, "a", n, "repetido a")
        self.assertEqual(self.errores, ["x.csv línea 3: repetido a"])

    def test_orden_y_faltan(self):
        self.av.orden([1, 2, 3], "n")
        self.assertEqual(self.errores, [])
        self.av.orden([2, 1], "n")
        self.av.faltan([("a", "b")] * 7, "pares")
        self.assertEqual(self.errores, ["x.csv: las filas deben ir ordenadas por n",
                                        "x.csv: faltan 7 pares (por ejemplo a/b, a/b, a/b, a/b, a/b)"])
        self.av.faltan([], "pares")
        self.assertEqual(len(self.errores), 2)


class Exportables(unittest.TestCase):
    def test_solo_lo_definido_en_el_modulo(self):
        self.assertIn("tabla_md", md.exportables(vars(md), "md"))
        self.assertNotIn("csv", md.exportables(vars(md), "md"))
