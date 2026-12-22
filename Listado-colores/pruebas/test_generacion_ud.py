"""Los exportes en Universal Dependencies: rasgos, léxico y ejemplos CoNLL-U."""
from .apoyo import *  # noqa: F401,F403


def setUpModule():
    preparar_base()


def exportes_orden(idioma):
    return [c for c, _ in gt.IDIOMAS].index(idioma)


class ArchivosGeneradosUd(unittest.TestCase):
    def test_feats_ud(self):
        for rasgos, esperado in (("Gender=Fem;Number=Sing", "Gender=Fem|Number=Sing"),
                                 ("Number=Plur;Animacy=Anim", "Animacy=Anim|Number=Plur"),  # orden alfabético
                                 ("Number=Plur", "Number=Plur"), ("", "_"), ("Terminacion=-e", "_"),
                                 ("Gender=Fem;Terminacion=-e", "_"), ("region=GB", "_")):
            self.assertEqual(exportes._feats_ud(rasgos), esperado, rasgos)

    def test_lexico_ud(self):
        lineas = (BASE["carpeta"] / "exportes" / "lexico-ud.tsv").read_text(encoding="utf-8").splitlines()
        self.assertEqual(lineas[0].split("\t"), exportes.COLUMNAS_LEXICO_UD)
        filas = [linea.split("\t") for linea in lineas[1:]]
        self.assertTrue(all(len(f) == 6 for f in filas))
        self.assertEqual(len(filas), len(set(map(tuple, filas))), "sin filas repetidas")
        self.assertEqual({f[4] for f in filas}, {"en", "es"})
        self.assertLessEqual({f[2] for f in filas}, set(categorias.UPOS))
        # Cada fila de categorias.csv sale con su categoría (los nombres propios con su mayúscula inicial).
        for c in REAL["categorias"]:
            forma = c["ocurrencia"] if c["categoria"] == "PROPN" else c["forma"]
            self.assertIn([forma, forma, c["categoria"], "_", c["idioma"], c["concepto"]], filas)
        for forma, lema, upos, feats, idioma, concepto in filas:
            if upos == "PROPN":
                self.assertTrue(forma[0].isupper(), forma)
            if feats != "_":
                pares = feats.split("|")
                self.assertEqual(pares, sorted(pares), "FEATS en orden alfabético")
                self.assertLessEqual({p.split("=")[0] for p in pares}, exportes.RASGOS_UD)
        # Las flexiones del léxico salen solo como ADJ, con sus rasgos de UD.
        self.assertIn(["blancas", "blanco", "ADJ", "Gender=Fem|Number=Plur", "es", "white"], filas)
        self.assertNotIn(["blancas", "blanco", "NOUN", "Gender=Fem|Number=Plur", "es", "white"], filas)
        # Y las formas flexionadas de las frases de ejemplo, con su lema.
        self.assertIn(["blacked", "black", "VERB", "_", "en", "black"], filas)
        self.assertIn(["khakis", "khaki", "NOUN", "_", "en", "khaki"], filas)
        self.assertEqual(len([f for f in filas if f[0] == "lima"]), 3)
        orden = [(exportes_orden(f[4]), f[0].casefold(), f[0]) for f in filas]
        self.assertEqual(orden, sorted(orden), "ordenado por idioma y forma")

    def test_lexico_ud_con_una_ocurrencia_en_mayuscula_de_frase(self):
        # «Blacked» al empezar la frase es la misma forma que «blacked»; un nombre propio sí conserva la mayúscula.
        categoria = {"idioma": "en", "concepto": "black", "forma": "black", "categoria": "VERB", "ocurrencia": "Blacked", "ejemplo": "Blacked out."}
        propio = {"idioma": "en", "concepto": "peru", "forma": "peru", "categoria": "PROPN", "ocurrencia": "Peru", "ejemplo": "Peru."}
        texto = exportes.lexico_ud({"idiomas": [("en", "Inglés")], "lexico": [], "categorias": [categoria, propio]})
        self.assertEqual(texto.splitlines()[1:], ["black\tblack\tVERB\t_\ten\tblack", "blacked\tblack\tVERB\t_\ten\tblack",
                                                   "Peru\tPeru\tPROPN\t_\ten\tperu"])

    def test_ejemplos_conllu(self):
        texto = conllu_real()
        self.assertTrue(texto.endswith("\n\n") and not texto.endswith("\n\n\n"), "cada frase termina en una línea vacía")
        bloques = texto.rstrip("\n").split("\n\n")
        self.assertEqual(len(bloques), len(REAL["categorias"]))
        ids = []
        for bloque, fila in zip(bloques, REAL["categorias"]):
            lineas = bloque.split("\n")
            self.assertEqual(lineas[0], f"# sent_id = {fila['idioma']}-{fila['concepto']}-{fila['categoria']}")
            self.assertEqual(lineas[1], f"# text = {fila['ejemplo']}")
            ids.append(lineas[0])
            fichas = [linea.split("\t") for linea in lineas[2:]]
            self.assertTrue(all(len(f) == 10 for f in fichas), bloque)
            self.assertEqual([f[0] for f in fichas], [str(n) for n in range(1, len(fichas) + 1)])
            # Las fichas, con su SpaceAfter, reconstruyen la frase.
            rehecha = "".join(f[1] + ("" if f[9] == "SpaceAfter=No" else " ") for f in fichas).rstrip()
            self.assertEqual(rehecha, fila["ejemplo"])
            anotadas = [f for f in fichas if f[3] != "_"]
            self.assertEqual(len(anotadas), 1, bloque)
            lema = fila["ocurrencia"] if fila["categoria"] == "PROPN" else fila["forma"]
            self.assertEqual(anotadas[0][1:4], [fila["ocurrencia"], lema, fila["categoria"]])
            self.assertTrue(all(f[2] == "_" and f[4:9] == ["_"] * 5 for f in fichas if f[3] == "_"))
        self.assertEqual(len(ids), len(set(ids)), "sent_id únicos")

    def test_ejemplos_conllu_pega_los_signos(self):
        datos = {"categorias": [{"idioma": "en", "concepto": "aqua", "forma": "aqua", "categoria": "ADJ",
                                 "ocurrencia": "aqua", "ejemplo": "It is aqua, really!"}]}
        self.assertEqual(exportes.ejemplos_conllu(datos).splitlines(), [
            "# sent_id = en-aqua-ADJ", "# text = It is aqua, really!",
            "1\tIt\t_\t_\t_\t_\t_\t_\t_\t_", "2\tis\t_\t_\t_\t_\t_\t_\t_\t_",
            "3\taqua\taqua\tADJ\t_\t_\t_\t_\t_\tSpaceAfter=No", "4\t,\t_\t_\t_\t_\t_\t_\t_\t_",
            "5\treally\t_\t_\t_\t_\t_\t_\t_\tSpaceAfter=No", "6\t!\t_\t_\t_\t_\t_\t_\t_\t_", ""])
