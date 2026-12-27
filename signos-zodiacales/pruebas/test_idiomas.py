"""Los 30 idiomas: nombres, textos traducidos y comillas."""
from .apoyo import *  # noqa: F401,F403


class PruebasDeIdiomas(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.datos = cargar_datos()
        cls.archivos = esperados()

    def test_los_24_nombres_son_distintos_en_cada_idioma(self):
        # Si Tauro y el Buey se llaman igual, quien lee no sabe de cuál se habla.
        for codigo in generar.IDIOMAS:
            nombres = [s["nombres"][codigo] for s in self.datos["signos"]]
            repetidos = sorted({n for n in nombres if nombres.count(n) > 1})
            self.assertEqual(repetidos, [], codigo)

    def test_el_cancer_indonesio_es_el_signo_y_no_la_enfermedad(self):
        self.assertEqual(signo_con_id("cancer", self.datos)["nombres"]["id"], "Cancer")

    def test_las_fichas_de_derecha_a_izquierda_van_en_un_div_rtl(self):
        for codigo in generar.IDIOMAS:
            ficha = self.archivos[generar.SALIDA_MD / f"{codigo}.md"]
            if codigo in generar.DERECHA_A_IZQUIERDA:
                self.assertIn(f'<div dir="rtl" lang="{codigo}">\n\n', ficha, codigo)
                self.assertTrue(ficha.rstrip().endswith("</div>"), codigo)
            else:
                self.assertNotIn('dir="rtl"', ficha, codigo)

    def test_la_validacion_detecta_una_variante_para_un_idioma_desconocido(self):
        datos = copy.deepcopy(self.datos)
        conejo = signo_con_id("conejo", datos)
        conejo["variantes"]["xx"] = conejo["variantes"]["vi"]
        self.assertTrue(any("idioma desconocido" in e for e in generar.validar_signos(datos)))

    def test_la_ficha_vietnamita_y_la_galeria_usan_el_gato(self):
        conejo = signo_con_id("conejo", self.datos)
        self.assertEqual(generar.archivo_svg(conejo, "vi"), "conejo-vi")
        self.assertEqual(generar.archivo_svg(conejo, "es"), "conejo")


class PruebasDeTextosTraducidos(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.datos = cargar_datos()
        cls.archivos = esperados()

    def test_las_secciones_de_cada_ficha_estan_en_su_idioma(self):
        t = self.datos["terminos"]
        for codigo in generar.IDIOMAS:
            ficha = self.archivos[generar.SALIDA_MD / f"{codigo}.md"]
            secciones = [l[3:] for l in ficha.splitlines() if l.startswith("## ")]
            esp = zodiaco.cargar_espiritus()["terminos"]
            self.assertEqual(secciones, [t["zodiaco_occidental"][codigo], t["horoscopo_chino"][codigo],
                                         esp["angeles_titulo"][codigo], esp["demonios_titulo"][codigo],
                                         zodiaco.cargar_arboles()["terminos"]["celta_titulo"][codigo],
                                         zodiaco.cargar_arboles()["terminos"]["horoscopo_titulo"][codigo],
                                         zodiaco.cargar_arboles()["terminos"]["nakshatra_titulo"][codigo],
                                         zodiaco.cargar_numerologia()["terminos"]["titulo"][codigo]], codigo)

    def test_cada_signo_occidental_trae_sus_decanatos_en_la_ficha(self):
        ficha = self.archivos[generar.SALIDA_MD / "es.md"]
        self.assertIn("Decanatos: 21/03 – 30/03 Marte · 31/03 – 09/04 Sol · 10/04 – 19/04 Venus", ficha)
        self.assertEqual(ficha.count("Decanatos: "), 12)

    def test_la_galeria_trae_la_interfaz_en_los_30_idiomas(self):
        html = self.archivos[generar.GALERIA]
        contenido = datos_de_la_galeria(html)
        self.assertEqual(set(contenido["ui"]), set(generar.IDIOMAS))
        for codigo, ui in contenido["ui"].items():
            self.assertEqual(set(ui), generar.TERMINOS_DE_INTERFAZ, codigo)

    def test_cada_opcion_del_selector_de_idioma_lleva_su_lang(self):
        # El nombre de cada idioma está escrito en ese idioma: sin `lang`, un lector de pantalla lo lee con la voz de la página.
        self.assertIn("opcion.lang = codigo;", self.archivos[generar.GALERIA])

    def test_la_validacion_detecta_un_termino_de_interfaz_sin_traducir(self):
        datos = copy.deepcopy(self.datos)
        del datos["terminos"]["sin_fondo"]["ko"]
        self.assertTrue(any("terminos/sin_fondo" in e for e in generar.validar_signos(datos)))

    def test_cada_idioma_usa_un_solo_estilo_de_comillas(self):
        estilos = {}
        for donde, codigo, texto in generar.textos_de(self.datos):
            self.assertNotIn('"', texto, f"{donde}/{codigo}: comillas rectas")
            estilos.setdefault(codigo, set()).update(re.findall(r"([“”„«»「])[^“”„«»「」]*([“”«»」])", texto))
        self.assertEqual({c: e for c, e in estilos.items() if len(e) > 1}, {})

    def test_cada_ficha_dice_si_su_traduccion_esta_revisada(self):
        for codigo in generar.IDIOMAS:
            self.assertIn("> Traducción sin revisar por una persona nativa.", self.archivos[generar.SALIDA_MD / f"{codigo}.md"], codigo)
        indice = self.archivos[generar.SALIDA_MD / "README.md"]
        self.assertEqual(indice.count("| Sin revisar |"), len(generar.IDIOMAS))
        self.assertIn(f"Versión de los datos: {zodiaco.version()}", indice)
