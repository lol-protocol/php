import json
import subprocess
import sys
import tempfile
import unittest
from pathlib import Path

import descargar_corpus
import entrenar
from etiquetador import Etiquetador
from etiquetador.conllu import leer
from etiquetador.etiquetador import UPOS, ruta_modelo_de
from etiquetador.idiomas import IDIOMAS, idioma
from etiquetador.tokenizar import Tokenizador

CARPETA = Path(__file__).resolve().parents[1]


class Registro(unittest.TestCase):
    def test_codigos_y_licencias(self):
        self.assertEqual(list(IDIOMAS)[0], "spa")
        for codigo, i in IDIOMAS.items():
            self.assertEqual(codigo, i.codigo)
            self.assertEqual(len(codigo), 3, "ISO 639-3")
            # solo licencias que dejan usar el modelo en un producto comercial
            self.assertIn(i.licencia, {"CC BY 4.0", "CC BY-SA 4.0"})
            self.assertNotIn("NC", i.licencia)
            self.assertTrue(i.repositorio.startswith("https://github.com/UniversalDependencies/UD_"))
            self.assertEqual(len(i.commit), 40)
            self.assertIn(i.lexico, {"", "es", "en"})

    def test_idioma_desconocido(self):
        with self.assertRaises(ValueError):
            idioma("ara")

    def test_treebanks_extra(self):
        """Los de ficción: misma regla de licencias, fijados y en el manifiesto; solo test o train+test."""
        sumas = descargar_corpus.esperados(archivos=None)
        nombres = [t.corpus for i in IDIOMAS.values() for t in i.extra]
        self.assertEqual(len(nombres), len(set(nombres)))
        self.assertEqual(sorted(nombres), ["UD_English-LittlePrince", "UD_Portuguese-Alienista", "UD_Portuguese-PPrincipe"])
        for i in IDIOMAS.values():
            for t in i.extra:
                self.assertIn(t.licencia, {"CC BY 4.0", "CC BY-SA 4.0"})
                self.assertEqual(len(t.commit), 40)
                self.assertIn("test", t.partes)
                self.assertEqual(t.entrenar, "train" in t.partes)
                self.assertIn(t.convenciones, {"", "porttinari"})
                for archivo in t.archivos:
                    self.assertIn(archivo, sumas)

    def test_cada_idioma_tiene_modelo_informe_y_sumas(self):
        sumas = descargar_corpus.esperados(archivos=None)
        for i in IDIOMAS.values():
            self.assertTrue(ruta_modelo_de(i.codigo).is_file(), i.modelo)
            self.assertTrue((CARPETA / i.informe).is_file(), i.informe)
            self.assertEqual(set(descargar_corpus.esperados(archivos=i.archivos)), set(i.archivos))
            for archivo in i.archivos:
                self.assertIn(archivo, sumas)

    def test_idiomas_md_lista_cada_idioma(self):
        texto = (CARPETA / "idiomas.md").read_text(encoding="utf-8")
        for i in IDIOMAS.values():
            self.assertIn(f"`{i.codigo}`", texto)
            self.assertIn(i.corpus, texto)
            self.assertIn(i.licencia, texto)


class Modelos(unittest.TestCase):
    ORACIONES = {
        "eng": ("The children played in the park.",
                ["DET", "NOUN", "VERB", "ADP", "DET", "NOUN", "PUNCT"]),
        "fra": ("Les enfants jouent dans le parc.",
                ["DET", "NOUN", "VERB", "ADP", "DET", "NOUN", "PUNCT"]),
        "por": ("As crianças brincam no parque.",
                ["DET", "NOUN", "VERB", "ADP", "DET", "NOUN", "PUNCT"]),
        "deu": ("Die Kinder spielen im Park.",
                ["DET", "NOUN", "VERB", "ADP", "DET", "NOUN", "PUNCT"]),
    }

    def test_metadatos_coinciden_con_el_registro(self):
        for i in IDIOMAS.values():
            m = Etiquetador.cargar(idioma=i.codigo, usar_lexico=False).metadatos
            self.assertEqual(m["idioma"], i.codigo)
            self.assertEqual(m["corpus"], i.corpus)
            self.assertEqual(m["version_corpus"], i.version)
            self.assertEqual(m["commit_corpus"], i.commit)
            self.assertEqual(m["licencia_corpus"], i.licencia)
            extra = [t.corpus for t in i.extra if t.entrenar]
            self.assertEqual([e["corpus"] for e in m.get("train_extra", [])], extra)
            for t in i.extra:
                if t.entrenar:
                    self.assertIn(t.cita, m["atribucion"])

    def test_una_oracion_por_idioma(self):
        for codigo, (texto, esperado) in self.ORACIONES.items():
            with self.subTest(idioma=codigo):
                et = Etiquetador.cargar(idioma=codigo)
                obtenido = [p.upos for t in et.etiquetar(texto) for p in t.palabras]
                self.assertEqual(obtenido, esperado)
                self.assertTrue(set(et.modelo.etiquetas) <= set(UPOS))

    def test_contracciones_del_corpus(self):
        casos = {
            "fra": ("du", ["du"], ["de", "le"]),
            "por": ("no", ["no"], ["em", "o"]),
            "deu": ("zum", ["zum"], ["zu", "dem"]),
            "eng": ("don't", ["don't"], ["do", "n't"]),
        }
        for codigo, (token, _, partes) in casos.items():
            et = Etiquetador.cargar(idioma=codigo, usar_lexico=False)
            self.assertEqual([p.forma for t in et.etiquetar(token) for p in t.palabras], partes)

    def test_el_lexico_de_colores_solo_en_espanol_e_ingles(self):
        self.assertIn("rosa", Etiquetador.cargar(idioma="spa").lexico)
        self.assertIn("pink", Etiquetador.cargar(idioma="eng").lexico)
        self.assertNotIn("rosa", Etiquetador.cargar(idioma="eng").lexico)
        for codigo in ("fra", "por", "deu"):
            self.assertEqual(Etiquetador.cargar(idioma=codigo).lexico, {})

    def test_sin_idioma_sigue_siendo_espanol(self):
        self.assertEqual(Etiquetador.cargar().metadatos["idioma"], "spa")


class TokenizadorOtrosIdiomas(unittest.TestCase):
    def formas(self, codigo, texto, abreviaturas=()):
        t = Tokenizador({}, [], IDIOMAS[codigo], abreviaturas)
        return [f for f, *_ in t.tokens(texto)]

    def test_elision_en_frances(self):
        self.assertEqual(self.formas("fra", "L'homme qu'il voit aujourd'hui."),
                         ["L'", "homme", "qu'", "il", "voit", "aujourd'hui", "."])

    def test_posiciones_de_la_elision(self):
        t = Tokenizador({}, [], IDIOMAS["fra"])
        texto = "d’abord"
        for forma, inicio, fin, _ in t.tokens(texto):
            self.assertEqual(texto[inicio:fin], forma)

    def test_sufijos_con_apostrofo_en_ingles(self):
        t = Tokenizador({}, [], IDIOMAS["eng"])
        self.assertEqual(t.partir("Bush's"), ["Bush", "'s"])
        self.assertEqual(t.partir("shouldn’t"), ["should", "n’t"])
        self.assertEqual(t.partir("house"), ["house"])

    def test_guiones_y_signos_repetidos(self):
        self.assertEqual(self.formas("eng", "``al-Qaeda'' -- wow!!! :-)"),
                         ["``", "al", "-", "Qaeda", "''", "--", "wow", "!!!", ":-)"])
        self.assertEqual(self.formas("fra", "franco-allemand"), ["franco-allemand"])

    def test_inversion_en_frances(self):
        self.assertEqual(self.formas("fra", "Ne ferait-il pas mieux? A-t-il dit: allez-vous-en!"),
                         ["Ne", "ferait", "-il", "pas", "mieux", "?", "A", "-t-il", "dit", ":", "allez", "-vous", "-en", "!"])
        self.assertEqual(self.formas("fra", "Qu'est-ce qu'un rendez-vous? Celle-ci, peut-être."),
                         ["Qu'", "est", "-ce", "qu'", "un", "rendez-vous", "?", "Celle-ci", ",", "peut-être", "."])
        t = Tokenizador({}, [], IDIOMAS["fra"])
        texto = "Croit-il qu'on les lui ait volés?"
        for forma, inicio, fin, _ in t.tokens(texto):
            self.assertEqual(texto[inicio:fin], forma)
        self.assertEqual(self.formas("por", "disse-lhe"), ["disse-lhe"])   # solo en francés

    def test_abreviaturas_aprendidas(self):
        self.assertEqual(self.formas("eng", "Mr. Smith left.", {"mr."}), ["Mr.", "Smith", "left", "."])
        self.assertEqual(self.formas("eng", "Mr. Smith left."), ["Mr", ".", "Smith", "left", "."])

    def test_el_espanol_no_cambia(self):
        t = Tokenizador(verbos={"hacer"})
        self.assertEqual([f for f, *_ in t.tokens("¡Ya!!! :-)")], ["¡", "Ya", "!", "!", "!", ":", "-", ")"])
        self.assertEqual(t.partir("hacerlo"), ["hacer", "lo"])
        self.assertEqual(Tokenizador({}, [], IDIOMAS["fra"]).partir("hacerlo"), ["hacerlo"])

    def test_signos_repetidos_cierran_la_oracion(self):
        t = Tokenizador({}, [], IDIOMAS["eng"])
        self.assertEqual(len(t.oraciones("Great!!! See you.")), 2)


class EntrenarOtroIdioma(unittest.TestCase):
    CONLLU = """# text = Il parle du livre et des enfants. M. Dupont rit.
1\tIl\til\tPRON\t_\t_\t2\tnsubj\t_\t_
2\tparle\tparler\tVERB\t_\t_\t0\troot\t_\t_
3-4\tdu\t_\t_\t_\t_\t_\t_\t_\t_
3\tde\tde\tADP\t_\t_\t5\tcase\t_\t_
4\tle\tle\tDET\t_\t_\t5\tdet\t_\t_
5\tlivre\tlivre\tNOUN\t_\t_\t2\tobl\t_\t_
6\tet\tet\tCCONJ\t_\t_\t7\tcc\t_\t_
7\tdes\tun\tDET\t_\t_\t8\tdet\t_\t_
8\tenfants\tenfant\tNOUN\t_\t_\t5\tconj\t_\t_
9\t.\t.\tPUNCT\t_\t_\t2\tpunct\t_\t_
10\tM.\tM.\tNOUN\t_\t_\t11\tnsubj\t_\t_
11\tDupont\tDupont\tPROPN\t_\t_\t12\tflat\t_\t_
12\trit\trire\tVERB\t_\t_\t2\tparataxis\t_\t_

"""

    def test_solo_las_contracciones_de_la_mayoria(self):
        with tempfile.TemporaryDirectory() as tmp:
            ruta = Path(tmp) / "x.conllu"
            ruta.write_text(self.CONLLU, encoding="utf-8")
            oraciones = leer(ruta)
        contracciones, abreviaturas = entrenar.datos_tokenizador_otro_idioma(oraciones)
        self.assertEqual(contracciones, {"du": ["de", "le"]})  # «des» va entero aquí
        self.assertEqual(abreviaturas, ["m."])


class Manifiesto(unittest.TestCase):
    def test_escribir_manifiesto_solo_cambia_un_idioma(self):
        with tempfile.TemporaryDirectory() as tmp:
            tmp = Path(tmp)
            manifiesto = tmp / "fuentes.sha256"
            manifiesto.write_text(descargar_corpus.MANIFIESTO.read_text(encoding="utf-8"), encoding="utf-8")
            eng = IDIOMAS["eng"]
            for nombre in eng.archivos:
                (tmp / nombre).write_text("x", encoding="utf-8")
            cambiados = set(eng.archivos)
            for t in eng.extra:
                carpeta = descargar_corpus.carpeta_extra(tmp, t)
                carpeta.mkdir()
                for nombre in t.archivos:
                    (carpeta / nombre).write_text("y", encoding="utf-8")
                cambiados |= set(t.archivos)
            descargar_corpus.escribir_manifiesto(tmp, eng, manifiesto)
            self.assertEqual(descargar_corpus.comprobar_idioma(tmp, eng, manifiesto), [])
            antes = descargar_corpus.esperados(archivos=None)
            despues = descargar_corpus.esperados(manifiesto, archivos=None)
            self.assertEqual(set(antes), set(despues))
            for nombre in antes:
                if nombre not in cambiados:
                    self.assertEqual(antes[nombre], despues[nombre])
            self.assertTrue(manifiesto.read_text(encoding="utf-8").startswith("# Corpus de cada idioma"))

    def test_falta_un_archivo_en_el_manifiesto(self):
        with tempfile.TemporaryDirectory() as tmp:
            manifiesto = Path(tmp) / "fuentes.sha256"
            manifiesto.write_text("# vacío\n", encoding="utf-8")
            errores = descargar_corpus.comprobar(tmp, manifiesto, IDIOMAS["deu"].archivos)
            self.assertEqual(len(errores), 3)


class LineaDeComandos(unittest.TestCase):
    def test_idioma(self):
        salida = subprocess.run(
            [sys.executable, "etiquetar.py", "--idioma", "deu", "--formato", "json", "Wir gehen zum Park."],
            cwd=CARPETA, check=True, capture_output=True, text=True,
        ).stdout
        palabras = [p["forma"] for t in json.loads(salida)[0] for p in t["palabras"]]
        self.assertEqual(palabras, ["Wir", "gehen", "zu", "dem", "Park", "."])

    def test_idioma_desconocido(self):
        r = subprocess.run([sys.executable, "etiquetar.py", "--idioma", "ara", "x"],
                           cwd=CARPETA, capture_output=True, text=True)
        self.assertNotEqual(r.returncode, 0)


if __name__ == "__main__":
    unittest.main()
