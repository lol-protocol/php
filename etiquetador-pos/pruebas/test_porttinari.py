import tempfile
import unittest
from pathlib import Path

from etiquetador import porttinari

CONLLU = """# sent_id = 1
1	Ele	ele	PRON	_	_	0	root	_	_
2	saiu	sair	VERB	_	VerbForm=Fin	0	root	_	_
3	para	para	ADP	_	_	4	mark	_	_
4	ver	ver	VERB	_	VerbForm=Inf	2	advcl	_	_
5	onde	onde	ADV	_	_	6	advmod	_	_
6	estava	estar	AUX	_	_	2	ccomp	_	_
7	quando	quando	SCONJ	_	_	8	mark	_	_
8	chegou	chegar	VERB	_	_	2	advcl	_	_
9	para	para	ADP	_	_	10	case	_	_
10	casa	casa	NOUN	_	_	8	obl	_	_
11	com	com	ADP	_	_	12	case	_	_
12	milhões	milhão	NOUN	_	_	8	obl	_	_

"""


class Porttinari(unittest.TestCase):
    def setUp(self):
        self.tmp = tempfile.TemporaryDirectory()
        self.ruta = Path(self.tmp.name) / "x.conllu"
        self.ruta.write_text(CONLLU, encoding="utf-8")

    def tearDown(self):
        self.tmp.cleanup()

    def test_a_bosque(self):
        [(palabras, etiquetas)] = porttinari.a_bosque(self.ruta)
        self.assertEqual(palabras[2], "para")
        self.assertEqual(etiquetas, ["PRON", "VERB", "SCONJ", "VERB", "PRON", "AUX", "SCONJ",
                                     "VERB", "ADP", "NOUN", "ADP", "NUM"])

    def test_equivale(self):
        [o] = porttinari.leer(self.ruta)
        self.assertTrue(porttinari.equivale(o, 2, "SCONJ"))     # «para» ante infinitivo
        self.assertFalse(porttinari.equivale(o, 8, "SCONJ"))    # «para casa»: no
        self.assertTrue(porttinari.equivale(o, 4, "PRON"))      # onde
        self.assertTrue(porttinari.equivale(o, 6, "ADV"))       # quando
        self.assertTrue(porttinari.equivale(o, 11, "NUM"))      # milhões
        self.assertFalse(porttinari.equivale(o, 0, "DET"))


if __name__ == "__main__":
    unittest.main()
