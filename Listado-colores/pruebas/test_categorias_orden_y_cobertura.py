"""categorias.csv: filas repetidas, orden y cobertura de los idiomas presentes."""
from .apoyo import *  # noqa: F401,F403


def setUpModule():
    preparar()


class CategoriasOrdenYCobertura(PruebaDeCategorias):
    def test_una_categoria_repetida_para_el_mismo_concepto(self):
        filas = real("categorias")
        i = primera(filas, idioma="en", concepto="aqua", categoria="ADJ")
        filas.insert(i + 1, dict(filas[i]))
        self.assertHayError(self.validar(filas), "repetida en/aqua/ADJ")

    def test_el_orden_de_las_categorias_es_adj_noun_propn_verb(self):
        self.assertEqual(categorias.UPOS, ["ADJ", "NOUN", "PROPN", "VERB"])
        filas = real("categorias")
        i = primera(filas, idioma="en", concepto="olive", categoria="PROPN")
        verbo = dict(filas[i], categoria="VERB", ocurrencia="Olive", ejemplo="They Olive the walls.")
        filas.insert(i + 1, verbo)  # ADJ, NOUN, PROPN, VERB: vale
        self.assertEqual(self.validar(filas), [])
        filas[i], filas[i + 1] = filas[i + 1], filas[i]  # ADJ, NOUN, VERB, PROPN: no
        self.assertSoloError(self.validar(filas), "ordenadas por idioma, concepto")

    def test_el_orden_es_idioma_concepto_y_categoria(self):
        filas = real("categorias")
        i = primera(filas, idioma="en", concepto="aqua", categoria="ADJ")
        filas[i], filas[i + 1] = filas[i + 1], filas[i]  # NOUN antes que ADJ
        self.assertSoloError(self.validar(filas), "ordenadas por idioma, concepto")
        filas = real("categorias")
        filas = [f for f in filas if f["idioma"] == "es"] + [f for f in filas if f["idioma"] == "en"]
        self.assertSoloError(self.validar(filas), "ordenadas por idioma, concepto")

    def test_a_un_idioma_presente_no_le_puede_faltar_ninguna_palabra(self):
        filas = [f for f in real("categorias") if not (f["idioma"] == "es" and f["concepto"] == "lime")]
        self.assertSoloError(self.validar(filas), "a es le faltan 1 palabras (por ejemplo lime)")

    def test_un_idioma_ausente_no_da_error_de_cobertura(self):
        self.assertEqual(self.validar([f for f in real("categorias") if f["idioma"] == "en"]), [])
        self.assertEqual(self.validar([]), [])

    def test_a_ingles_le_faltan_los_colores_css_y_los_del_lexico(self):
        for concepto in ("azure", "lilac"):
            filas = [f for f in real("categorias") if not (f["idioma"] == "en" and f["concepto"] == concepto)]
            self.assertSoloError(self.validar(filas), f"a en le faltan 1 palabras (por ejemplo {concepto})")

    def test_las_formas_de_ejemplo_siguen_a_las_del_lexico(self):
        # Si el léxico cambia el lema de «lime» en español, categorias.csv deja de coincidir y lo dice.
        lexico = real("lexico")
        i = primera(lexico, idioma="es", concepto="lime", tipo="lema")
        lexico[i]["forma"] = "lima verde"
        errores = []
        categorias.validar(real("categorias"), real("anotada"), lexico, [c for c, _ in gt.IDIOMAS], gt.CONCEPTOS, errores)
        self.assertHayError(errores, "la forma de lime en es es 'lima verde', no 'lima'")
