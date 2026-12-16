import hashlib
import tempfile
import unittest
from pathlib import Path

import descargar_corpus
import entrenar
from etiquetador.conllu import leer

CONLLU = """# sent_id = 1
# text = Volvió del mercado para venderlo.
1\tVolvió\tvolver\tVERB\t_\t_\t0\troot\t_\t_
2-3\tdel\t_\t_\t_\t_\t_\t_\t_\t_
2\tde\tde\tADP\t_\t_\t4\tcase\t_\t_
3\tel\tel\tDET\t_\t_\t4\tdet\t_\t_
4\tmercado\tmercado\tNOUN\t_\t_\t1\tobl\t_\t_
5\tpara\tpara\tADP\t_\t_\t6\tmark\t_\t_
6-7\tvenderlo\t_\t_\t_\t_\t_\t_\t_\tSpaceAfter=No
6\tvender\tvender\tVERB\t_\t_\t1\tadvcl\t_\t_
7\tlo\tél\tPRON\t_\t_\t6\tobj\t_\t_
8\t.\t.\tPUNCT\t_\t_\t1\tpunct\t_\t_

"""


class Corpus(unittest.TestCase):
    def test_manifiesto_tiene_los_tres_archivos(self):
        self.assertEqual(set(descargar_corpus.esperados()), set(descargar_corpus.ARCHIVOS))

    def test_comprobar_detecta_cambios(self):
        with tempfile.TemporaryDirectory() as tmp:
            tmp = Path(tmp)
            lineas = []
            for nombre in descargar_corpus.ARCHIVOS:
                (tmp / nombre).write_text(CONLLU, encoding="utf-8")
                lineas.append(f"{hashlib.sha256(CONLLU.encode()).hexdigest()}  {nombre}")
            manifiesto = tmp / "fuentes.sha256"
            manifiesto.write_text("# prueba\n" + "\n".join(lineas) + "\n", encoding="utf-8")
            self.assertEqual(descargar_corpus.comprobar(tmp, manifiesto), [])
            (tmp / descargar_corpus.ARCHIVOS[0]).write_text(CONLLU + "\n", encoding="utf-8")
            self.assertEqual(len(descargar_corpus.comprobar(tmp, manifiesto)), 1)
            (tmp / descargar_corpus.ARCHIVOS[1]).unlink()
            self.assertEqual(len(descargar_corpus.comprobar(tmp, manifiesto)), 2)

    def test_leer_conllu_y_datos_del_tokenizador(self):
        with tempfile.TemporaryDirectory() as tmp:
            ruta = Path(tmp) / "x.conllu"
            ruta.write_text(CONLLU, encoding="utf-8")
            oraciones = leer(ruta)
        o = oraciones[0]
        self.assertEqual(o["texto"], "Volvió del mercado para venderlo.")
        self.assertEqual(len(o["palabras"]), 8)
        self.assertEqual(o["tokens"][1], ("del", ["de", "el"], True))
        self.assertEqual(o["tokens"][4], ("venderlo", ["vender", "lo"], False))
        contracciones, verbos = entrenar.datos_tokenizador(oraciones)
        self.assertEqual(contracciones, {"del": ["de", "el"], "venderlo": ["vender", "lo"]})
        self.assertEqual(verbos, ["vender"])

    def test_modelo_serializado_es_estable(self):
        datos = {"b": 1, "a": [1, 2]}
        self.assertEqual(entrenar.serializar(datos), entrenar.serializar(dict(reversed(list(datos.items())))))


if __name__ == "__main__":
    unittest.main()
