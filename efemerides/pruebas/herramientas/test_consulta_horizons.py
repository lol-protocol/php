"""Pruebas sin red de herramientas/consulta_horizons.py: cómo lee la tabla que devuelve Horizons.

    python3 -I -m unittest discover -s pruebas/herramientas -p 'test_*.py'
"""
import sys
import unittest
from pathlib import Path

sys.path.append(str(Path(__file__).resolve().parent.parent.parent / "herramientas"))
from consulta_horizons import filas_de, numeros  # noqa: E402


class ConsultaHorizons(unittest.TestCase):
    def test_numeros_salta_la_fecha_las_marcas_y_lo_vacio(self):
        self.assertEqual(numeros(" 2460310.5, *, m, 12.5, -0.8,,"), [12.5, -0.8])

    def test_filas_de_lee_solo_lo_que_hay_entre_las_marcas(self):
        texto = "cabecera, 1.0\n$$SOE\n 2000-Jan-01, , 10.0,\n 2000-Jan-02, , 11.0,\n$$EOE\npie, 2.0"
        self.assertEqual(filas_de(texto, "sol"), [[10.0], [11.0]])

    def test_sin_tabla_sale_con_lo_que_dijo_horizons(self):
        with self.assertRaises(SystemExit) as error:
            filas_de("No ephemeris for target", "marte")
        self.assertEqual(str(error.exception), "marte: No ephemeris for target")


if __name__ == "__main__":
    unittest.main()
