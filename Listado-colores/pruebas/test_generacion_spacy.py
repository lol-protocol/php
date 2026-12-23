"""Los patrones de spaCy y el ejemplo de uso."""
from .apoyo import *  # noqa: F401,F403


def setUpModule():
    preparar_base()


class ArchivosGeneradosSpacy(unittest.TestCase):
    def test_patrones_de_spacy(self):
        gazetteer = [linea.split("\t") for linea in
                     (BASE["carpeta"] / "exportes" / "gazetteer.tsv").read_text(encoding="utf-8").splitlines()[1:]]
        conceptos_validos = {f["nombre_ingles"] for f in REAL["anotada"]} | set(gt.CONCEPTOS)
        archivos = sorted(p.name for p in (BASE["carpeta"] / "exportes" / "spacy").iterdir())
        self.assertEqual(archivos, sorted(f"{c}.jsonl" for c, _ in gt.IDIOMAS))
        for codigo, _ in gt.IDIOMAS:
            with self.subTest(codigo):
                texto = (BASE["carpeta"] / "exportes" / "spacy" / f"{codigo}.jsonl").read_text(encoding="utf-8")
                self.assertTrue(texto.endswith("\n"))
                patrones = [json.loads(linea) for linea in texto.splitlines()]
                self.assertTrue(all(list(p) == ["label", "pattern", "id"] for p in patrones))
                self.assertEqual({p["label"] for p in patrones}, {"COLOR"})
                formas = [p["pattern"] for p in patrones]
                self.assertEqual(len(formas), len(set(formas)), "un patrón por forma")
                esperadas = {}
                for forma, idioma, _, _, concepto, *_ in gazetteer:
                    if idioma == codigo:
                        esperadas.setdefault(forma, set()).add(concepto)
                self.assertEqual(formas, list(esperadas), "las formas del gazetteer, en su orden")
                for p in patrones:
                    ids = p["id"].split(";")
                    self.assertEqual(ids, sorted(esperadas[p["pattern"]]), p)
                    self.assertLessEqual(set(ids), conceptos_validos, p)

    def test_patrones_de_spacy_con_formas_de_varios_conceptos(self):
        por_forma = {json.loads(l)["pattern"]: json.loads(l)["id"] for l in
                     (BASE["carpeta"] / "exportes" / "spacy" / "es.jsonl").read_text(encoding="utf-8").splitlines()}
        self.assertEqual(por_forma["verde lima"], "lime;limegreen")  # separados por «;» y en orden alfabético
        self.assertEqual(por_forma["azul claro"], "lightblue")
        self.assertEqual(por_forma["blancas"], "white", "las flexiones también")
        en = {json.loads(l)["pattern"]: json.loads(l)["id"] for l in
              (BASE["carpeta"] / "exportes" / "spacy" / "en.jsonl").read_text(encoding="utf-8").splitlines()}
        self.assertEqual((en["alice blue"], en["alice-blue"], en["aliceblue"]), ("aliceblue",) * 3)

    @unittest.skipUnless(importlib.util.find_spec("spacy"), "spaCy no está instalado")
    def test_los_patrones_cargan_en_spacy_y_reconocen_las_formas(self):
        import spacy  # noqa: PLC0415  (opcional: solo si está instalado)
        for codigo, texto, esperado in (("en", "She wore a light blue dress.", [("light blue", "lightblue")]),
                                        ("es", "Una bufanda verde lima.", [("verde lima", "lime;limegreen")]),
                                        ("zh", "她穿着一条浅蓝色的裙子。", [("浅蓝色", "lightblue")])):
            with self.subTest(codigo):
                nlp = spacy.blank(codigo)
                ruler = nlp.add_pipe("entity_ruler", config={"phrase_matcher_attr": "LOWER"})
                ruler.from_disk(BASE["carpeta"] / "exportes" / "spacy" / f"{codigo}.jsonl")
                self.assertEqual([(e.text, e.ent_id_) for e in nlp(texto).ents], esperado)

    def test_el_ejemplo_de_spacy_se_rechaza_sin_idioma_o_sin_spacy(self):
        ejemplo = importlib.util.module_from_spec(importlib.util.spec_from_file_location("usar_con_spacy", AQUI / "usar_con_spacy.py"))
        ejemplo.__spec__.loader.exec_module(ejemplo)
        for argumentos in ([], ["es"], ["zz", "texto"], ["es", "a", "b"]):
            with self.subTest(argumentos), contextlib.redirect_stderr(io.StringIO()):
                self.assertEqual(ejemplo.main(argumentos), 2)
        error = io.StringIO()
        with mock.patch.dict(sys.modules, {"spacy": None}), contextlib.redirect_stderr(error):
            self.assertEqual(ejemplo.main(["es", "Una bufanda verde lima."]), 2)
        self.assertIn("pip install spacy", error.getvalue())

    @unittest.skipUnless(importlib.util.find_spec("spacy"), "spaCy no está instalado")
    def test_el_ejemplo_de_spacy_reconoce_los_colores_de_los_archivos_guardados(self):
        ejemplo = importlib.util.module_from_spec(importlib.util.spec_from_file_location("usar_con_spacy", AQUI / "usar_con_spacy.py"))
        ejemplo.__spec__.loader.exec_module(ejemplo)
        for codigo, texto, esperado in (("en", "She wore a light blue dress.", [("light blue", "lightblue", 11, 21)]),
                                        ("es", "Una bufanda verde lima.", [("verde lima", "lime;limegreen", 12, 22)]),
                                        ("ja", "青い 空", [("青い", "blue", 0, 2)])):  # ja: sin tokenizador propio, usa el multilingüe
            with self.subTest(codigo):
                self.assertEqual(ejemplo.colores(codigo, texto), esperado)
        salida = io.StringIO()
        with contextlib.redirect_stdout(salida):
            self.assertEqual(ejemplo.main(["en", "She wore a light blue dress."]), 0)
        self.assertEqual(salida.getvalue(), "light blue\tlightblue\t11-21\n")
