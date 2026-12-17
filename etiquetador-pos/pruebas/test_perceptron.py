import unittest

from etiquetador.perceptron import RASGOS_AMPLIADOS, Perceptron, es_puntuacion, normalizar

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


class RasgosAmpliados(unittest.TestCase):
    def entrenado(self, clases_extra=None):
        p = Perceptron(RASGOS_AMPLIADOS)
        corpus = CORPUS + [(["a", "la", "casa", "."], ["ADP", "DET", "NOUN", "PUNCT"])] * 5
        p.entrenar(corpus, vueltas=4, clases_extra=clases_extra)
        return p

    def test_sin_ampliados_se_guarda_como_antes(self):
        p = Perceptron()
        p.entrenar(CORPUS, vueltas=4)
        self.assertEqual(set(p.a_dict()), {"etiquetas", "diccionario", "pesos"})

    def test_guardar_y_cargar(self):
        p = self.entrenado({"comes": "VERB"})
        q = Perceptron.de_dict(p.a_dict())
        self.assertEqual(q.ampliados, RASGOS_AMPLIADOS)
        self.assertEqual(q.clases["comes"], "VERB")
        frase = ["«", "el", "perro", "comes", "—"]
        self.assertEqual(q.etiquetar(frase), p.etiquetar(frase))

    def test_signos_nuevos_son_puntuacion(self):
        self.assertTrue(es_puntuacion("«") and es_puntuacion("—") and es_puntuacion("...."))
        self.assertFalse(es_puntuacion("a.") or es_puntuacion("") or es_puntuacion("x"))
        p = self.entrenado()
        etiquetas = p.etiquetar(["«", "el", "gato", "come", "»", "...."])
        self.assertEqual([e for e, _ in etiquetas], ["PUNCT", "DET", "NOUN", "VERB", "PUNCT", "PUNCT"])

    def test_inicio_tras_signos_de_apertura(self):
        p = self.entrenado()
        _, inicio = p.preparar(["«", "¿", "Vas", "a", "venir", "?"])
        self.assertEqual(inicio, [True, True, True, False, False, False])
        _, inicio = Perceptron().preparar(["«", "Vas"])
        self.assertEqual(inicio, [True, False])

    def test_ortografia_antigua(self):
        p = self.entrenado()
        norm, _ = p.preparar(["á", "la", "cása", "rója"])
        self.assertEqual(norm, ["a", "la", "casa", "roja"])
        self.assertEqual(p.etiquetar(["á", "la", "casa"])[0][0], "ADP")

    def test_rasgo_desconocido(self):
        with self.assertRaises(ValueError):
            Perceptron(["inventado"])


if __name__ == "__main__":
    unittest.main()
