"""La normalización de términos sobre el glosario real."""
from .apoyo import *  # noqa: F401,F403


class NormalizarTest(unittest.TestCase):
    def test_normalizar(self):
        self.assertEqual(textos.normalizar("  Schlagfluß "), "schlagfluss")
        self.assertEqual(textos.normalizar("CÓLERA   morbo"), "colera morbo")
        self.assertEqual(textos.normalizar("اَلسُّلّ"), textos.normalizar("السل"))
