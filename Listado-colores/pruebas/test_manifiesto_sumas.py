"""El manifiesto: las sumas de comprobación de cada archivo."""
from .apoyo import *  # noqa: F401,F403


def setUpModule():
    preparar_base()


class Manifiesto(unittest.TestCase):
    @staticmethod
    def suma(ruta):
        return hashlib.sha256(ruta.read_text(encoding="utf-8").encode("utf-8")).hexdigest()

    def comprobar_contra_archivos(self, carpeta):
        datos = json.loads((carpeta / "exportes" / "manifiesto.json").read_text(encoding="utf-8"))
        self.assertEqual(list(datos), ["version", "idiomas", "entradas", "exportes"])
        self.assertEqual(datos["idiomas"], [c for c, _ in gt.IDIOMAS])
        self.assertEqual([e["archivo"] for e in datos["entradas"]],
                         [f"datos/{n}" for n in ("colores.csv", "significados-idiomas.csv", "lexico-basico.csv", "evidencia.csv",
                                  "significados-culturales.csv", "categorias.csv", "referencias.csv", "nombres-completos.csv")])
        self.assertEqual([e["archivo"] for e in datos["exportes"]],
                         ["exportes/colores.jsonl", "exportes/gazetteer.tsv"]
                         + [f"exportes/spacy/{c}.jsonl" for c, _ in gt.IDIOMAS]
                         + ["exportes/lexico-ud.tsv"])
        for entrada in datos["entradas"] + datos["exportes"]:
            ruta = carpeta / entrada["archivo"]
            texto = ruta.read_text(encoding="utf-8")
            if ruta.suffix == ".conllu":
                filas = texto.count("# sent_id")  # una por frase
            else:
                filas = texto.count("\n") - (0 if ruta.suffix == ".jsonl" else 1)  # menos la cabecera
            self.assertEqual(entrada["sha256"], self.suma(ruta), entrada["archivo"])
            self.assertEqual(entrada["filas"], filas, entrada["archivo"])
        por_archivo = {e["archivo"]: e for e in datos["exportes"]}
        self.assertEqual(por_archivo["exportes/gazetteer.tsv"]["columnas"], exportes.COLUMNAS_GAZETTEER)
        self.assertEqual(por_archivo["exportes/lexico-ud.tsv"]["columnas"], exportes.COLUMNAS_LEXICO_UD)
        return datos

    def test_el_manifiesto_del_repositorio_coincide_con_sus_archivos(self):
        datos = self.comprobar_contra_archivos(AQUI)
        self.assertEqual({e["archivo"]: e["filas"] for e in datos["entradas"]}["datos/colores.csv"], 148)

    def test_el_manifiesto_de_la_carpeta_reducida_coincide_con_sus_archivos(self):
        datos = self.comprobar_contra_archivos(BASE["carpeta"])
        self.assertEqual({e["archivo"]: e["filas"] for e in datos["entradas"]}["datos/nombres-completos.csv"], 244)
        self.assertNotEqual(datos["entradas"][-1]["sha256"],
                            json.loads((AQUI / "exportes" / "manifiesto.json").read_text(encoding="utf-8"))["entradas"][-1]["sha256"])

    def test_manifiesto_sintetico(self):
        texto = manifiesto.manifiesto("1.2.3", ["es", "en"], [("ñandú.csv", 2, "x\n", None)], [("exportes/t.tsv", 1, "ñandú", ["a", "b"])])
        self.assertTrue(texto.endswith("}\n"))
        self.assertIn('"archivo": "ñandú.csv"', texto, "sin escapar los caracteres no ASCII")
        esperado = {"version": "1.2.3", "idiomas": ["es", "en"],
                    "entradas": [{"archivo": "ñandú.csv", "filas": 2, "sha256": hashlib.sha256(b"x\n").hexdigest()}],
                    "exportes": [{"archivo": "exportes/t.tsv", "filas": 1, "columnas": ["a", "b"],
                                  "sha256": hashlib.sha256("ñandú".encode("utf-8")).hexdigest()}]}
        self.assertEqual(json.loads(texto), esperado)

    def test_las_sumas_cambian_con_cualquier_byte(self):
        self.assertNotEqual(manifiesto.sha256("a"), manifiesto.sha256("a "))
        self.assertEqual(manifiesto.sha256("a"), hashlib.sha256(b"a").hexdigest())
