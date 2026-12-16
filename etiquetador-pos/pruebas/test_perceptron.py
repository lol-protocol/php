import unittest

from etiquetador.perceptron import Perceptron, normalizar

CORPUS = [
    (["el", "gato", "come"], ["DET", "NOUN", "VERB"]),
    (["la", "casa", "es", "roja"], ["DET", "NOUN", "AUX", "ADJ"]),
    (["un", "perro", "come", "carne"], ["DET", "NOUN", "VERB", "NOUN"]),
    (["la", "gata", "duerme"], ["DET", "NOUN", "VERB"]),
] * 5


class PerceptronPruebas(unittest.TestCase):
    def entrenado(self):
        p = Perceptron()
        p.entrenar(CORPUS, vueltas=4)
        return p

    def test_aprende_el_corpus(self):
        p = self.entrenado()
        for palabras, etiquetas in CORPUS[:4]:
            self.assertEqual([e for e, _ in p.etiquetar(palabras)], etiquetas)

    def test_determinista(self):
        self.assertEqual(self.entrenado().a_dict(), self.entrenado().a_dict())

    def test_pesos_enteros(self):
        for pesos in self.entrenado().pesos.values():
            self.assertTrue(all(isinstance(v, int) for v in pesos.values()))

    def test_guardar_y_cargar(self):
        p = self.entrenado()
        q = Perceptron.de_dict(p.a_dict())
        self.assertEqual(q.etiquetar(["el", "perro", "duerme"]), p.etiquetar(["el", "perro", "duerme"]))

    def test_restriccion_elige_dentro(self):
        p = self.entrenado()
        etiqueta, origen = p.etiquetar(["la", "roja"], {1: frozenset({"ADJ", "VERB"})})[1]
        self.assertIn(etiqueta, {"ADJ", "VERB"})
        self.assertEqual(origen, "lexico-colores")

    def test_normalizar(self):
        self.assertEqual(normalizar("Casa"), "casa")
        self.assertEqual(normalizar("1990"), "!AÑO")
        self.assertEqual(normalizar("15"), "!DIGITOS")
        self.assertEqual(normalizar("3,5"), "!NUMERO")


if __name__ == "__main__":
    unittest.main()
