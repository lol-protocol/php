#!/usr/bin/env python3
"""Pruebas de manifiesto/descripcion.py: la descripción que sale del comentario de cabecera de un archivo.

Uso, desde cualquier carpeta del repositorio:
  python3 .github/scripts/pruebas-manifiesto.py
"""
import os
import sys
import unittest

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from manifiesto import descripcion  # noqa: E402


class DescripcionTest(unittest.TestCase):
    def test_un_docstring_de_una_linea_pierde_las_comillas_de_cierre(self):
        for texto in ('"""Una línea."""\n', "'''Una línea.'''\n", '#!/usr/bin/env python3\n"""Una línea."""  # noqa\n'):
            self.assertEqual('Una línea.', descripcion.de(texto, 'Python'), texto)

    def test_un_docstring_de_varias_lineas_da_la_primera(self):
        self.assertEqual('Primera.', descripcion.de('"""Primera.\n\nSegunda.\n"""\n', 'Python'))
        self.assertEqual('En la de abajo.', descripcion.de('"""\nEn la de abajo.\n"""\n', 'Python'))

    def test_las_comillas_dentro_de_la_frase_se_conservan(self):
        self.assertEqual('Dice "hola" y ya.', descripcion.de('"""Dice "hola" y ya."""\n', 'Python'))


if __name__ == '__main__':
    unittest.main()
