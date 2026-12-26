"""El README y el manifiesto.tsv de la carpeta."""
import importlib
import types

from .apoyo import *  # noqa: F401,F403


class PruebasDelReadme(unittest.TestCase):
    """Los números que cita el README salen de los datos: si cambian, esta prueba avisa."""

    @classmethod
    def setUpClass(cls):
        cls.readme = (generar.RAIZ / "README.md").read_text(encoding="utf-8")

    def cifra(self, patron):
        encontrado = re.search(patron, self.readme)
        self.assertIsNotNone(encontrado, patron)
        return int(encontrado.group(1))

    def test_el_glosario_de_cualidades(self):
        self.assertEqual(self.cifra(r"el glosario: (\d+) claves"), len(zodiaco.cargar_espiritus()["cualidades"]))

    def test_los_arboles_del_horoscopo(self):
        horoscopo = len(zodiaco.cargar_arboles()["horoscopo"])
        self.assertEqual(self.cifra(r"Son (\d+) árboles con"), horoscopo)

    def test_los_arboles_del_esquema(self):
        self.assertEqual(self.cifra(r"// (\d+) árboles × 30"), len(zodiaco.cargar_arboles()["arboles"]))

    def test_los_textos_por_idioma_de_los_paquetes_de_revision(self):
        textos_en_espanol = sum(1 for _, codigo, _ in generar.textos_de(zodiaco.cargar_datos()) if codigo == "es")
        self.assertEqual(self.cifra(r"Son (\d+) textos por idioma"), textos_en_espanol)

    def test_los_nakshatras_en_que_las_fuentes_no_coinciden(self):
        naks = zodiaco.cargar_arboles()["nakshatras"]
        dudosos = sum(n["variable"] for n in naks)
        self.assertEqual(self.cifra(r"los (\d+) nakshatras en que no coinciden"), dudosos)
        self.assertEqual(self.cifra(r"En (\d+) \(Ashwini"), dudosos)
        self.assertEqual(self.cifra(r"El árbol de los otros (\d+) sale"), len(naks) - dudosos)
        contexto = (generar.RAIZ / "00-CONTEXTO_IA.md").read_text(encoding="utf-8")
        self.assertIn(f"los {dudosos} nakshatras en que las fuentes no coinciden", contexto)

    def test_las_entradas_de_los_esquemas_son_las_de_los_datos(self):
        esp, arb = zodiaco.cargar_espiritus(), zodiaco.cargar_arboles()
        reales = {e["id"]: e for e in (*esp["angeles"], *esp["demonios"], *arb["calendario_celta"]["meses"], *arb["nakshatras"])}
        entradas = re.findall(r'\{ (?:"numero": \d+, )?"id": "[^{}]*?\}', self.readme)
        comprobadas = 0
        for texto in entradas:
            if "…" in texto:  # recortada: no se puede comparar entera
                continue
            entrada = json.loads(texto)
            self.assertEqual(entrada, reales[entrada["id"]])
            comprobadas += 1
        self.assertGreaterEqual(comprobadas, 4)


class PruebasDeLosEjemplosDelReadme(unittest.TestCase):
    """Cada línea de los bloques de Python del README que termina en `# valor` da ese valor."""

    def test_los_ejemplos_de_python_dan_lo_que_dice_su_comentario(self):
        readme = (generar.RAIZ / "README.md").read_text(encoding="utf-8")
        espacio, comprobados = {}, 0
        for bloque in re.findall(r"^```python\n(.*?)^```", readme, re.MULTILINE | re.DOTALL):
            for linea in bloque.splitlines():
                partes = re.fullmatch(r"(\S.*?)\s+# (.+)", linea)
                if not partes:
                    exec(linea, espacio)
                    continue
                obtenido = repr(eval(partes[1], espacio))
                if "…" in partes[2]:  # un valor largo, recortado en el README: solo se compara el principio
                    self.assertTrue(obtenido.startswith(partes[2].split("…")[0].rstrip(", ")), f"{linea}\nda {obtenido}")
                else:  # después del valor puede ir una explicación
                    self.assertTrue(partes[2].startswith(obtenido), f"{linea}\nda {obtenido}")
                comprobados += 1
        self.assertGreater(comprobados, 25)


class PruebasDelManifiesto(unittest.TestCase):
    """manifiesto.tsv lo escribe .github/scripts/manifiesto.py: aquí solo se vigila que nombre cada archivo del proyecto."""

    def test_el_readme_apunta_al_manifiesto_y_este_nombra_cada_archivo_de_codigo_y_de_datos(self):
        self.assertIn("manifiesto.tsv", (generar.RAIZ / "README.md").read_text(encoding="utf-8"))
        with open(generar.RAIZ / "manifiesto.tsv", encoding="utf-8", newline="") as f:
            filas = list(csv.DictReader(f, delimiter="\t"))
        nombrados = {fila["archivo"] for fila in filas}
        esperados = {p.relative_to(generar.RAIZ).as_posix()
                     for patron in ("*.py", "zodiaco_nucleo/*.py", "datos/*.json", "pruebas/*.py", "php/**/*.php", "despliegue/*.sh", "README.md", "CHANGELOG.md")
                     for p in generar.RAIZ.glob(patron)}
        self.assertEqual(sorted(esperados - nombrados), [], "faltan en manifiesto.tsv: corre .github/scripts/manifiesto.py")
        self.assertEqual(sorted(n for n in nombrados if not (generar.RAIZ / n).exists()), [], "sobran en manifiesto.tsv")
        self.assertTrue(all(fila["descripcion"].strip() for fila in filas), "una fila sin descripción")


class PruebasDeLaFachada(unittest.TestCase):
    """zodiaco.py junta lo que hay en zodiaco_nucleo/."""

    def test_la_fachada_ofrece_todo_lo_publico_de_cada_modulo(self):
        for archivo in sorted((generar.RAIZ / "zodiaco_nucleo").glob("[!_]*.py")):
            modulo = importlib.import_module(f"zodiaco_nucleo.{archivo.stem}")
            propios = {n for n, v in vars(modulo).items() if not n.startswith("_") and not isinstance(v, types.ModuleType)}
            propios -= {"Path", "lru_cache"}
            faltan = sorted(n for n in propios if getattr(zodiaco, n, None) is not vars(modulo)[n])
            self.assertEqual(faltan, [], f"zodiaco.py no importa esto de {archivo.name}")
