"""Los exportes colores.jsonl y gazetteer (TSV y por categorías)."""
from .apoyo import *  # noqa: F401,F403


def setUpModule():
    preparar_base()


class ArchivosGeneradosGazetteer(unittest.TestCase):
    def test_colores_jsonl(self):
        lineas = (BASE["carpeta"] / "exportes" / "colores.jsonl").read_text(encoding="utf-8").splitlines()
        objetos = [json.loads(linea) for linea in lineas]
        self.assertEqual([o["id"] for o in objetos], [f["nombre_ingles"] for f in REAL["anotada"]])
        self.assertEqual({tuple(sorted(o)) for o in objetos}, {("alias", "categorias", "culturales", "evidencia", "forma_con_guion_en",
                                                                 "forma_natural_en", "hex", "id", "lexico", "nombres",
                                                                 "rgb", "significados")})
        alice = objetos[0]
        self.assertEqual(alice["rgb"], [240, 248, 255])
        self.assertEqual(alice["forma_con_guion_en"], "alice-blue")
        self.assertEqual(list(alice["nombres"]), [c for c, _ in gt.IDIOMAS])
        self.assertEqual(alice["nombres"]["en"], "alice blue")
        gris = next(o for o in objetos if o["id"] == "gray")
        self.assertEqual(gris["alias"], [{"id": "grey", "tipo": "ortografia"}])
        self.assertIn("es", gris["lexico"])
        lima = next(o for o in objetos if o["id"] == "lime")
        self.assertEqual({c: [x["categoria"] for x in lista] for c, lista in lima["categorias"].items()},
                         {"en": ["ADJ", "NOUN", "VERB"], "es": ["ADJ", "NOUN", "VERB"]})
        self.assertEqual(lima["categorias"]["es"][2], {"forma": "lima", "categoria": "VERB", "ocurrencia": "lima",
                                                       "ejemplo": "Ella lima las uñas antes de pintarlas."})
        self.assertEqual(next(o for o in objetos if o["id"] == "aliceblue")["categorias"], {})
        css = {f["nombre_ingles"] for f in REAL["anotada"]}
        propios = sum(1 for f in REAL["categorias"] if f["concepto"] in css)
        entradas = sum(len(lista) for o in objetos for lista in o["categorias"].values())
        self.assertGreaterEqual(entradas, propios)
        self.assertNotIn("lilac", [o["id"] for o in objetos], "los conceptos que no son CSS no entran")
        grey = next(o for o in objetos if o["id"] == "grey")
        self.assertEqual(grey["categorias"]["es"], next(o for o in objetos if o["id"] == "gray")["categorias"]["es"],
                         "el alias hereda las categorías que solo tenía su pareja")

    def test_gazetteer_tsv(self):
        lineas = (BASE["carpeta"] / "exportes" / "gazetteer.tsv").read_text(encoding="utf-8").splitlines()
        self.assertEqual(lineas[0].split("\t"), exportes.COLUMNAS_GAZETTEER)
        filas = [linea.split("\t") for linea in lineas[1:]]
        self.assertTrue(all(len(f) == len(exportes.COLUMNAS_GAZETTEER) for f in filas))
        self.assertEqual(len(filas), len(set(map(tuple, filas))), "sin filas repetidas")
        formas = [f[0] for f in filas]
        self.assertEqual(formas, sorted(formas, key=lambda x: (x.casefold(), x)))
        self.assertIn(["alice blue", "en", "css", "forma_natural", "aliceblue", "#F0F8FF", "", "alice blue", "", ""], filas)
        self.assertIn(["alice-blue", "en", "css", "forma_con_guion", "aliceblue", "#F0F8FF", "", "alice blue", "", ""], filas)
        self.assertIn(["aliceblue", "en", "css", "identificador", "aliceblue", "#F0F8FF", "", "aliceblue", "", ""], filas)
        self.assertTrue(any(f[1] == "es" and f[2] == "lexico" and f[3] == "lema" and f[4] == "red" for f in filas))

    def test_gazetteer_categorias(self):
        lineas = (BASE["carpeta"] / "exportes" / "gazetteer.tsv").read_text(encoding="utf-8").splitlines()
        filas = [linea.split("\t") for linea in lineas[1:]]
        self.assertEqual(exportes.COLUMNAS_GAZETTEER[8], "categorias", "va después de las ocho primeras: no las mueve")
        esperadas = {}
        for f in REAL["categorias"]:
            esperadas.setdefault((f["idioma"], f["concepto"], f["forma"]), []).append(f["categoria"])
        # Una forma tiene las categorías de categorias.csv para ella y su hex (así los alias gray y grey las comparten).
        hex_de = {(f[1], f[4]): f[5] for f in filas}
        por_hex = {}
        for (idioma, concepto, forma), lista in esperadas.items():
            por_hex.setdefault((idioma, forma, hex_de[(idioma, concepto)]), lista)
        for f in filas:
            self.assertEqual(f[8], ",".join(por_hex.get((f[1], f[0], f[5]), [])), f[:6])
        self.assertTrue(all(any(f[8] for f in filas if (f[1], f[4], f[0]) == clave) for clave in esperadas),
                        "cada palabra de categorias.csv sale con sus categorías")
        gris = {(f[4], f[8]) for f in filas if f[0] == "gris" and f[1] == "es" and f[2] == "css"}
        self.assertEqual(gris, {("gray", "ADJ,NOUN"), ("grey", "ADJ,NOUN")}, "el alias grey hereda las de gray")
        # Cada palabra de categorias.csv sale en el gazetteer como lema (o como nombre CSS en inglés).
        self.assertTrue(all(any(f[:5] == [forma, idioma, "lexico", "lema", concepto] or f[:5] == [forma, idioma, "css", "forma_natural", concepto]
                                for f in filas) for idioma, concepto, forma in esperadas))
        self.assertIn(["lima", "es", "lexico", "lema", "lime", "#00FF00", "", "lima", "ADJ,NOUN,VERB", "#AAFF32"], filas)
        # Las flexiones y las palabras de otros idiomas no traen categorías.
        self.assertTrue(all(f[8] == "" for f in filas if f[3] == "flexion" or f[1] not in ("en", "es")))

    def test_dos_alias_con_las_mismas_categorias_no_las_duplican_en_el_gazetteer(self):
        datos = datos_reales()
        copias = [dict(f, concepto="grey") for f in datos["categorias"] if f["idioma"] == "es" and f["concepto"] == "gray"]
        datos["categorias"] = datos["categorias"] + copias  # gray y grey (mismo hex) con las mismas filas para «gris»
        gris = [fila for fila in exportes.filas_gazetteer(datos) if fila[1] == "es" and fila[0] == "gris"]
        self.assertTrue(gris)
        self.assertEqual({fila[8] for fila in gris}, {"ADJ,NOUN"})

    def test_gazetteer_forma_normalizada(self):
        lineas = (BASE["carpeta"] / "exportes" / "gazetteer.tsv").read_text(encoding="utf-8").splitlines()
        filas = [linea.split("\t") for linea in lineas[1:]]
        self.assertEqual(exportes.COLUMNAS_GAZETTEER[7], "forma_normalizada", "va después de las siete primeras: no las mueve")
        for forma, idioma, *_, normalizada, _categorias, _cotidiano in filas:
            self.assertEqual(normalizada, normalizacion.normalizar(forma, idioma), (forma, idioma))
            self.assertNotEqual(normalizada, "", (forma, idioma))
        self.assertIn(["marrón", "es", "lexico", "lema", "brown"], [f[:5] for f in filas if f[7] == "marron"])
