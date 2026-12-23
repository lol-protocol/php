"""Las huellas FNV-1a de lo que ve el revisor."""
from .apoyo import *  # noqa: F401,F403


def setUpModule():
    preparar()


class RevisionHuellas(PruebaDeRevision):
    def test_la_huella_es_fnv1a_de_32_bits(self):
        # Vectores de prueba publicados de FNV-1a de 32 bits.
        for texto, esperado in (("", "811c9dc5"), ("a", "e40c292c"), ("foobar", "bf9cf968")):
            self.assertEqual(revision.huella(texto), esperado, texto)
        self.assertEqual(revision.huella("ñandú"), revision.huella("ñandú"))
        self.assertNotEqual(revision.huella("ñandú"), revision.huella("nandu"))

    def test_la_huella_debe_ser_de_ocho_cifras_hexadecimales_en_minuscula(self):
        for huella in ("", "abc", "0123abcg", "0123ABCD", "0123abcd0"):
            self.assertSoloError(self.validar([self.fila(huella=huella)]), "la huella debe ser de 8 cifras")
        self.assertEqual(self.validar([self.fila(huella="0123abcd")]), [], "una huella de otro momento es válida: caduca, no es un error")

    def test_hay_una_huella_por_cada_elemento_revisable(self):
        huellas = huellas_reales()
        universo = universo_revisable()
        self.assertEqual({k: set(v) for k, v in huellas.items()}, {k: set(v) for k, v in universo.items()})
        self.assertTrue(all(len(h) == 8 for lista in huellas.values() for h in lista.values()))

    def test_la_huella_cambia_con_lo_que_ve_el_revisor_y_con_nada_mas(self):
        base = huellas_reales()
        for alcance, campo, cambiar in (
                ("nombres", "anotada", lambda d: d["anotada"][primera(d["anotada"], nombre_ingles="aliceblue")].update(nombre_es="otro")),
                ("significados", "anotada", lambda d: d["anotada"][primera(d["anotada"], nombre_ingles="aliceblue")].update(significado_mistico="otro")),
                ("lexico", "lexico", lambda d: d["lexico"][primera(d["lexico"], idioma="es", concepto="white", tipo="lema")].update(forma="otro")),
                ("categorias", "categorias", lambda d: d["categorias"][primera(d["categorias"], idioma="es", concepto="white", categoria="ADJ")].update(ejemplo="Otra frase."))):
            with self.subTest(alcance):
                datos = datos_reales()
                cambiar(datos)
                nuevas = revision.huellas(datos)
                cambiadas = {(k, e) for k, lista in nuevas.items() for e, h in lista.items() if h != base[k][e]}
                elemento = "aliceblue" if alcance in ("nombres", "significados") else "white"
                self.assertEqual(cambiadas, {(("es", alcance), elemento)})

    def test_la_huella_de_significados_en_otro_idioma_sale_de_significados_idiomas(self):
        datos = datos_reales()
        datos["significados"][("ja", "aliceblue")] = ("x", "y")
        self.assertEqual(revision.huellas(datos)[("ja", "significados")]["aliceblue"], revision.huella("x\ny"))
