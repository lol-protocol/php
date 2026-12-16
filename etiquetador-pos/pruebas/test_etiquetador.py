import json
import subprocess
import sys
import tempfile
import unittest
from pathlib import Path

from etiquetador import Etiquetador
from etiquetador.conllu import leer
from etiquetador.etiquetador import UPOS, a_conllu, a_json
from etiquetador.lexico import cargar as cargar_lexico

CARPETA = Path(__file__).resolve().parents[1]


class Modelo(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.et = Etiquetador.cargar()

    def etiquetas(self, texto):
        return [(p.forma, p.upos) for t in self.et.etiquetar(texto) for p in t.palabras]

    def test_metadatos(self):
        m = self.et.metadatos
        self.assertEqual(m["idioma"], "spa")
        self.assertEqual(m["corpus"], "UD_Spanish-AnCora")
        self.assertEqual(m["licencia_corpus"], "CC BY 4.0")
        self.assertTrue(set(self.et.modelo.etiquetas) <= set(UPOS))

    def test_oracion_sencilla(self):
        self.assertEqual(self.etiquetas("El gobierno anunció ayer una nueva ley."), [
            ("El", "DET"), ("gobierno", "NOUN"), ("anunció", "VERB"), ("ayer", "ADV"),
            ("una", "DET"), ("nueva", "ADJ"), ("ley", "NOUN"), (".", "PUNCT"),
        ])

    def test_contraccion_y_cliticos(self):
        self.assertEqual(self.etiquetas("Volvió del mercado para venderlo."), [
            ("Volvió", "VERB"), ("de", "ADP"), ("el", "DET"), ("mercado", "NOUN"),
            ("para", "ADP"), ("vender", "VERB"), ("lo", "PRON"), (".", "PUNCT"),
        ])

    def test_cada_palabra_tiene_una_upos(self):
        for t in self.et.etiquetar("Los niños, que jugaban en el parque, volvieron a casa a las 8."):
            for p in t.palabras:
                self.assertIn(p.upos, UPOS)
                self.assertIn(p.origen, {"modelo", "diccionario", "lexico-colores"})


class LexicoColores(unittest.TestCase):
    def test_carga_solo_espanol(self):
        lexico = cargar_lexico()
        self.assertEqual(lexico["rosa"], frozenset({"ADJ", "NOUN"}))
        self.assertEqual(lexico["Burdeos"], frozenset({"PROPN"}))
        self.assertNotIn("pink", lexico)

    def test_restringe_las_palabras_de_color(self):
        et = Etiquetador.cargar()
        palabras = [p for t in et.etiquetar("Me gusta el rosa y la falda naranja.") for p in t.palabras]
        colores = {p.forma: p for p in palabras if p.forma in ("rosa", "naranja")}
        for p in colores.values():
            self.assertEqual(p.origen, "lexico-colores")
            self.assertIn(p.upos, {"ADJ", "NOUN"})

    def test_nombre_con_mayuscula_no_se_restringe(self):
        et = Etiquetador.cargar()
        rosa = [p for t in et.etiquetar("Ayer vino Rosa.") for p in t.palabras if p.forma == "Rosa"][0]
        self.assertNotEqual(rosa.origen, "lexico-colores")

    def test_sin_lexico(self):
        et = Etiquetador.cargar(usar_lexico=False)
        self.assertEqual(et.lexico, {})


class Salidas(unittest.TestCase):
    TEXTO = "Del cielo cayó una rosa. Llegó."

    @classmethod
    def setUpClass(cls):
        cls.et = Etiquetador.cargar()
        cls.oraciones = cls.et.oraciones(cls.TEXTO)

    def test_json_con_posiciones(self):
        datos = a_json(self.oraciones)
        self.assertEqual(len(datos), 2)
        primero = datos[0][0]
        self.assertEqual(primero["texto"], "Del")
        self.assertEqual(self.TEXTO[primero["inicio"]:primero["fin"]], "Del")
        self.assertEqual([p["forma"] for p in primero["palabras"]], ["De", "el"])

    def test_conllu_se_lee_de_vuelta(self):
        with tempfile.TemporaryDirectory() as tmp:
            ruta = Path(tmp) / "salida.conllu"
            ruta.write_text(a_conllu(self.oraciones, self.TEXTO), encoding="utf-8")
            leidas = leer(ruta)
        self.assertEqual(len(leidas), 2)
        self.assertEqual(leidas[0]["texto"], "Del cielo cayó una rosa.")
        self.assertEqual(leidas[0]["tokens"][0], ("Del", ["De", "el"], True))
        self.assertEqual([e for _, e in leidas[1]["palabras"]], ["VERB", "PUNCT"])

    def test_linea_de_comandos(self):
        salida = subprocess.run(
            [sys.executable, "etiquetar.py", "--formato", "json", "La casa azul."],
            cwd=CARPETA, check=True, capture_output=True, text=True,
        ).stdout
        datos = json.loads(salida)
        self.assertEqual([t["texto"] for t in datos[0]], ["La", "casa", "azul", "."])
        tabla = subprocess.run(
            [sys.executable, "etiquetar.py"], input="Hola.", cwd=CARPETA, check=True, capture_output=True, text=True,
        ).stdout
        self.assertEqual(tabla.splitlines()[-1].split("\t")[:2], [".", "PUNCT"])


if __name__ == "__main__":
    unittest.main()
