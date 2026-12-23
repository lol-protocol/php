import unittest

from etiquetador.markdown import miles, porcentaje, tabla, tabla_confusiones, tabla_fuentes


class Markdown(unittest.TestCase):
    def test_porcentaje_y_miles(self):
        self.assertEqual(porcentaje(1, 4), 25.0)
        self.assertEqual(porcentaje(3, 0), 0.0)
        self.assertEqual([miles(n) for n in (7, 1234, 1234567)], ["7", "1.234", "1.234.567"])

    def test_tabla(self):
        self.assertEqual(tabla(["A", "B"], [("x", 1), ("y", 2)]), ["| A | B |", "|---|---|", "| x | 1 |", "| y | 2 |"])
        self.assertEqual(tabla(["A"], []), ["| A |", "|---|"])

    def test_confusiones_de_mayor_a_menor_y_con_tope(self):
        confusiones = {("ADJ", "NOUN"): 3, ("ADV", "ADJ"): 5, ("AUX", "VERB"): 3}
        self.assertEqual(tabla_confusiones(confusiones, 2)[2:], ["| ADV | ADJ | 5 |", "| ADJ | NOUN | 3 |"])

    def test_fuentes_por_orden_alfabetico(self):
        filas = tabla_fuentes({"b": (1, 2), "a": (3, 3)})
        self.assertEqual(filas, ["| Fuente | Palabras | Correctas |", "|---|---|---|", "| a | 3 | 100.0 % |", "| b | 2 | 50.0 % |"])


if __name__ == "__main__":
    unittest.main()
