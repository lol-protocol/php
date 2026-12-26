"""El calendario celta, el horóscopo de los árboles y los árboles de los nakshatras, con su validación."""
from .apoyo import *  # noqa: F401,F403


class PruebasDeArboles(unittest.TestCase):
    """El calendario celta, el horóscopo de los árboles y los árboles de los 27 nakshatras."""

    @classmethod
    def setUpClass(cls):
        cls.arb = zodiaco.cargar_arboles()
        cls.esp = zodiaco.cargar_espiritus()

    def test_los_datos_pasan_la_validacion(self):
        self.assertEqual(generar.validar_arboles(self.arb, self.esp), [])

    def test_el_calendario_celta_tiene_13_meses_y_el_23_de_diciembre_aparte(self):
        meses = self.arb["calendario_celta"]["meses"]
        self.assertEqual([m["ogham"] for m in meses], ["Beth", "Luis", "Nion", "Fearn", "Saille", "Uath", "Duir", "Tinne",
                                                       "Coll", "Muin", "Gort", "Ngetal", "Ruis"])
        self.assertEqual([m["arbol"] for m in meses[:3]], ["abedul", "serbal", "fresno"])
        self.assertEqual(self.arb["calendario_celta"]["dia_sin_arbol"], [12, 23])

    def test_el_celta_en_fechas_conocidas(self):
        casos = {(2025, 12, 24): "beth", (2026, 1, 20): "beth", (2026, 1, 21): "luis", (2025, 6, 10): "duir",
                 (2025, 12, 22): "ruis", (2024, 2, 29): "nion", (1990, 4, 3): "fearn"}
        for (a, m, d), mes in casos.items():
            self.assertEqual(zodiaco.arbol_celta(datetime.date(a, m, d))["mes"]["id"], mes, (a, m, d))
        self.assertIsNone(zodiaco.arbol_celta(datetime.date(2025, 12, 23)))

    def test_cada_dia_cae_en_un_mes_celta_salvo_el_23_de_diciembre_y_cada_mes_dura_28_dias(self):
        cuenta = {}
        for dia in (datetime.date(2025, 1, 1) + datetime.timedelta(days=n) for n in range(365)):
            r = zodiaco.arbol_celta(dia)
            if zodiaco._mes_dia(dia) == (12, 23):
                self.assertIsNone(r)
            else:
                cuenta[r["mes"]["id"]] = cuenta.get(r["mes"]["id"], 0) + 1
        self.assertEqual(set(cuenta.values()), {28})
        self.assertEqual(len(cuenta), 13)

    def test_el_horoscopo_tiene_21_arboles_y_cubre_cada_dia_una_sola_vez(self):
        self.assertEqual(len(self.arb["horoscopo"]), 21)
        for dia in dias_del_anio_bisiesto():
            h = zodiaco.arbol_de_fecha(dia)
            self.assertTrue(zodiaco._en_rango(zodiaco._mes_dia(dia), h["tramo"][0], h["tramo"][1]), dia)

    def test_los_cuatro_arboles_de_un_solo_dia_son_los_de_los_equinoccios_y_los_solsticios(self):
        casos = {(3, 21): "roble", (6, 24): "abedul", (9, 23): "olivo", (12, 22): "haya"}
        for (m, d), arbol in casos.items():
            r = zodiaco.arbol_de_fecha(datetime.date(2025, m, d))
            self.assertEqual((r["arbol"]["id"], r["tramo"]), (arbol, [[m, d], [m, d]]), (m, d))
        unicos = [h["arbol"] for h in self.arb["horoscopo"] if h["tramos"][0][0] == h["tramos"][0][1] and len(h["tramos"]) == 1]
        self.assertEqual(sorted(unicos), ["abedul", "haya", "olivo", "roble"])

    def test_el_horoscopo_en_fechas_conocidas(self):
        casos = {(2025, 1, 1): "manzano", (2025, 1, 2): "abeto", (2024, 2, 29): "pino", (2025, 5, 10): "alamo",
                 (2025, 7, 10): "abeto", (2025, 12, 31): "manzano", (1990, 4, 3): "serbal", (2025, 8, 10): "alamo"}
        for (a, m, d), arbol in casos.items():
            self.assertEqual(zodiaco.arbol_de_fecha(datetime.date(a, m, d))["arbol"]["id"], arbol, (a, m, d))
        self.assertEqual(len(self.arb["horoscopo"][3]["tramos"]), 3)  # el álamo, en tres tramos

    def test_los_arboles_traen_nombre_cientifico_y_30_idiomas(self):
        a = zodiaco.arbol_celta(datetime.date(2025, 6, 10))["arbol"]
        self.assertEqual((a["id"], a["cientifico"], a["nombres"]["en"], a["nombres"]["de"]), ("roble", "Quercus robur", "oak", "Eiche"))
        self.assertEqual(set(a["nombres"]), set(generar.IDIOMAS))

    def test_hay_27_nakshatras_y_en_12_las_fuentes_no_coinciden(self):
        naks = self.arb["nakshatras"]
        self.assertEqual([n["numero"] for n in naks], list(range(1, 28)))
        self.assertEqual((naks[0]["nombre"], naks[-1]["nombre"]), ("Ashwini", "Revati"))
        self.assertEqual(sum(n["variable"] for n in naks), 12)
        self.assertFalse(naks[7]["variable"])  # Pushya: el peepal, que no se discute
        self.assertEqual((naks[7]["arbol"], naks[7]["cientifico"]), ("Peepal", "Ficus religiosa"))

    def test_la_longitud_de_la_luna_coincide_con_el_ejemplo_de_meeus(self):
        # Meeus, ej. 47.a: 12/04/1992 a las 0 h TD, 133,1627°. Aquí el instante es UTC, ~1 minuto de diferencia (0,009°).
        lon = zodiaco.longitud_de_la_luna(datetime.datetime(1992, 4, 12, tzinfo=datetime.timezone.utc))
        self.assertAlmostEqual(lon, 133.1627, delta=0.02)

    def test_la_luna_en_una_luna_nueva_y_una_llena_conocidas(self):
        # Luna nueva del 6/01/2000 a las 18:14 UTC: la Luna y el Sol en la misma longitud (≈ 285,3°).
        nueva = zodiaco.longitud_de_la_luna(datetime.datetime(2000, 1, 6, 18, 14, tzinfo=datetime.timezone.utc))
        self.assertAlmostEqual(nueva, 285.3, delta=0.7)
        # Luna llena del 21/01/2000 a las 04:40 UTC: 180° más allá (≈ 120,9° - Sol en 300,9°).
        llena = zodiaco.longitud_de_la_luna(datetime.datetime(2000, 1, 21, 4, 40, tzinfo=datetime.timezone.utc))
        self.assertAlmostEqual(llena, 120.9, delta=0.7)

    def test_el_nakshatra_de_un_instante_conocido(self):
        n = zodiaco.nakshatra_de_instante(datetime.datetime(1992, 4, 12, tzinfo=datetime.timezone.utc))
        self.assertEqual((n["nakshatra"]["nombre"], n["nakshatra"]["arbol"]), ("Ashlesha", "Nagkesar"))
        self.assertAlmostEqual(n["longitud_sideral"], 109.4, delta=0.1)  # Ashlesha va de 106,67° a 120°

    def test_la_luna_recorre_los_27_nakshatras_en_orden_y_cada_uno_dura_de_20_a_29_horas(self):
        inicio = datetime.datetime(2025, 1, 1, tzinfo=datetime.timezone.utc)
        anterior, duraciones, horas, cambios = None, [], 0, 0
        for h in range(0, 24 * 60):
            n = zodiaco.nakshatra_de_instante(inicio + datetime.timedelta(hours=h))["nakshatra"]["numero"]
            if anterior is None:
                anterior = n
            elif n != anterior:
                self.assertEqual(n, anterior % 27 + 1, f"salto de {anterior} a {n}")
                cambios += 1
                if cambios > 1:  # el primero empezó antes de la ventana y no se mide entero
                    duraciones.append(horas)
                anterior, horas = n, 0
            horas += 1
        self.assertGreaterEqual(len(duraciones), 50)
        self.assertTrue(all(20 <= d <= 29 for d in duraciones), sorted(set(duraciones)))

    def test_una_fecha_sola_se_toma_a_mediodia_utc_y_los_husos_se_respetan(self):
        a = zodiaco.nakshatra_de_instante(datetime.date(2025, 5, 5))
        b = zodiaco.nakshatra_de_instante(datetime.datetime(2025, 5, 5, 12, tzinfo=datetime.timezone.utc))
        self.assertEqual(a, b)
        sin_huso = zodiaco.nakshatra_de_instante(datetime.datetime(2025, 5, 5, 12))
        self.assertEqual(sin_huso, a)  # un datetime sin huso se toma como UTC
        india = datetime.timezone(datetime.timedelta(hours=5, minutes=30))
        self.assertEqual(zodiaco.nakshatra_de_instante(datetime.datetime(2025, 5, 5, 17, 30, tzinfo=india)), a)

    def test_una_longitud_justo_en_el_limite_es_del_nakshatra_que_empieza(self):
        from zodiaco_nucleo.luna import _posicion_del_nakshatra
        self.assertEqual([_posicion_del_nakshatra(40.0 * k) for k in range(9)], [3 * k for k in range(9)])
        self.assertEqual(_posicion_del_nakshatra(math.nextafter(360, 0)), 26)

    def test_nakshatra_rechaza_lo_que_no_es_un_instante(self):
        with self.assertRaises(TypeError):
            zodiaco.nakshatra_de_instante("1992-04-12")

    def test_los_rasgos_se_dicen_en_cada_idioma(self):
        self.assertEqual(zodiaco.rasgos_de("horoscopo", "olivo", "es"), "Equilibrio, sabiduría, paz")
        self.assertEqual(zodiaco.rasgos_de("celta", "beth", "ja"), "始まり、清らかさ、復活")
        self.assertEqual(zodiaco.rasgos_de("nakshatra", "ashlesha", "ar"), "حدس، غموض، دهاء")
        self.assertEqual(zodiaco.rasgos_de("celta", "duir", "de"), "Stärke, Durchhaltevermögen, Edelmut")

    def test_los_rasgos_salen_en_los_30_idiomas_para_los_61(self):
        for sistema, clave in generar._claves_de_arboles():
            for codigo in generar.IDIOMAS:
                self.assertTrue(zodiaco.rasgos_de(sistema, clave, codigo).strip(), (sistema, clave, codigo))

    def test_ninguna_ficha_de_arbol_repite_un_rasgo_al_traducirlo(self):
        # Igual que con las cualidades: dos rasgos distintos no pueden decirse igual en una ficha.
        datos = zodiaco.cargar_arboles()
        glosario = {**zodiaco.cargar_espiritus()["cualidades"], **datos["rasgos"]}
        fichas = [e["rasgos"] for sistema in zodiaco.SISTEMAS_DE_ARBOLES for e in zodiaco._entradas_de(sistema, datos)]
        for rasgos in fichas:
            for codigo in generar.IDIOMAS:
                palabras = [glosario[r][codigo].strip().lower() for r in rasgos]
                self.assertEqual(len(palabras), len(set(palabras)), (rasgos, codigo, palabras))

    def test_el_horoscopo_cambia_justo_en_el_limite_de_cada_tramo(self):
        # El primer y el último día de cada tramo son del árbol; el día de antes y el de después, no.
        un_dia = datetime.timedelta(days=1)
        for anio in (2025, 2024):
            for h in zodiaco.cargar_arboles()["horoscopo"]:
                for (m1, d1), (m2, d2) in h["tramos"]:
                    primero = datetime.date(anio, m1, min(d1, 28 if (m1, d1) == (2, 29) and anio == 2025 else d1))
                    ultimo = datetime.date(anio + ((m2, d2) < (m1, d1)), m2, min(d2, 28 if (m2, d2) == (2, 29) and anio == 2025 else d2))
                    for dia in (primero, ultimo):
                        self.assertEqual(zodiaco.arbol_de_fecha(dia)["arbol"]["id"], h["arbol"], (h["arbol"], dia))
                    for dia in (primero - un_dia, ultimo + un_dia):
                        self.assertNotEqual(zodiaco.arbol_de_fecha(dia)["arbol"]["id"], h["arbol"], (h["arbol"], dia))

    def test_rasgos_rechaza_entradas_no_validas(self):
        for args in (("bosque", "beth", "es"), ("celta", "no-existe", "es"), ("celta", "beth", "xx"), ("horoscopo", "beth", "es")):
            with self.assertRaises(ValueError):
                zodiaco.rasgos_de(*args)

    def test_cada_ficha_trae_las_tres_tablas_de_arboles(self):
        for codigo in generar.IDIOMAS:
            ficha = generar.ficha_de(cargar_datos(), codigo)
            t = self.arb["terminos"]
            for clave in ("celta_nota", "horoscopo_nota", "nakshatra_nota", "dia_nota"):
                self.assertIn(t[clave][codigo], ficha, (codigo, clave))
            self.assertEqual(ficha.count("*Betula pendula*"), 2, codigo)  # el abedul, en el calendario y en el horóscopo
            self.assertEqual(ficha.count("\\*"), 12 + 1, codigo)           # 12 nakshatras marcados y su nota

    def test_la_ficha_en_espanol_trae_una_fila_de_cada_tabla(self):
        ficha = generar.ficha_de(cargar_datos(), "es")
        self.assertIn("| 4 | Aliso | *Alnus glutinosa* | Fearn | 18/03 – 14/04 | Valentía, discernimiento, estabilidad |", ficha)
        self.assertIn("| Álamo | *Populus nigra* | 04/02 – 08/02 · 01/05 – 14/05 · 05/08 – 13/08 | Sensibilidad, adaptación, incertidumbre |", ficha)
        self.assertIn("| 9 | Ashlesha | Nagkesar \\* | *Mesua ferrea* | Intuición, misterio, astucia |", ficha)
        self.assertIn("\\* Las fuentes no coinciden en el árbol de este nakshatra.", ficha)


class PruebasDeValidacionDeArboles(unittest.TestCase):
    def setUp(self):
        self.arb = copy.deepcopy(zodiaco.cargar_arboles())
        self.esp = zodiaco.cargar_espiritus()

    def errores_con(self, texto):
        return [e for e in generar.validar_arboles(self.arb, self.esp) if texto in e]

    def test_detecta_dos_rasgos_de_una_ficha_que_se_dicen_igual(self):
        # El pino lleva «disciplina» (glosario de árboles) y «orden» (glosario de espíritus).
        self.arb["rasgos"]["disciplina"]["ur"] = self.esp["cualidades"]["orden"]["ur"]
        errores = self.errores_con("'disciplina' y 'orden' se dicen igual en ur")
        self.assertTrue(errores, generar.validar_arboles(self.arb, self.esp))

    def test_detecta_un_mes_que_se_solapa_o_deja_un_hueco(self):
        self.arb["calendario_celta"]["meses"][1]["desde"] = [1, 25]
        self.assertTrue(self.errores_con("arboles/calendario_celta"))

    def test_detecta_un_mes_que_no_dura_28_dias(self):
        self.arb["calendario_celta"]["meses"][3]["hasta"] = [4, 15]
        self.assertTrue(self.errores_con("arboles/calendario_celta"))

    def test_detecta_un_dia_del_horoscopo_sin_arbol_o_con_dos(self):
        self.arb["horoscopo"][0]["tramos"][0] = [[1, 2], [1, 10]]
        self.assertTrue(self.errores_con("arboles/horoscopo: el"))
        self.arb["horoscopo"][0]["tramos"][0] = [[1, 2], [1, 13]]
        self.assertTrue(self.errores_con("arboles/horoscopo: el"))

    def test_detecta_un_arbol_del_horoscopo_que_falta(self):
        del self.arb["horoscopo"][5]
        self.assertTrue(self.errores_con("arboles/horoscopo: tienen que ser 21"))

    def test_detecta_un_rasgo_que_no_esta_en_ningun_glosario_o_que_ya_esta_en_el_de_los_72(self):
        self.arb["horoscopo"][0]["rasgos"].append("inventado")
        self.assertTrue(self.errores_con("'inventado' no está en ningún glosario"))
        self.arb["horoscopo"][0]["rasgos"].pop()
        self.arb["rasgos"]["proteccion"] = dict(self.arb["rasgos"]["fuerza"])
        self.assertTrue(self.errores_con("ya está en el glosario de espiritus.json"))

    def test_detecta_un_rasgo_que_nadie_usa_y_un_arbol_que_nadie_usa(self):
        self.arb["rasgos"]["sobrante"] = dict(self.arb["rasgos"]["fuerza"])
        self.assertTrue(self.errores_con("arboles/rasgos/sobrante: nadie lo usa"))
        self.arb["arboles"]["huerfano"] = copy.deepcopy(self.arb["arboles"]["roble"])
        self.assertTrue(self.errores_con("arboles/arboles/huerfano: ningún sistema lo usa"))

    def test_detecta_un_nombre_sin_un_idioma_y_un_nombre_cientifico_vacio(self):
        del self.arb["arboles"]["roble"]["nombres"]["fi"]
        self.assertTrue(self.errores_con("arboles/arboles/roble/nombres: no tiene exactamente"))
        self.arb["arboles"]["roble"]["cientifico"] = " "
        self.assertTrue(self.errores_con("arboles/arboles/roble: id"))

    def test_detecta_nakshatras_que_faltan_o_con_variable_mal(self):
        del self.arb["nakshatras"][26]
        self.assertTrue(self.errores_con("arboles/nakshatras: tienen que ser 27"))
        self.arb["nakshatras"].append({**self.arb["nakshatras"][0], "numero": 27, "id": "revati", "variable": "si"})
        self.assertTrue(self.errores_con("variable true o false"))

    def test_detecta_un_termino_que_falta(self):
        del self.arb["terminos"]["celta_nota"]
        self.assertTrue(self.errores_con("arboles/terminos"))
