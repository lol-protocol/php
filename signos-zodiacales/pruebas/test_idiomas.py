"""Los 30 idiomas: textos traducidos, correcciones, el buscador de frases y los paquetes de revisión."""
from .apoyo import *  # noqa: F401,F403


class PruebasDeIdiomas(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.datos = cargar_datos()
        cls.archivos = generar.esperados(cls.datos)

    def test_los_24_nombres_son_distintos_en_cada_idioma(self):
        # Si Tauro y el Buey se llaman igual, quien lee no sabe de cuál se habla.
        for codigo in generar.IDIOMAS:
            nombres = [s["nombres"][codigo] for s in self.datos["signos"]]
            repetidos = sorted({n for n in nombres if nombres.count(n) > 1})
            self.assertEqual(repetidos, [], codigo)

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
        conejo = next(s for s in datos["signos"] if s["id"] == "conejo")
        conejo["variantes"]["xx"] = conejo["variantes"]["vi"]
        self.assertTrue(any("idioma desconocido" in e for e in generar.validar(datos)))

    def test_la_ficha_vietnamita_y_la_galeria_usan_el_gato(self):
        conejo = next(s for s in self.datos["signos"] if s["id"] == "conejo")
        self.assertEqual(generar.archivo_svg(conejo, "vi"), "conejo-vi")
        self.assertEqual(generar.archivo_svg(conejo, "es"), "conejo")


class PruebasDeTextosTraducidos(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.datos = cargar_datos()
        cls.archivos = generar.esperados(cls.datos)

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
        contenido = json.loads(re.search(r"const DATOS = (.*);\n", html).group(1).replace("<\\/", "</"))
        self.assertEqual(set(contenido["ui"]), set(generar.IDIOMAS))
        for codigo, ui in contenido["ui"].items():
            self.assertEqual(set(ui), generar.TERMINOS_DE_INTERFAZ, codigo)

    def test_cada_opcion_del_selector_de_idioma_lleva_su_lang(self):
        # El nombre de cada idioma está escrito en ese idioma: sin `lang`, un lector de pantalla lo lee con la voz de la página.
        self.assertIn("opcion.lang = codigo;", self.archivos[generar.GALERIA])

    def test_la_validacion_detecta_un_termino_de_interfaz_sin_traducir(self):
        datos = copy.deepcopy(self.datos)
        del datos["terminos"]["sin_fondo"]["ko"]
        self.assertTrue(any("terminos/sin_fondo" in e for e in generar.validar(datos)))


    def test_cada_ficha_dice_si_su_traduccion_esta_revisada(self):
        for codigo in generar.IDIOMAS:
            self.assertIn("> Traducción sin revisar por una persona nativa.", self.archivos[generar.SALIDA_MD / f"{codigo}.md"], codigo)
        indice = self.archivos[generar.SALIDA_MD / "README.md"]
        self.assertEqual(indice.count("| Sin revisar |"), len(generar.IDIOMAS))
        self.assertIn(f"Versión de los datos: {zodiaco.version()}", indice)


class PruebasDeCorrecciones(unittest.TestCase):
    """Los errores que se corrigieron: tramos que se corrían en los bisiestos, datos cacheados que se podían corromper,
    un error ilegible en _frase y los comprobadores de traducciones que antes estaban repetidos."""

    def test_el_decanato_y_los_72_son_los_mismos_en_un_bisiesto_y_en_un_ano_normal(self):
        for sistema in zodiaco.SISTEMAS:
            for n in range(365):
                d25 = datetime.date(2025, 1, 1) + datetime.timedelta(days=n)
                d24 = datetime.date(2024, d25.month, d25.day)
                self.assertEqual(zodiaco.decanato(d24, sistema)["numero"], zodiaco.decanato(d25, sistema)["numero"], (sistema, d25))
        for n in range(365):
            d25 = datetime.date(2025, 1, 1) + datetime.timedelta(days=n)
            d24 = datetime.date(2024, d25.month, d25.day)
            self.assertEqual(zodiaco.angel_de_fecha(d24)["angel"]["numero"], zodiaco.angel_de_fecha(d25)["angel"]["numero"], d25)
            self.assertEqual(zodiaco.angel_de_fecha(d24)["tramo"], zodiaco.angel_de_fecha(d25)["tramo"], d25)

    def test_el_29_de_febrero_cuenta_con_el_28(self):
        feb28, feb29 = datetime.date(2025, 2, 28), datetime.date(2024, 2, 29)
        self.assertEqual(zodiaco.angel_de_fecha(feb29)["angel"]["numero"], zodiaco.angel_de_fecha(feb28)["angel"]["numero"])
        self.assertEqual(zodiaco.demonio_de_fecha(feb29)["demonio"]["numero"], zodiaco.demonio_de_fecha(feb28)["demonio"]["numero"])
        self.assertEqual(zodiaco.decanato(feb29)["numero"], zodiaco.decanato(feb28)["numero"])
        self.assertEqual(zodiaco.decanato(feb29, "sideral")["numero"], zodiaco.decanato(feb28, "sideral")["numero"])

    def test_el_10_de_marzo_de_un_bisiesto_ya_no_cambia_de_decanato(self):
        # Antes daba el decanato 3 en 2024 y el 2 en 2025 (y la ficha, calculada para 2025, decía el 2).
        self.assertEqual(zodiaco.decanato(datetime.date(2024, 3, 10))["numero"], 2)
        self.assertEqual(zodiaco.decanato(datetime.date(2025, 3, 10))["numero"], 2)

    def test_la_funcion_y_la_tabla_de_la_ficha_coinciden_cada_dia_de_un_bisiesto(self):
        occidentales = [s for s in cargar_datos()["signos"] if s["tipo"] == "occidental"]
        for dia in dias_del_anio_bisiesto():
            x = zodiaco.angel_de_fecha(dia)
            tabla = zodiaco.tramos_de_espiritus(x["signo"]["id"])
            indice = [s["id"] for s in occidentales].index(x["signo"]["id"])
            self.assertEqual(tabla[x["angel"]["numero"] - 1 - indice * 6], x["tramo"], dia)
            desde, hasta = zodiaco.tramos_de_decanatos(x["signo"])[zodiaco.decanato(dia)["numero"] - 1]
            normalizado = tuple(zodiaco._mes_dia(zodiaco._dia_del_anio((dia.month, dia.day))))
            self.assertTrue(zodiaco._en_rango(normalizado, desde, hasta), f"{dia}: el decanato no está en su tramo de la ficha")

    def test_el_parametro_anio_de_los_tramos_esta_obsoleto_y_no_cambia_nada(self):
        piscis = next(s for s in cargar_datos()["signos"] if s["id"] == "piscis")
        self.assertEqual(zodiaco.tramos_de_decanatos(piscis, "tropical", 2024), zodiaco.tramos_de_decanatos(piscis))
        self.assertEqual(zodiaco.tramos_de_espiritus("piscis", 2024), zodiaco.tramos_de_espiritus("piscis", 2025))
        self.assertEqual(zodiaco.tramos_de_espiritus("piscis", 2024), zodiaco.tramos_de_espiritus("piscis"))
        for malo in ("2025", True, 2.5):
            with self.assertRaises(TypeError):
                zodiaco.tramos_de_espiritus("piscis", malo)

    def test_los_tramos_de_los_decanatos_dan_los_mismos_valores_que_antes_para_un_ano_normal(self):
        piscis = next(s for s in cargar_datos()["signos"] if s["id"] == "piscis")
        self.assertEqual(zodiaco.tramos_de_decanatos(piscis), [([2, 19], [2, 28]), ([3, 1], [3, 10]), ([3, 11], [3, 20])])
        capricornio = next(s for s in cargar_datos()["signos"] if s["id"] == "capricornio")
        self.assertEqual(zodiaco.tramos_de_decanatos(capricornio), [([12, 22], [12, 31]), ([1, 1], [1, 10]), ([1, 11], [1, 19])])

    def test_dia_del_anio_y_su_inverso(self):
        self.assertEqual((zodiaco._dia_del_anio([1, 1]), zodiaco._dia_del_anio([12, 31]), zodiaco._dia_del_anio([2, 29])), (1, 365, 59))
        self.assertEqual(zodiaco._dia_del_anio([2, 29]), zodiaco._dia_del_anio([2, 28]))
        for n in range(1, 366):
            self.assertEqual(zodiaco._dia_del_anio(zodiaco._mes_dia(n)), n)
        self.assertEqual(zodiaco._mes_dia(366), [1, 1])  # pasarse de 365 da la vuelta al año

    @staticmethod
    def _destruir(x):
        """Vacía un valor por dentro (dicts y listas, incluso dentro de tuplas) para ver si corrompe los datos."""
        if isinstance(x, dict):
            for v in list(x.values()):
                PruebasDeCorrecciones._destruir(v)
            x.clear()
        elif isinstance(x, list):
            for v in x:
                PruebasDeCorrecciones._destruir(v)
            x.clear()
        elif isinstance(x, tuple):
            for v in x:
                PruebasDeCorrecciones._destruir(v)

    def test_modificar_lo_que_devuelve_una_consulta_no_corrompe_las_siguientes(self):
        d = datetime.date
        utc = datetime.timezone.utc
        consultas = {
            "signo_occidental": lambda: zodiaco.signo_occidental(d(2025, 4, 1)),
            "cuspide": lambda: zodiaco.cuspide(d(2025, 4, 19)),
            "animal_chino": lambda: zodiaco.animal_chino(2026),
            "animal_chino_de_fecha": lambda: zodiaco.animal_chino_de_fecha(d(2026, 3, 1)),
            "decanato": lambda: zodiaco.decanato(d(2025, 4, 1)),
            "angel_de_fecha": lambda: zodiaco.angel_de_fecha(d(2025, 4, 1)),
            "demonio_de_fecha": lambda: zodiaco.demonio_de_fecha(d(2025, 4, 1)),
            "arbol_celta": lambda: zodiaco.arbol_celta(d(2025, 6, 10)),
            "arbol_de_fecha": lambda: zodiaco.arbol_de_fecha(d(2025, 6, 10)),
            "nakshatra_de_instante": lambda: zodiaco.nakshatra_de_instante(datetime.datetime(1992, 4, 12, tzinfo=utc)),
            "revision": lambda: zodiaco.revision("es"),
            "fechas_anio_nuevo": lambda: zodiaco.fechas_anio_nuevo(),
            "tramos_de_espiritus": lambda: zodiaco.tramos_de_espiritus("aries"),
        }
        for nombre, consulta in consultas.items():
            antes = json.dumps(consulta(), ensure_ascii=False, sort_keys=True, default=str)
            self._destruir(consulta())
            despues = json.dumps(consulta(), ensure_ascii=False, sort_keys=True, default=str)
            self.assertEqual(antes, despues, f"{nombre}: modificar el resultado corrompió los datos")
            self.assertNotEqual(antes, "{}", nombre)

    def test_las_cargas_comparten_los_datos_y_las_consultas_no(self):
        self.assertIs(zodiaco.cargar_datos(), zodiaco.cargar_datos())
        self.assertIsNot(zodiaco.signo_occidental(datetime.date(2025, 4, 1)), zodiaco.signo_occidental(datetime.date(2025, 4, 1)))

    def test_copia_conserva_el_tipo_y_no_comparte_nada(self):
        original = {"a": [1, [2, 3]], "b": ({"c": 4}, 5), "d": "texto"}
        copia = zodiaco._copia(original)
        self.assertEqual(copia, original)
        self.assertIsInstance(copia["b"], tuple)
        self.assertIsNot(copia["a"][1], original["a"][1])
        self.assertIsNot(copia["b"][0], original["b"][0])

    def test_frase_con_una_clave_que_no_esta_en_ningun_glosario_lanza_keyerror_claro(self):
        with self.assertRaisesRegex(KeyError, "inventada"):
            zodiaco._frase(["inventada"], "es", [{}], {"es": ", "})
        with self.assertRaisesRegex(KeyError, "inventada"):
            zodiaco._frase(["amor", "inventada"], "es", [zodiaco.cargar_espiritus()["cualidades"]], {"es": ", "})

    def test_frase_busca_en_varios_glosarios_en_orden(self):
        a, b = {"x": {"es": "uno"}}, {"x": {"es": "otro"}, "y": {"es": "dos"}}
        self.assertEqual(zodiaco._frase(["x", "y"], "es", [a, b], {"es": ", "}), "Uno, dos")

    def test_todas_las_consultas_con_fecha_rechazan_lo_que_no_es_una_fecha(self):
        funciones = (zodiaco.signo_occidental, zodiaco.cuspide, zodiaco.animal_chino_de_fecha, zodiaco.decanato,
                     zodiaco.angel_de_fecha, zodiaco.demonio_de_fecha, zodiaco.arbol_celta, zodiaco.arbol_de_fecha,
                     zodiaco.camino_de_vida)
        for f in funciones:
            with self.assertRaises(TypeError, msg=f.__name__):
                f("2025-04-01")
        with self.assertRaises(TypeError):
            zodiaco.anio_personal("2025-04-01", 2026)

    def test_errores_de_traducciones(self):
        bien = {c: "texto" for c in generar.IDIOMAS}
        self.assertEqual(generar._errores_de_traducciones("x", bien), [])
        sin_uno = dict(bien); del sin_uno["fi"]
        self.assertIn("x: no tiene exactamente los 30 idiomas", generar._errores_de_traducciones("x", sin_uno))
        vacio = dict(bien, es="  ")
        self.assertIn("x/es: texto vacío o con espacios de más", generar._errores_de_traducciones("x", vacio))
        con_espacio = dict(bien, es="texto ")
        self.assertTrue(generar._errores_de_traducciones("x", con_espacio))
        self.assertEqual(generar._errores_de_traducciones("x", con_espacio, permite_espacios=True), [])
        self.assertTrue(generar._errores_de_traducciones("x", dict(bien, es=5)))

    def test_errores_de_terminos_solo_deja_espacios_al_final_al_separador(self):
        bien = {c: ", " for c in generar.IDIOMAS}
        texto = {c: "texto" for c in generar.IDIOMAS}
        self.assertEqual(generar._errores_de_terminos("t", {"separador": bien, "otro": texto}, {"separador", "otro"}), [])
        self.assertTrue(generar._errores_de_terminos("t", {"separador": texto, "otro": bien}, {"separador", "otro"}))
        # una ruta que contiene la palabra «separador» ya no se salta la comprobación
        self.assertTrue(generar._errores_de_terminos("t/separador", {"otro": bien}, {"otro"}))
        self.assertTrue(generar._errores_de_terminos("t", {"otro": texto}, {"otro", "falta"}))

    def test_errores_de_glosario(self):
        texto = {c: "texto" for c in generar.IDIOMAS}
        self.assertEqual(generar._errores_de_glosario("g", {"amor": texto}), [])
        self.assertTrue(generar._errores_de_glosario("g", {"Amor": texto}))
        self.assertTrue(generar._errores_de_glosario("g", {"amor": {"es": "x"}}))


class PruebasDelBuscadorDeFrases(unittest.TestCase):
    """cualidades_de, rasgos_de y rasgos_de_numero comparten _frase_de: mismos errores, mismos resultados."""

    def test_las_tres_rechazan_un_idioma_desconocido_con_el_mismo_error(self):
        for f, args in ((zodiaco.cualidades_de, ("angel", 1)), (zodiaco.rasgos_de, ("celta", "beth")), (zodiaco.rasgos_de_numero, (11,))):
            with self.assertRaisesRegex(ValueError, "idioma desconocido: 'xx'"):
                f(*args, "xx")

    def test_las_claves_que_no_existen_dicen_que_se_buscaba(self):
        with self.assertRaisesRegex(ValueError, "celta: no hay ninguno con la clave 'no-existe'"):
            zodiaco.rasgos_de("celta", "no-existe", "es")
        with self.assertRaisesRegex(ValueError, "numerología"):
            zodiaco.rasgos_de_numero(10, "es")

    def test_los_resultados_no_cambiaron(self):
        self.assertEqual(zodiaco.cualidades_de("angel", 3, "es"), "Construcción, protección, nobleza")
        self.assertEqual(zodiaco.rasgos_de("horoscopo", "olivo", "es"), "Equilibrio, sabiduría, paz")
        self.assertEqual(zodiaco.rasgos_de_numero(11, "es"), "Intuición, inspiración, idealismo")

    def test_los_vectores_traen_las_61_claves_de_los_arboles(self):
        v = json.loads(generar.vectores_de(cargar_datos()))
        self.assertEqual(len(v["claves_de_arboles"]), 61)
        self.assertEqual(v["claves_de_arboles"][0], ["celta", "beth"])
        self.assertEqual(v["claves_de_arboles"][-1], ["nakshatra", "revati"])


class PruebasDeLosPaquetesDeRevision(unittest.TestCase):
    """revision/<idioma>.csv: todos los textos de un idioma, con el español y el inglés al lado, para una persona nativa."""

    @classmethod
    def setUpClass(cls):
        cls.datos = cargar_datos()
        cls.archivos = generar.esperados(cls.datos)

    def test_hay_un_paquete_por_idioma_con_todos_los_textos(self):
        esperadas = len(list(generar.textos_de(self.datos))) // len(generar.IDIOMAS)
        for codigo in generar.IDIOMAS:
            filas = list(csv.DictReader(io.StringIO(self.archivos[generar.SALIDA_REVISION / f"{codigo}.csv"])))
            self.assertEqual(len(filas), esperadas, codigo)
            self.assertEqual(list(filas[0]), ["donde", "es", "en", "texto", "correccion", "nota"], codigo)
            self.assertTrue(all(f["correccion"] == "" and f["nota"] == "" for f in filas), codigo)
            self.assertTrue(all(f["texto"].strip() for f in filas), codigo)

    def test_las_claves_no_se_repiten_y_el_texto_es_el_del_idioma(self):
        filas = list(csv.DictReader(io.StringIO(self.archivos[generar.SALIDA_REVISION / "sw.csv"])))
        claves = [f["donde"] for f in filas]
        self.assertEqual(len(claves), len(set(claves)))
        aries = next(f for f in filas if f["donde"] == "aries/nombres")
        self.assertEqual((aries["es"], aries["en"], aries["texto"]), ("Aries", "Aries", "Kondoo dume"))
        self.assertIn("espiritus/cualidades/proteccion", claves)
        self.assertIn("arboles/arboles/roble", claves)
        self.assertIn("numerologia/terminos/titulo", claves)

    def test_en_espanol_la_columna_texto_repite_la_suya(self):
        filas = list(csv.DictReader(io.StringIO(self.archivos[generar.SALIDA_REVISION / "es.csv"])))
        self.assertTrue(all(f["texto"] == f["es"] for f in filas))

    def test_los_paquetes_committeados_estan_al_dia(self):
        for codigo in generar.IDIOMAS:
            ruta = generar.SALIDA_REVISION / f"{codigo}.csv"
            self.assertEqual(ruta.read_text(encoding="utf-8"), self.archivos[ruta], codigo)
