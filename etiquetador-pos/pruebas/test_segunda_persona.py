import unittest

from etiquetador.segunda_persona import generar

CORPUS = [
    (["él", "quiere", "llegar"], ["PRON", "VERB", "VERB"]),
    (["ella", "diría", "que", "llegó"], ["PRON", "VERB", "SCONJ", "VERB"]),
    (["ellos", "comieron", "y", "partió", "a", "romper"], ["PRON", "VERB", "CCONJ", "VERB", "ADP", "VERB"]),
    (["está", "la", "casa"], ["AUX", "DET", "NOUN"]),
    (["las", "casas", "tienes"], ["DET", "NOUN", "VERB"]),
] * 2 + [(["tienes"], ["VERB"])]


class SegundaPersona(unittest.TestCase):
    def test_formas_de_tu(self):
        formas = generar(CORPUS)
        self.assertEqual(formas["quieres"], "VERB")
        self.assertEqual(formas["dirías"], "VERB")
        self.assertEqual(formas["llegaste"], "VERB")
        self.assertEqual(formas["partiste"], "VERB")
        self.assertEqual(formas["estás"], "AUX")

    def test_vosotros_y_voseo(self):
        formas = generar(CORPUS)
        for forma in ("romped", "rompéis", "romperéis", "rompisteis", "rompés", "rompís", "llegái", "llegás"):
            self.assertEqual(formas[forma], "VERB", forma)

    def test_pronombres_y_posesivos(self):
        formas = generar(CORPUS)
        self.assertEqual(formas["vos"], "PRON")
        self.assertEqual(formas["vuestra"], "DET")
        self.assertEqual(formas["vai"], "VERB")

    def test_no_toca_lo_que_el_corpus_ya_trae(self):
        formas = generar(CORPUS)
        self.assertNotIn("tienes", formas)    # 3 veces en el corpus: ya tiene clase propia
        self.assertNotIn("casas", formas)     # no sale de un verbo
        self.assertNotIn("las", formas)


if __name__ == "__main__":
    unittest.main()
