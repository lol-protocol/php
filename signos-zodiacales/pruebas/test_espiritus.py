"""Los 72 ángeles y los 72 demonios, con su validación."""
from .apoyo import *  # noqa: F401,F403


class PruebasDeEspiritus(unittest.TestCase):
    """Los 72 ángeles del Shem ha-Mephorash y los 72 demonios de la Goetia."""

    @classmethod
    def setUpClass(cls):
        cls.esp = zodiaco.cargar_espiritus()
        cls.datos = cargar_datos()

    def test_los_datos_pasan_la_validacion(self):
        self.assertEqual(generar.validar_espiritus(self.esp), [])

    def test_son_72_de_cada_uno_con_sus_extremos_conocidos(self):
        a, d = self.esp["angeles"], self.esp["demonios"]
        self.assertEqual((len(a), len(d)), (72, 72))
        self.assertEqual((a[0]["nombre"], a[-1]["nombre"]), ("Vehuiah", "Mumiah"))
        self.assertEqual((d[0]["nombre"], d[-1]["nombre"]), ("Bael", "Andromalius"))
        self.assertEqual(self.esp["demonios"][8]["nombre"], "Paimon")  # el noveno, uno de los nueve reyes

    def test_los_demonios_traen_los_rangos_de_la_tradicion(self):
        rangos = [r for d in self.esp["demonios"] for r in d["rangos"]]
        self.assertEqual(rangos.count("rey"), 9)
        self.assertEqual(rangos.count("caballero"), 1)
        self.assertEqual([d["nombre"] for d in self.esp["demonios"] if "caballero" in d["rangos"]], ["Furcas"])
        self.assertEqual({r for r in rangos}, set(zodiaco.RANGOS))
        self.assertEqual(self.esp["demonios"][0]["legiones"], 66)   # Bael
        self.assertEqual(self.esp["demonios"][8]["legiones"], 200)  # Paimon

    def test_las_legiones_son_las_de_la_lista_de_wikipedia(self):
        # Comparadas una a una el 26/12/2026: cambiar una cifra pide volver a la fuente (ver el README).
        self.assertEqual([d["legiones"] for d in self.esp["demonios"]], [
            66, 31, 26, 30, 36, 10, 40, 30, 200, 50, 40, 60,
            85, 30, 60, 26, 60, 30, 30, 22, 36, 36, 26, 19,
            36, 30, 19, 26, 40, 29, 29, 72, 66, 26, 30, 26,
            20, 26, 40, 30, 30, 29, 50, 30, 36, 6, 37, 33,
            48, 20, 40, 36, 30, 30, 20, 26, 30, 36, 30, 36,
            33, 30, 30, 36, 30, 20, 29, 80, 30, 26, 36, 36,
        ])

    def test_los_coros_que_se_confundian_llevan_su_nombre(self):
        # Son vecinos y sus nombres se parecen: ya estuvieron cambiados de sitio en tres idiomas.
        for codigo, nombres in {
            "ko": ("역품천사", "능품천사", "권품천사"),
            "cs": ("Síly", "Mocnosti", "Knížata"),
            "vi": ("Dũng thần", "Quyền thần", "Lãnh thần"),
        }.items():
            claves = ("coro_virtudes", "coro_potestades", "coro_principados")
            self.assertEqual(tuple(self.esp["terminos"][c][codigo] for c in claves), nombres, codigo)

    def test_los_ids_no_se_repiten_ni_dentro_ni_entre_las_dos_listas(self):
        ids = [e["id"] for e in self.esp["angeles"] + self.esp["demonios"]]
        self.assertEqual(len(ids), len(set(ids)))

    def test_cada_signo_tiene_seis_tramos_seguidos_que_cubren_sus_fechas(self):
        for s in (x for x in self.datos["signos"] if x["tipo"] == "occidental"):
            tramos = zodiaco.tramos_de_espiritus(s["id"])
            self.assertEqual(len(tramos), 6, s["id"])
            self.assertEqual(tramos[0][0], s["tropical"]["desde"], s["id"])
            self.assertEqual(tramos[-1][1], s["tropical"]["hasta"], s["id"])
            dias = [(zodiaco._dia_del_anio(hasta) - zodiaco._dia_del_anio(desde)) % 365 + 1 for desde, hasta in tramos]
            for (_, hasta), (desde, _) in zip(tramos, tramos[1:]):
                self.assertEqual(zodiaco._dia_del_anio(desde), zodiaco._dia_del_anio(hasta) % 365 + 1,
                                 f"{s['id']}: un tramo no empieza donde acabó el anterior")
            largo_del_signo = (zodiaco._dia_del_anio(s["tropical"]["hasta"]) - zodiaco._dia_del_anio(s["tropical"]["desde"])) % 365 + 1
            self.assertEqual(sum(dias), largo_del_signo, s["id"])
            self.assertTrue(4 <= min(dias) and max(dias) <= 6, f"{s['id']}: {dias}")

    def test_los_angeles_de_fechas_conocidas(self):
        casos = {
            (2025, 3, 21): (1, "Vehuiah"), (2025, 3, 25): (1, "Vehuiah"), (2025, 3, 26): (2, "Jeliel"),
            (1990, 4, 3): (3, "Sitael"), (2025, 3, 20): (72, "Mumiah"), (2025, 12, 31): (56, "Poyel"),
            (2024, 2, 29): (68, "Habuhiah"), (2025, 2, 28): (68, "Habuhiah"),
        }
        for (a, m, d), (numero, nombre) in casos.items():
            x = zodiaco.angel_de_fecha(datetime.date(a, m, d))
            self.assertEqual((x["angel"]["numero"], x["angel"]["nombre"]), (numero, nombre), (a, m, d))

    def test_el_demonio_de_una_fecha_tiene_el_numero_de_su_angel(self):
        for dia in dias_del_anio_bisiesto():
            self.assertEqual(zodiaco.demonio_de_fecha(dia)["demonio"]["numero"], zodiaco.angel_de_fecha(dia)["angel"]["numero"], dia)
        x = zodiaco.demonio_de_fecha(datetime.date(2025, 3, 21))
        self.assertEqual((x["demonio"]["nombre"], x["signo"]["id"], x["tramo"]), ("Bael", "aries", [[3, 21], [3, 25]]))

    def test_de_un_equinoccio_al_siguiente_salen_los_72_en_orden(self):
        dia, vistos = datetime.date(2025, 3, 21), []
        while dia <= datetime.date(2026, 3, 20):
            n = zodiaco.angel_de_fecha(dia)["angel"]["numero"]
            if not vistos or vistos[-1] != n:
                vistos.append(n)
            dia += datetime.timedelta(days=1)
        self.assertEqual(vistos, list(range(1, 73)))

    def test_el_coro_va_de_ocho_en_ocho(self):
        self.assertEqual(zodiaco.angel_de_fecha(datetime.date(2025, 3, 21))["coro"], "serafines")
        self.assertEqual(zodiaco.angel_de_fecha(datetime.date(2025, 3, 20))["coro"], "angeles")
        self.assertIs(zodiaco.CHOROS, zodiaco.COROS)  # el nombre viejo, mal escrito, sigue valiendo
        coros = [zodiaco.COROS[(n - 1) // 8] for n in range(1, 73)]
        self.assertEqual([coros.count(c) for c in zodiaco.COROS], [8] * 9)
        # 33 a 40, Potestades; 41 a 48, Virtudes (hasta 1.5.1 estaban al revés).
        self.assertEqual([coros[n - 1] for n in (33, 40, 41, 48)], ["potestades", "potestades", "virtudes", "virtudes"])

    def test_las_consultas_por_fecha_rechazan_lo_que_no_es_una_fecha(self):
        for funcion in (zodiaco.angel_de_fecha, zodiaco.demonio_de_fecha):
            with self.assertRaises(TypeError):
                funcion("2025-03-21")

    def test_los_tramos_rechazan_un_signo_chino_y_un_anio_que_no_es_int(self):
        with self.assertRaises(ValueError):
            zodiaco.tramos_de_espiritus("rata")
        with self.assertRaises(TypeError):
            zodiaco.tramos_de_espiritus("aries", "2025")

    def test_las_cualidades_se_dicen_en_cada_idioma(self):
        self.assertEqual(zodiaco.cualidades_de("angel", 3, "es"), "Construcción, protección, nobleza")
        self.assertEqual(zodiaco.cualidades_de("demonio", 1, "en"), "Invisibility, wisdom")
        self.assertEqual(zodiaco.cualidades_de("angel", 1, "de"), "Wille, Anfänge, Energie")
        self.assertEqual(zodiaco.cualidades_de("angel", 1, "ar"), "إرادة، بدايات، طاقة")  # coma árabe
        self.assertEqual(zodiaco.cualidades_de("angel", 1, "ja"), "意志、始まり、活力")      # coma japonesa

    def test_la_primera_letra_en_turco_es_la_i_con_punto(self):
        # «irade» (voluntad) empieza por i: en turco la mayúscula es İ, no I.
        self.assertTrue(zodiaco.cualidades_de("angel", 1, "tr").startswith("İrade"))

    def test_todas_las_cualidades_salen_en_los_30_idiomas(self):
        for tipo in zodiaco.TIPOS_DE_ESPIRITU:
            for n in range(1, 73):
                for codigo in generar.IDIOMAS:
                    self.assertTrue(zodiaco.cualidades_de(tipo, n, codigo).strip(), (tipo, n, codigo))

    def test_ninguna_ficha_repite_una_cualidad_al_traducirla(self):
        # Dos conceptos distintos en español (fidelidad y lealtad, disciplina y orden)
        # pueden caer en la misma palabra en un idioma: la ficha diría «lealtad, lealtad».
        datos = zodiaco.cargar_espiritus()
        for lista in ("angeles", "demonios"):
            for entrada in datos[lista]:
                for codigo in generar.IDIOMAS:
                    palabras = [datos["cualidades"][c][codigo].strip().lower() for c in entrada["cualidades"]]
                    self.assertEqual(len(palabras), len(set(palabras)), (lista, entrada["numero"], codigo, palabras))

    def test_espiritu_por_nombre_encuentra_el_nombre_y_sus_alias(self):
        for consulta, tipo, numero in (("Sitael", "angel", 3), ("sitael", "angel", 3), ("Jelial", "angel", 2), ("JELIEL", "angel", 2),
                                       ("Nith Haiah", "angel", 25), ("Nith-Haiah", "angel", 25), ("Valefar", "demonio", 6),
                                       ("Sámigina", "demonio", 4), ("glasya labolas", "demonio", 25)):
            encontrado = zodiaco.espiritu_por_nombre(consulta)
            self.assertEqual((encontrado["tipo"], encontrado["entrada"]["numero"]), (tipo, numero), consulta)

    def test_espiritu_por_nombre_sin_resultado_y_con_tipo_invalido(self):
        for consulta in ("Nadie", "", "   ", "---", "Jeliell"):
            self.assertIsNone(zodiaco.espiritu_por_nombre(consulta), repr(consulta))
        for invalido in (1, None, ["Sitael"], b"Sitael"):
            with self.assertRaises(TypeError):
                zodiaco.espiritu_por_nombre(invalido)

    def test_espiritu_por_nombre_devuelve_una_copia(self):
        zodiaco.espiritu_por_nombre("Sitael")["entrada"]["nombre"] = "roto"
        self.assertEqual(zodiaco.espiritu_por_nombre("Sitael")["entrada"]["nombre"], "Sitael")

    def test_cada_nombre_y_alias_lleva_a_su_propia_entrada(self):
        for lista, tipo in (("angeles", "angel"), ("demonios", "demonio")):
            for e in zodiaco.cargar_espiritus()[lista]:
                for nombre in [e["nombre"], *e.get("alias", [])]:
                    encontrado = zodiaco.espiritu_por_nombre(nombre)
                    self.assertEqual((encontrado["tipo"], encontrado["entrada"]["numero"]), (tipo, e["numero"]), nombre)

    def test_cualidades_rechaza_entradas_no_validas(self):
        for args, error in ((("arcangel", 1, "es"), ValueError), (("angel", 0, "es"), ValueError),
                            (("angel", 73, "es"), ValueError), (("angel", 1, "xx"), ValueError),
                            (("angel", "1", "es"), TypeError), (("angel", True, "es"), TypeError)):
            with self.assertRaises(error):
                zodiaco.cualidades_de(*args)

    def test_cada_ficha_trae_las_dos_tablas_con_72_filas(self):
        for codigo in generar.IDIOMAS:
            ficha = generar.ficha_de(self.datos, codigo)
            # Solo las dos tablas de los 72: desde su primer título hasta el del calendario celta.
            tramo = ficha[ficha.index(self.esp["terminos"]["angeles_titulo"][codigo]):
                          ficha.index(zodiaco.cargar_arboles()["terminos"]["celta_titulo"][codigo])]
            filas = [l for l in tramo.splitlines() if re.match(r"\| \d+ \|", l)]
            self.assertEqual(len(filas), 144, codigo)
            self.assertIn(self.esp["terminos"]["angeles_nota"][codigo], ficha, codigo)
            self.assertIn(self.esp["terminos"]["demonios_nota"][codigo], ficha, codigo)

    def test_la_ficha_en_espanol_trae_una_fila_conocida_de_cada_tabla(self):
        ficha = generar.ficha_de(self.datos, "es")
        self.assertIn("| 1 | Vehuiah | Serafines | 21/03 – 25/03 | Voluntad, comienzos, energía |", ficha)
        self.assertIn("| 17 | Botis | Presidente / Conde | 60 | 11/06 – 15/06 |", ficha)
        self.assertIn("| 3 | Vassago | Príncipe | 26 | 31/03 – 04/04 |", ficha)

    def test_las_tablas_van_dentro_del_bloque_de_derecha_a_izquierda(self):
        ficha = generar.ficha_de(self.datos, "ar")
        self.assertLess(ficha.index('<div dir="rtl"'), ficha.index(self.esp["terminos"]["angeles_titulo"]["ar"]))
        self.assertLess(ficha.index(self.esp["terminos"]["demonios_titulo"]["ar"]), ficha.index("</div>"))


class PruebasDeValidacionDeEspiritus(PruebasDeUnValidador):
    def setUp(self):
        self.esp = copy.deepcopy(zodiaco.cargar_espiritus())

    def validar(self):
        return generar.validar_espiritus(self.esp)

    def test_detecta_un_angel_que_falta(self):
        del self.esp["angeles"][10]
        self.assertDetecta("espiritus/angeles: tienen que ser 72")

    def test_detecta_numeros_desordenados(self):
        self.esp["demonios"][0]["numero"], self.esp["demonios"][1]["numero"] = 2, 1
        self.assertDetecta("espiritus/demonios: tienen que ser 72")

    def test_detecta_una_cualidad_que_no_esta_en_el_glosario(self):
        self.esp["angeles"][0]["cualidades"].append("inventada")
        self.assertDetecta("'inventada' no está en el glosario")

    def test_detecta_dos_cualidades_de_una_ficha_que_se_dicen_igual(self):
        self.esp["cualidades"]["lealtad"]["fa"] = self.esp["cualidades"]["fidelidad"]["fa"]
        self.assertDetecta("'fidelidad' y 'lealtad' se dicen igual en fa")

    def test_detecta_un_alias_que_ya_es_de_otro(self):
        self.esp["angeles"][0]["alias"] = [self.esp["angeles"][1]["nombre"]]
        self.assertDetecta("ya es de")
        self.esp["angeles"][0]["alias"] = [self.esp["demonios"][0]["nombre"]]
        self.assertDetecta("ya es de")

    def test_detecta_un_alias_que_no_es_una_lista_de_nombres(self):
        for malo in ("Sitael", [1], [""], ["---"]):
            self.esp["angeles"][2]["alias"] = malo
            self.assertDetecta("alias es una lista de nombres", malo)

    def test_un_alias_valido_no_da_errores(self):
        self.esp["angeles"][0]["alias"] = ["Vehu-Iah"]
        self.assertEqual(generar.validar_espiritus(self.esp), [])

    def test_detecta_una_cualidad_que_nadie_usa(self):
        self.esp["cualidades"]["sobrante"] = dict(self.esp["cualidades"]["amor"])
        self.assertDetecta("espiritus/cualidades/sobrante: nadie la usa")

    def test_detecta_una_cualidad_sin_un_idioma(self):
        del self.esp["cualidades"]["amor"]["sw"]
        self.assertDetecta("espiritus/cualidades/amor: no tiene exactamente")

    def test_detecta_un_texto_vacio(self):
        self.esp["cualidades"]["amor"]["fi"] = "  "
        self.assertDetecta("espiritus/cualidades/amor/fi")

    def test_detecta_un_termino_que_falta(self):
        del self.esp["terminos"]["rango_rey"]
        self.assertDetecta("espiritus/terminos")

    def test_detecta_un_rango_desconocido_y_legiones_invalidas(self):
        self.esp["demonios"][0]["rangos"] = ["emperador"]
        self.assertDetecta("espiritus/demonios/1: rangos")
        self.esp["demonios"][0]["rangos"] = ["rey"]
        self.esp["demonios"][0]["legiones"] = 0
        self.assertDetecta("espiritus/demonios/1: legiones")
        self.esp["demonios"][0]["legiones"] = None
        self.assertEqual([e for e in self.validar() if "legiones" in e], [])

    def test_detecta_ids_repetidos_y_cualidades_repetidas(self):
        self.esp["angeles"][1]["id"] = self.esp["angeles"][0]["id"]
        self.assertDetecta("ids repetidos")
        self.esp["angeles"][1]["id"] = "jeliel"
        self.esp["angeles"][0]["cualidades"] = ["amor", "amor"]
        self.assertDetecta("espiritus/angeles/1: de 1 a 5 cualidades")
