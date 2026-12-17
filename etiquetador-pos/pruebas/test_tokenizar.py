import unittest

from etiquetador.tokenizar import Tokenizador, sin_tilde


class Tokens(unittest.TestCase):
    def setUp(self):
        self.t = Tokenizador(verbos={"hacer", "diciendo", "dar", "reír"})

    def formas(self, texto):
        return [f for f, *_ in self.t.tokens(texto)]

    def test_puntuacion_aparte(self):
        self.assertEqual(self.formas("¿Vienes, «hoy»?"), ["¿", "Vienes", ",", "«", "hoy", "»", "?"])

    def test_numeros_enteros(self):
        self.assertEqual(self.formas("Pagó 10.000 y 3,5 % a las 10:30."), ["Pagó", "10.000", "y", "3,5", "%", "a", "las", "10:30", "."])

    def test_abreviaturas_e_iniciales(self):
        self.assertEqual(self.formas("El Sr. Pérez y J. Smith viven en EE.UU. ahora."),
                         ["El", "Sr.", "Pérez", "y", "J.", "Smith", "viven", "en", "EE.UU.", "ahora", "."])

    def test_punto_final_va_aparte(self):
        self.assertEqual(self.formas("Fin."), ["Fin", "."])
        self.assertEqual(self.formas("Y así..."), ["Y", "así", "..."])

    def test_guion_dentro_de_palabra(self):
        self.assertEqual(self.formas("acuerdo franco-alemán"), ["acuerdo", "franco-alemán"])

    def test_posiciones_y_espacios(self):
        texto = "Hola, mundo."
        tokens = self.t.tokens(texto)
        for forma, inicio, fin, _ in tokens:
            self.assertEqual(texto[inicio:fin], forma)
        self.assertEqual([e for *_, e in tokens], [False, True, False, False])


class Partir(unittest.TestCase):
    def setUp(self):
        self.t = Tokenizador(contracciones={"hacerlo": ["hacer", "lo"]}, verbos={"hacer", "diciendo", "dar", "reír"})

    def test_del_y_al_con_mayusculas(self):
        self.assertEqual(self.t.partir("del"), ["de", "el"])
        self.assertEqual(self.t.partir("Al"), ["A", "el"])
        self.assertEqual(self.t.partir("DEL"), ["DE", "EL"])

    def test_cliticos_por_regla(self):
        self.assertEqual(self.t.partir("diciéndole"), ["diciendo", "le"])
        self.assertEqual(self.t.partir("dárselo"), ["dar", "se", "lo"])
        self.assertEqual(self.t.partir("reírse"), ["reír", "se"])
        self.assertEqual(self.t.partir("Hacerlo"), ["Hacer", "lo"])

    def test_no_parte_lo_que_no_es_verbo(self):
        for palabra in ("perla", "Carla", "orla", "pelo", "dímelo", "mesa"):
            self.assertEqual(self.t.partir(palabra), [palabra])

    def test_sin_tilde(self):
        self.assertEqual(sin_tilde("diciéndole pingüino año"), "diciendole pingüino año")


class Oraciones(unittest.TestCase):
    def test_parte_en_fin_de_oracion(self):
        t = Tokenizador()
        oraciones = t.oraciones("Llegó. ¿Y tú? «Bien.» Fin")
        self.assertEqual([[f for f, *_ in o] for o in oraciones],
                         [["Llegó", "."], ["¿", "Y", "tú", "?"], ["«", "Bien", ".", "»"], ["Fin"]])

    def test_abreviatura_no_corta(self):
        t = Tokenizador()
        self.assertEqual(len(t.oraciones("Habló con el Sr. García ayer.")), 1)


if __name__ == "__main__":
    unittest.main()
