"""categorias.csv: qué idiomas, conceptos, formas y categorías son válidos."""
from .apoyo import *  # noqa: F401,F403


def setUpModule():
    preparar()


class CategoriasFormas(PruebaDeCategorias):
    def test_las_filas_reales_cubren_ingles_y_espanol(self):
        filas = real("categorias")
        self.assertEqual({f["idioma"] for f in filas}, {"en", "es"})
        self.assertEqual({f["categoria"] for f in filas}, set(categorias.UPOS))
        self.assertEqual(len(filas), len(REAL["categorias"]))
        en = {f["concepto"] for f in filas if f["idioma"] == "en"}
        self.assertEqual(en, {f["nombre_ingles"] for f in REAL["anotada"] if " " not in f["forma_natural_en"]}
                         | {"lilac", "burgundy", "cream", "scarlet", "amber"})
        es = {f["concepto"] for f in filas if f["idioma"] == "es"}
        self.assertEqual(es, {f["concepto"] for f in REAL["lexico"]
                              if f["idioma"] == "es" and f["tipo"] == "lema" and " " not in f["forma"]})

    def test_cada_palabra_tiene_adjetivo_y_las_demas_son_lecturas_extra(self):
        # Una palabra de color siempre puede ser adjetivo (es lo que la hace palabra de color).
        for (idioma, concepto), lista in categorias.por_concepto(real("categorias")).items():
            self.assertIn("ADJ", [f["categoria"] for f in lista], (idioma, concepto))

    def test_idioma_o_concepto_desconocidos(self):
        for campo, valor in (("idioma", "xx"), ("concepto", "nocolor")):
            filas = real("categorias")
            filas[0][campo] = valor
            self.assertHayError(self.validar(filas), "idioma o concepto desconocido")

    def test_un_concepto_css_sin_forma_en_el_idioma(self):
        filas = real("categorias")
        filas[0].update(idioma="es", concepto="aliceblue")  # color CSS que no está en el léxico en español
        self.assertHayError(self.validar(filas), "aliceblue no tiene forma en es")

    def test_la_forma_debe_ser_la_del_color_o_la_del_lema(self):
        filas, fila = real_y_fila("categorias", idioma="en", concepto="aqua", categoria="ADJ")
        fila["forma"] = "Aqua"
        self.assertHayError(self.validar(filas), "la forma de aqua en en es 'aqua', no 'Aqua'")
        filas, fila = real_y_fila("categorias", idioma="es", concepto="lime", categoria="VERB")
        fila["forma"] = "limón"
        self.assertHayError(self.validar(filas), "la forma de lime en es es 'lima', no 'limón'")

    def test_la_forma_debe_ser_una_sola_palabra(self):
        filas, fila = real_y_fila("categorias", idioma="es", concepto="red", categoria="ADJ")
        fila.update(concepto="lightblue", forma="azul claro", ocurrencia="azul claro", ejemplo="Pintó la pared azul claro.")
        errores = self.validar(filas)
        self.assertHayError(errores, "la forma debe ser una sola palabra")
        self.assertHayError(errores, "no son de una sola palabra")

    def test_categoria_desconocida(self):
        self.assertCadaValorRompe("categorias", "categoria", ("ADV",), "categoría desconocida 'ADV'", solo=False)
