"""Los ayudantes de md.py, que arman el Markdown generado."""
from .apoyo import *  # noqa: F401,F403
import md


class MdTest(unittest.TestCase):
    def test_documento_termina_en_un_solo_salto_de_linea(self):
        self.assertEqual(md.documento(["a", "", "b"]), "a\n\nb\n")

    def test_cabecera_trae_titulo_marca_y_linea_en_blanco(self):
        self.assertEqual(md.cabecera("Título"), ["# Título", "", comun.ENCABEZADO_GENERADO, ""])

    def test_tabla_arma_encabezado_separador_y_filas(self):
        self.assertEqual(md.tabla(["A", "B"], [["x", 1], ["y", None]]),
                         ["| A | B |", "|---|---|", "| x | 1 |", "| y | None |"])

    def test_tabla_sin_filas_es_solo_el_encabezado(self):
        self.assertEqual(md.tabla(["A"], []), ["| A |", "|---|"])

    def test_con_espacios_separa_los_miles(self):
        self.assertEqual([md.con_espacios(n) for n in (7, 1000, "1234567")], ["7", "1 000", "1 234 567"])
