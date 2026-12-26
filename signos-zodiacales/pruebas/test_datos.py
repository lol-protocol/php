"""Los datos de signos.json, las consultas de zodiaco.py, su validación y el CHANGELOG."""
from .apoyo import *  # noqa: F401,F403


class PruebasDeDatos(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.datos = cargar_datos()
        cls.signos = cls.datos["signos"]
        cls.occidentales = signos_de("occidental", cls.datos)
        cls.chinos = signos_de("chino", cls.datos)

    def test_los_datos_pasan_la_validacion(self):
        self.assertEqual(generar.validar_signos(self.datos), [])

    def test_hay_doce_signos_de_cada_tipo(self):
        self.assertEqual(len(self.occidentales), 12)
        self.assertEqual(len(self.chinos), 12)

    def test_son_treinta_idiomas(self):
        self.assertEqual(len(generar.IDIOMAS), 30)

    def test_los_dos_zodiacos_cubren_el_anio_sin_huecos_ni_solapes(self):
        # Se recorre 2024, que es bisiesto: el 29 de febrero también tiene que caer en un signo.
        for sistema in zodiaco.SISTEMAS:
            for dia in dias_del_anio_bisiesto():
                clave = zodiaco._mes_dia(dia)
                donde = [s["id"] for s in self.occidentales
                         if zodiaco._en_rango(clave, s[sistema]["desde"], s[sistema]["hasta"])]
                self.assertEqual(len(donde), 1, f"{sistema} {dia:%d/%m}: {donde or 'ningún signo'}")

    def test_el_sideral_va_unos_veinticuatro_dias_detras_del_tropical(self):
        for s in self.occidentales:
            tropical = datetime.date(2024, *s["tropical"]["desde"])
            sideral = datetime.date(2024, *s["sideral"]["desde"])
            if sideral < tropical:  # Capricornio sideral empieza en enero del año siguiente
                sideral = sideral.replace(year=2025)
            self.assertTrue(20 <= (sideral - tropical).days <= 27, s["id"])

    def test_los_simbolos_son_los_doce_del_zodiaco_en_orden(self):
        self.assertEqual("".join(s["simbolo"] for s in self.occidentales), "♈♉♊♋♌♍♎♏♐♑♒♓")

    def test_las_ramas_terrestres_van_en_orden(self):
        self.assertEqual("".join(s["rama"]["hanzi"] for s in self.chinos), "子丑寅卯辰巳午未申酉戌亥")

    def test_el_elemento_fijo_de_cada_animal_es_el_de_su_rama(self):
        self.assertEqual([s["elemento"] for s in self.chinos],
                         ["agua", "tierra", "madera", "madera", "tierra", "fuego", "fuego", "tierra", "metal", "metal", "tierra", "agua"])

    def test_los_troncos_celestes_van_en_orden(self):
        self.assertEqual("".join(t["hanzi"] for t in self.datos["troncos"]), "甲乙丙丁戊己庚辛壬癸")

    def test_cada_elemento_occidental_tiene_tres_signos_y_cada_modalidad_cuatro(self):
        por_elemento, por_modalidad = {}, {}
        for s in self.occidentales:
            por_elemento.setdefault(s["elemento"], []).append(s["id"])
            por_modalidad.setdefault(s["modalidad"], []).append(s["id"])
        self.assertEqual({k: len(v) for k, v in por_elemento.items()}, {"fuego": 3, "tierra": 3, "aire": 3, "agua": 3})
        self.assertEqual({k: len(v) for k, v in por_modalidad.items()}, {"cardinal": 4, "fijo": 4, "mutable": 4})

    def test_elemento_y_modalidad_no_se_repiten_en_un_signo_occidental(self):
        pares = {(s["elemento"], s["modalidad"]) for s in self.occidentales}
        self.assertEqual(len(pares), 12)

    def test_el_horoscopo_chino_alterna_yang_y_yin(self):
        self.assertEqual([s["polaridad"] for s in self.chinos], ["yang", "yin"] * 6)

    def test_los_textos_largos_son_mas_largos_que_los_cortos(self):
        for s in self.signos:
            for codigo in generar.IDIOMAS:
                self.assertGreater(len(s["descripciones_largas"][codigo]), len(s["descripciones"][codigo]),
                                   f"{s['id']}/{codigo}")

    def test_cada_texto_esta_en_el_alfabeto_de_su_idioma(self):
        for donde, codigo, texto in textos_de(self.datos):
            if codigo in ALFABETOS:
                self.assertRegex(texto, ALFABETOS[codigo], f"{donde}/{codigo}: {texto[:40]}")
            else:
                self.assertNotRegex(texto, NO_LATINO, f"{donde}/{codigo}: {texto[:40]}")
            if codigo == "zh":
                self.assertNotRegex(texto, r"[぀-ヿ]", f"{donde}/zh tiene kana: {texto[:40]}")

    def test_las_descripciones_en_espanol_no_describen_a_la_persona_con_adjetivos(self):
        # Rasgos como sustantivos, sin «valiente, impulsivo» que marque el género de quien lee.
        # Son los adjetivos con género que usaban las descripciones antes de pasarlas a sustantivos.
        # Quedan fuera los que acompañan a un sustantivo (espíritu competitivo, talento artístico).
        con_genero = re.compile(
            r"\b(impulsiv|comunicativ|protector|generos|carismátic|analític|detallista|diplomátic|intens|"
            r"intuitiv|aventurer|disciplinad|ambicios|humanitari|empátic|soñador|astut|ingenios|trabajador|"
            r"apasionad|enérgic|afortunad|sabi|reservad|divertid|organizad|honest|observador|"
            r"just|sincer|afectuos|creativ|lo describe|la describe)(o|a|os|as|e|es)?\b",
            re.IGNORECASE,
        )
        for s in self.signos:
            for campo in ("descripciones", "descripciones_largas"):
                texto = s[campo]["es"]
                self.assertIsNone(con_genero.search(texto), f"{s['id']}/{campo}: {texto}")
            self.assertTrue(s["descripciones_largas"]["es"].startswith("Signo "), s["id"])


class PruebasDeConsultas(unittest.TestCase):
    def test_signo_tropical_en_fechas_conocidas(self):
        casos = {
            (2024, 3, 21): "aries", (2024, 4, 19): "aries", (2024, 4, 20): "tauro",
            (2024, 2, 29): "piscis", (2024, 12, 22): "capricornio", (2025, 1, 19): "capricornio",
            (2025, 1, 20): "acuario", (2024, 8, 1): "leo",
        }
        for fecha, esperado in casos.items():
            self.assertEqual(zodiaco.signo_occidental(datetime.date(*fecha))["id"], esperado, fecha)

    def test_signo_sideral_en_fechas_conocidas(self):
        casos = {(2024, 4, 14): "aries", (2024, 4, 13): "piscis", (2024, 1, 13): "sagitario",
                 (2024, 1, 14): "capricornio", (2024, 3, 21): "piscis"}
        for fecha, esperado in casos.items():
            self.assertEqual(zodiaco.signo_occidental(datetime.date(*fecha), sistema="sideral")["id"], esperado, fecha)

    def test_signo_acepta_datetime(self):
        self.assertEqual(zodiaco.signo_occidental(datetime.datetime(2024, 7, 30, 23, 59))["id"], "leo")

    def test_signo_rechaza_entradas_no_validas(self):
        with self.assertRaises(TypeError):
            zodiaco.signo_occidental("2024-03-21")
        with self.assertRaises(ValueError):
            zodiaco.signo_occidental(datetime.date(2024, 3, 21), sistema="vedico")

    def test_animal_y_elemento_del_anio_en_anios_conocidos(self):
        casos = {
            1900: ("rata", "metal", "庚子"), 1984: ("rata", "madera", "甲子"), 2020: ("rata", "metal", "庚子"),
            2024: ("dragon", "madera", "甲辰"), 2025: ("serpiente", "madera", "乙巳"),
            2026: ("caballo", "fuego", "丙午"), 1966: ("caballo", "fuego", "丙午"),
        }
        for anio, (animal, elemento, nombre) in casos.items():
            r = zodiaco.animal_chino(anio)
            self.assertEqual(r["signo"]["id"], animal, anio)
            self.assertEqual(r["elemento_del_anio"], elemento, anio)
            self.assertEqual(r["tronco"]["hanzi"] + r["signo"]["rama"]["hanzi"], nombre, anio)

    def test_el_ciclo_se_repite_cada_sesenta_anios_y_sirve_antes_del_anio_uno(self):
        for anio in (-500, 4, 1924, 2043, 3000):
            a, b = zodiaco.animal_chino(anio), zodiaco.animal_chino(anio + 60)
            self.assertEqual((a["signo"]["id"], a["tronco"]["hanzi"]), (b["signo"]["id"], b["tronco"]["hanzi"]))

    def test_la_polaridad_del_anio_coincide_con_la_del_animal(self):
        for anio in range(1900, 1960):
            r = zodiaco.animal_chino(anio)
            self.assertEqual(r["polaridad"], r["signo"]["polaridad"], anio)

    def test_animal_rechaza_entradas_no_validas(self):
        for malo in ("2024", 2024.0, True):
            with self.assertRaises(TypeError):
                zodiaco.animal_chino(malo)

    def test_anios_del_animal(self):
        self.assertEqual(zodiaco.anios_del_animal("caballo", 2000, 2030), [2002, 2014, 2026])
        with self.assertRaises(ValueError):
            zodiaco.anios_del_animal("unicornio", 2000, 2030)

    def test_version_y_revision(self):
        self.assertRegex(zodiaco.version(), r"^\d+\.\d+\.\d+$")
        self.assertEqual(zodiaco.revision("es")["estado"], "sin_revisar")
        with self.assertRaises(ValueError):
            zodiaco.revision("xx")


class PruebasDeValidacion(PruebasDeUnValidador):
    """validar_signos() tiene que atrapar datos rotos, no solo aprobar los buenos."""

    def setUp(self):
        self.datos = copy.deepcopy(cargar_datos())

    def validar(self):
        return generar.validar_signos(self.datos)

    def test_detecta_un_idioma_que_falta(self):
        del self.datos["signos"][0]["nombres"]["da"]
        self.assertDetecta("nombres")

    def test_detecta_signos_en_otro_orden(self):
        signos = self.datos["signos"]
        signos[0], signos[1] = signos[1], signos[0]
        self.assertDetecta("signos/tropical: el que empieza el 21/03 no sigue al anterior")

    def test_detecta_una_plantilla_con_un_campo_que_no_existe(self):
        self.datos["nombres_del_ciclo"]["es"]["plantilla"] = "{animal} de {elemento} {tronco}"
        self.assertDetecta("la plantilla usa campos que no existen: ['tronco']")

    def test_detecta_una_elision_que_no_es_true_ni_false(self):
        self.datos["nombres_del_ciclo"]["fr"]["elision"] = "no"
        self.assertDetecta("idiomatica y elision tienen que ser true o false")

    def test_detecta_un_texto_vacio(self):
        self.datos["signos"][3]["descripciones"]["es"] = "  "
        self.assertDetecta("vacío")

    def test_detecta_una_fecha_que_no_existe(self):
        self.datos["signos"][0]["tropical"]["desde"] = [2, 31]
        self.assertDetecta("tropical")

    def test_detecta_una_fecha_en_texto(self):
        self.datos["signos"][0]["sideral"]["hasta"] = "14/05"
        self.assertDetecta("sideral")

    def test_detecta_un_simbolo_que_falta(self):
        del self.datos["signos"][0]["simbolo"]
        self.assertDetecta("simbolo")

    def test_detecta_una_rama_sin_hanzi(self):
        chino = signos_de("chino", self.datos)[0]
        chino["rama"] = {"pinyin": "Zi"}
        self.assertDetecta("rama")

    def test_detecta_troncos_mal_ordenados(self):
        t = self.datos["troncos"]
        t[0], t[2] = t[2], t[0]
        self.assertDetecta("troncos")

    def test_detecta_una_linea_a_una_estrella_inexistente(self):
        self.datos["signos"][0]["constelacion"]["lineas"].append([0, 99])
        self.assertDetecta("no existe")

    def test_detecta_una_estrella_fuera_del_cuadro(self):
        self.datos["signos"][0]["constelacion"]["estrellas"][0] = [250, 10]
        self.assertDetecta("fuera del cuadro")

    def test_detecta_un_elemento_invalido(self):
        self.datos["signos"][0]["elemento"] = "plasma"
        self.assertDetecta("elemento")

    def test_detecta_una_figura_vacia(self):
        self.datos["signos"][0]["figura"] = []
        self.assertDetecta("figura")

    def test_detecta_un_termino_sin_traducir(self):
        del self.datos["terminos"]["fuego"]["ja"]
        self.assertDetecta("terminos/fuego")

    def test_detecta_ids_repetidos(self):
        self.datos["signos"][1]["id"] = self.datos["signos"][0]["id"]
        self.assertDetecta("repetidos")


    def test_detecta_una_version_mal_escrita(self):
        for mala in ("1.1", "v1.1.0", "", "1.1.0-beta"):
            self.datos["version"] = mala
            self.assertDetecta("version:", mala)

    def test_detecta_un_idioma_sin_estado_de_revision(self):
        del self.datos["revision"]["sw"]
        self.assertDetecta("revision: no tiene exactamente")

    def test_detecta_un_estado_de_revision_desconocido(self):
        self.datos["revision"]["es"]["estado"] = "casi_revisado"
        self.assertDetecta("revision/es")

    def test_un_idioma_revisado_necesita_quien_y_cuando(self):
        self.datos["revision"]["es"] = {"estado": "revisado"}
        self.assertDetecta("revision/es")
        self.datos["revision"]["es"] = {"estado": "revisado", "por": "Ana", "fecha": "2026-13-01"}
        self.assertDetecta("revision/es")
        self.datos["revision"]["es"] = {"estado": "revisado", "por": "  ", "fecha": "2026-10-26"}
        self.assertDetecta("revision/es")

    def test_un_idioma_revisado_completo_es_valido(self):
        self.datos["revision"]["es"] = {"estado": "revisado", "por": "Ana", "fecha": "2026-10-26"}
        self.assertEqual(generar.validar_signos(self.datos), [])
        self.assertIn("Revisada por Ana (2026-10-26)", generar.indice_de(self.datos))
        self.assertIn("Traducción revisada por Ana el 2026-10-26.", generar.ficha_de(self.datos, "es"))

    def test_un_idioma_revisado_no_rompe_el_indice_ni_lleva_mas_campos(self):
        self.datos["revision"]["es"] = {"estado": "revisado", "por": "Ana | Luz", "fecha": "2026-10-26"}
        self.assertIn("Revisada por Ana \\| Luz (2026-10-26)", generar.indice_de(self.datos))
        self.datos["revision"]["es"]["nota"] = "x"
        self.assertTrue(any("['nota']" in e for e in generar.validar_signos(self.datos)))

    def test_sin_revisar_no_lleva_mas_campos(self):
        self.datos["revision"]["es"] = {"estado": "sin_revisar", "por": "Ana"}
        self.assertDetecta("revision/es")


class PruebasDelChangelog(unittest.TestCase):
    def test_el_changelog_real_coincide_con_la_version_de_los_datos(self):
        self.assertEqual(generar.validar_changelog(generar.CHANGELOG.read_text(encoding="utf-8"), zodiaco.version()), [])

    def test_detecta_una_version_que_no_esta_arriba(self):
        texto = "## [1.0.0] - 2026-10-24\n\n## [0.9.0] - 2026-10-01\n"
        self.assertTrue(generar.validar_changelog(texto, "1.1.0"))

    def test_detecta_versiones_desordenadas_o_repetidas(self):
        self.assertTrue(generar.validar_changelog("## [1.0.0] - 2026-10-24\n## [1.1.0] - 2026-10-26\n", "1.0.0"))
        self.assertTrue(generar.validar_changelog("## [1.0.0] - 2026-10-24\n## [1.0.0] - 2026-10-20\n", "1.0.0"))

    def test_detecta_un_changelog_vacio_o_con_fecha_imposible(self):
        self.assertTrue(generar.validar_changelog("# Historial\n", "1.0.0"))
        self.assertTrue(generar.validar_changelog("## [1.0.0] - 2026-02-30\n", "1.0.0"))

    def test_un_changelog_bien_hecho_pasa(self):
        self.assertEqual(generar.validar_changelog("## [1.1.0] - 2026-10-26\n## [1.0.0] - 2026-10-24\n", "1.1.0"), [])
