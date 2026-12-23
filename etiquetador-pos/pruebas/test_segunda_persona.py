import unittest

from collections import Counter

from etiquetador.segunda_persona import _contar_formas, _etiqueta_verbal, generar, generar_otro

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


class SegundaPersonaOtrosIdiomas(unittest.TestCase):
    def test_portugues(self):
        corpus = [(["ele", "fala", "e", "falou", "falar", "comeu"], ["PRON", "VERB", "CCONJ", "VERB", "VERB", "VERB"])] * 3
        formas = generar_otro("por", corpus)
        for forma in ("falas", "falaste", "comeste", "falais", "falai"):
            self.assertEqual(formas[forma], "VERB", forma)
        self.assertEqual(formas["tu"], "PRON")
        self.assertEqual(formas["teu"], "DET")

    def test_frances(self):
        corpus = [(["il", "parle", "parlait", "parler"], ["PRON", "VERB", "VERB", "VERB"])] * 3
        formas = generar_otro("fra", corpus)
        for forma in ("parles", "parlais", "parlez", "parliez", "parlerez"):
            self.assertEqual(formas[forma], "VERB", forma)
        self.assertEqual(formas["tes"], "DET")

    def test_aleman(self):
        corpus = [(["er", "macht", "machte", "ist"], ["PRON", "VERB", "VERB", "AUX"])] * 3
        formas = generar_otro("deu", corpus)
        self.assertEqual(formas["machst"], "VERB")
        self.assertEqual(formas["machtest"], "VERB")
        self.assertEqual(formas["dich"], "PRON")
        self.assertNotIn("ist", formas)

    def test_no_toca_lo_que_el_corpus_ya_trae(self):
        corpus = [(["du", "machst", "macht"], ["PRON", "VERB", "VERB"])] * 3
        formas = generar_otro("deu", corpus)
        self.assertNotIn("du", formas)
        self.assertNotIn("machst", formas)

    def test_contar_formas_junta_mayusculas_y_cuenta_etiquetas(self):
        cuentas = _contar_formas([(["Está", "esta"], ["AUX", "DET"]), (["está"], ["AUX"])])
        self.assertEqual(cuentas["está"], Counter({"AUX": 2}))
        self.assertEqual(cuentas["esta"], Counter({"DET": 1}))

    def test_etiqueta_verbal_pide_el_60_por_ciento_y_prefiere_aux_solo_si_gana(self):
        self.assertEqual(_etiqueta_verbal(Counter(VERB=3, NOUN=2)), "VERB")
        self.assertIsNone(_etiqueta_verbal(Counter(VERB=2, NOUN=3)))
        self.assertEqual(_etiqueta_verbal(Counter(AUX=3, VERB=1)), "AUX")
        self.assertEqual(_etiqueta_verbal(Counter(AUX=2, VERB=2)), "VERB")
        self.assertIsNone(_etiqueta_verbal(Counter(NOUN=4)))


if __name__ == "__main__":
    unittest.main()
