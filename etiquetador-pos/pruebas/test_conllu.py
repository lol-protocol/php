"""El lector de CoNLL-U que comparten el entrenamiento, los informes y Porttinari."""
import tempfile
import unittest
from pathlib import Path

from etiquetador.conllu import bloques, comparar, leer, separar

CONLLU = """# sent_id = 1
# text = Vio a = b del mar.
# comentario suelto
1\tVio\t_\tVERB\t_\t_\t_\t_\t_\t_
2-3\tdel\t_\t_\t_\t_\t_\t_\t_\t_
2\tde\t_\tADP\t_\t_\t_\t_\t_\t_
3\tel\t_\tDET\t_\t_\t_\t_\t_\t_
3.1\tvacío\t_\tX\t_\t_\t_\t_\t_\t_
4\tmar\t_\tNOUN\t_\t_\t_\t_\t_\tSpaceAfter=No


1\tSí\t_\tINTJ\t_\t_\t_\t_\t_\t_"""   # sin línea en blanco al final


class Conllu(unittest.TestCase):
    def setUp(self):
        tmp = tempfile.TemporaryDirectory()
        self.addCleanup(tmp.cleanup)
        self.ruta = Path(tmp.name) / "x.conllu"
        self.ruta.write_text(CONLLU, encoding="utf-8")

    def test_bloques_trae_comentarios_y_todas_las_filas(self):
        (comentarios, filas), (otros, ultima) = bloques(self.ruta)
        self.assertEqual(comentarios, {"sent_id": "1", "text": "Vio a = b del mar."})
        self.assertEqual([f[0] for f in filas], ["1", "2-3", "2", "3", "3.1", "4"])
        self.assertEqual((otros, len(ultima)), ({}, 1))

    def test_leer_agrupa_los_tokens_partidos_y_salta_los_nodos_vacios(self):
        primera, segunda = leer(self.ruta)
        self.assertEqual(primera["tokens"], [("Vio", ["Vio"], True), ("del", ["de", "el"], True), ("mar", ["mar"], False)])
        self.assertEqual(separar(primera), (["Vio", "de", "el", "mar"], ["VERB", "ADP", "DET", "NOUN"]))
        self.assertIsNone(segunda["texto"])

    def test_comparar_empareja_la_verdad_con_lo_que_salio(self):
        [_, (oracion, pares)] = comparar(lambda formas: [("NOUN", "modelo")] * len(formas), leer(self.ruta))
        self.assertEqual(oracion["palabras"], [("Sí", "INTJ")])
        self.assertEqual(pares, [("INTJ", "NOUN")])


if __name__ == "__main__":
    unittest.main()
