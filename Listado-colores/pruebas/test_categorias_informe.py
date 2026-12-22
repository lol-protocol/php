"""categorias.md y las cifras que el README cuenta de las categorías."""
from .apoyo import *  # noqa: F401,F403


def setUpModule():
    preparar()


class CategoriasInforme(PruebaConErrores):
    def test_el_informe_cuenta_las_categorias_de_los_datos_reales(self):
        filas = real("categorias")
        texto = categorias.informe(filas, gt.IDIOMAS)
        for codigo, nombre in (("en", "Inglés"), ("es", "Español")):
            propias = [f for f in filas if f["idioma"] == codigo]
            cuentas = [sum(1 for f in propias if f["categoria"] == u) for u in categorias.UPOS]
            palabras = {f["concepto"] for f in propias}
            varias = sum(1 for c in palabras if sum(1 for f in propias if f["concepto"] == c) > 1)
            fila = f"| {nombre} (`{codigo}`) | {len(palabras)} | " + " | ".join(map(str, cuentas)) + f" | {varias} |"
            self.assertIn(fila, texto)
            self.assertIn(f"## {nombre} (`{codigo}`)", texto)
        self.assertNotIn("(`fr`)", texto)
        self.assertIn("| `lime` | lima | `VERB` | Ella lima las uñas antes de pintarlas. |", texto)

    def test_la_nota_de_los_nueve_nombres_css_coincide_con_los_ejemplos(self):
        # Si se agrega o se cambia un ejemplo de ADJ de contexto web, la nota del informe y del README deben seguirlo.
        web = re.compile(r"\b(page|header|panel|button|text color|border)\b", re.I)
        nueve = sorted(f["concepto"] for f in REAL["categorias"] if f["idioma"] == "en" and f["categoria"] == "ADJ" and web.search(f["ejemplo"]))
        informe = categorias.informe(real("categorias"), gt.IDIOMAS)
        readme = (AQUI / "README.md").read_text(encoding="utf-8")
        self.assertEqual(len(nueve), 9)
        for nombre in nueve:
            self.assertIn(f"`{nombre}`", informe.split("Nueve nombres CSS")[1].split("\n")[0])
            self.assertIn(f"`{nombre}`", readme.split("Nueve nombres CSS")[1].split("\n")[0])

    def test_las_cifras_del_lexico_en_el_readme_son_las_de_los_datos(self):
        # El README repetia 18 conceptos de suajili, 2.400 filas y 5.785 patrones de spaCy cuando los datos ya decian otra cosa.
        readme = (AQUI / "README.md").read_text(encoding="utf-8")
        miles = lambda n: f"{n:,}".replace(",", ".")
        filas = real("lexico")
        conceptos_sw = len({f["concepto"] for f in filas if f["idioma"] == "sw"})
        lemas = sum(1 for f in filas if f["tipo"] == "lema")
        self.assertIn(f"El suajili tiene {conceptos_sw} conceptos", readme)
        self.assertIn(f"Hay {miles(len(filas))} filas: {miles(lemas)} lemas", readme)
        patrones = sum(len((AQUI / "exportes" / "spacy" / f"{i}.jsonl").read_text(encoding="utf-8").splitlines()) for i, _ in gt.IDIOMAS)
        self.assertIn(f"{miles(patrones)} en total", readme)

    def test_las_demas_cifras_del_readme_son_las_de_los_datos(self):
        # Cada cifra que el README repite a mano se compara con la calculada: si un dato cambia y el README no, falla aquí.
        readme = (AQUI / "README.md").read_text(encoding="utf-8")
        miles = lambda n: f"{n:,}".replace(",", ".")
        datos = datos_reales()
        gazetteer = len(exportes.filas_gazetteer(datos))
        colisiones = cobertura.colisiones_nombres(gt.IDIOMAS, REAL["anotada"])
        compartidos = cobertura.lemas_compartidos(gt.IDIOMAS, REAL["lexico"], datos["hex_concepto"])
        huecos = cobertura.huecos_lexico(gt.IDIOMAS, REAL["lexico"], gt.CONCEPTOS)
        sin_categorias = len({c for c, _ in gt.IDIOMAS} - {f["idioma"] for f in REAL["categorias"]})
        palabras = {(f["idioma"], f["concepto"]) for f in REAL["categorias"]}
        esperadas = [
            f"{miles(gazetteer)} filas separadas",
            f"({miles(len(REAL['significados']))} filas)",
            f"{len(REAL['categorias'])} filas: las categorías gramaticales",
            f"Las {len(REAL['referencias'])} fuentes",
            f"{len(REAL['culturales'])} matices por ámbito cultural",
            f"{miles(len(REAL['completa']))} nombres de color con su hex",
            f"{len(palabras)} palabras y {len(REAL['categorias'])} filas",
            f"({sin_categorias} de {len(gt.IDIOMAS)})",
            f"{sum(len(v) for v in colisiones.values())} casos en {len(colisiones)} idiomas",
            f"{sum(len(v) for v in compartidos.values())} casos en {len(compartidos)} idiomas",
            f"`sw` tiene {len(gt.CONCEPTOS) - len(huecos['sw'])} de {len(gt.CONCEPTOS)}",
            f"{len(cobertura.propuestas_ia(REAL['lexico']))} de los huecos",
        ]
        for frase in esperadas:
            self.assertIn(frase, readme, frase)

    def test_el_readme_dice_los_mismos_casos_de_colision_que_el_archivo_revisado(self):
        with (AQUI / "datos" / "colisiones-revisadas.csv").open(encoding="utf-8", newline="") as archivo:
            revisadas = len(list(csv.DictReader(archivo)))
        self.assertIn(f"los {revisadas} casos en que un idioma llama igual", (AQUI / "README.md").read_text(encoding="utf-8"))

    def test_el_informe_escapa_la_barra_vertical(self):
        filas = [dict(real("categorias")[0], ejemplo="Una | barra.")]
        self.assertIn("Una &#124; barra.", categorias.informe(filas, gt.IDIOMAS))
