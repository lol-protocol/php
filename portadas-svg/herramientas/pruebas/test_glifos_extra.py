"""Pruebas de glifos-extra.py."""

import json
import tempfile
import unittest
from pathlib import Path

from apoyo import cargar, fuente_minima


class GlifosExtra(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.modulo = cargar("glifos-extra")

    def test_nucleo_quita_signos_de_los_extremos(self):
        self.assertEqual("palabra", self.modulo.nucleo("«palabra»."))
        self.assertEqual("a-b", self.modulo.nucleo("(a-b)"))
        self.assertEqual("", self.modulo.nucleo("..."))

    def test_letras_de_lee_csv_y_json(self):
        with tempfile.TemporaryDirectory() as carpeta:
            csv_ruta = Path(carpeta) / "libros.csv"
            csv_ruta.write_text("id,titulo\nuno,Ñandú\n", encoding="utf-8-sig")
            self.assertIn("Ñandú", self.modulo.letras_de(csv_ruta))
            self.assertIn("uno Ñandú", self.modulo.letras_de(csv_ruta), "las celdas se separan con un espacio")
            json_ruta = Path(carpeta) / "libro.json"
            json_ruta.write_text('{"titulo": "Ωmega"}', encoding="utf-8")
            self.assertIn("Ωmega", self.modulo.letras_de(json_ruta))

    def test_cubiertas_incluye_las_letras_latinas_del_proyecto(self):
        cubiertas = self.modulo.cubiertas()
        self.assertIn(ord("a"), cubiertas)
        self.assertIn(ord("ñ"), cubiertas)

    def test_formas_compone_una_palabra_con_harfbuzz(self):
        fuente = fuente_minima()
        formas, sin_forma = self.modulo.formas(fuente, ["AB", "AZ"])
        self.assertEqual(["AZ"], sin_forma, "«Z» no está en la fuente")
        avance, rtl, piezas = formas["AB"]
        self.assertEqual(1300, avance)
        self.assertEqual(0, rtl)
        self.assertEqual([0, 600], [pieza[0] for pieza in piezas])


if __name__ == "__main__":
    unittest.main()
