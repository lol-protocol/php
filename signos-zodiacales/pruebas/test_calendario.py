"""Fechas y ciclos: año nuevo lunar, cúspides, husos horarios, ciclo chino, compatibilidad y decanatos."""
from .apoyo import *  # noqa: F401,F403


class PruebasDeAnioNuevo(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        with zodiaco.ANIO_NUEVO.open(encoding="utf-8") as f:
            cls.crudas = json.load(f)["fechas"]

    def test_la_tabla_pasa_la_validacion_y_cubre_1900_a_2099(self):
        self.assertEqual(generar.validar_anio_nuevo(self.crudas), [])
        self.assertEqual((min(map(int, self.crudas)), max(map(int, self.crudas))), (1900, 2099))

    def test_fechas_conocidas_del_anio_nuevo(self):
        casos = {1900: "1900-01-31", 1985: "1985-02-20", 2000: "2000-02-05", 2024: "2024-02-10",
                 2025: "2025-01-29", 2026: "2026-02-17", 2034: "2034-02-19"}
        for anio, fecha in casos.items():
            self.assertEqual(self.crudas[str(anio)], fecha, anio)

    def test_animal_de_una_fecha_cambia_el_dia_del_anio_nuevo(self):
        casos = {(2026, 2, 16): ("serpiente", 2025), (2026, 2, 17): ("caballo", 2026),
                 (2024, 2, 9): ("conejo", 2023), (2024, 2, 10): ("dragon", 2024),
                 (1985, 2, 19): ("rata", 1984), (1985, 2, 20): ("buey", 1985),
                 (1900, 1, 1): ("cerdo", 1899), (2099, 12, 31): ("cabra", 2099)}
        for fecha, (animal, anio_lunar) in casos.items():
            r = zodiaco.animal_chino_de_fecha(datetime.date(*fecha))
            self.assertEqual((r["signo"]["id"], r["anio_lunar"]), (animal, anio_lunar), fecha)

    def test_despues_de_febrero_coincide_con_animal_chino_del_mismo_anio(self):
        for anio in range(1900, 2100):
            self.assertEqual(zodiaco.animal_chino_de_fecha(datetime.date(anio, 3, 1))["signo"]["id"],
                             zodiaco.animal_chino(anio)["signo"]["id"], anio)

    def test_animal_de_fecha_rechaza_entradas_no_validas(self):
        with self.assertRaises(ValueError):
            zodiaco.animal_chino_de_fecha(datetime.date(2100, 3, 1))
        with self.assertRaises(TypeError):
            zodiaco.animal_chino_de_fecha("2026-02-17")

    def test_la_validacion_detecta_una_fecha_fuera_de_la_ventana(self):
        malas = dict(self.crudas, **{"2024": "2024-03-10"})
        self.assertTrue(any("2024" in e for e in generar.validar_anio_nuevo(malas)))

    def test_la_validacion_detecta_un_anio_que_falta(self):
        malas = {k: v for k, v in self.crudas.items() if k != "1950"}
        self.assertTrue(any("faltan" in e for e in generar.validar_anio_nuevo(malas)))

    def test_la_validacion_avisa_sin_caerse_si_no_hay_anios_o_una_fecha_no_es_texto(self):
        self.assertEqual(generar.validar_anio_nuevo({}), ["anio-nuevo-lunar: faltan o sobran años (son todos los de 1900 a 2099)"])
        malas = dict(self.crudas, **{"2024": None})
        self.assertTrue(any("2024" in e and "AAAA-MM-DD" in e for e in generar.validar_anio_nuevo(malas)))


class PruebasDeCuspide(unittest.TestCase):
    def test_un_dia_del_cambio_es_cuspide(self):
        for fecha, par in {(2024, 4, 19): ("aries", "tauro"), (2024, 4, 20): ("aries", "tauro"),
                           (2024, 12, 22): ("sagitario", "capricornio"), (2025, 1, 19): ("capricornio", "acuario")}.items():
            self.assertEqual(tuple(s["id"] for s in zodiaco.cuspide(datetime.date(*fecha))), par, fecha)

    def test_lejos_del_cambio_no_es_cuspide(self):
        self.assertIsNone(zodiaco.cuspide(datetime.date(2024, 4, 5)))
        self.assertFalse(zodiaco.es_cuspide(datetime.date(2024, 4, 22)))

    def test_el_margen_amplia_la_cuspide(self):
        self.assertFalse(zodiaco.es_cuspide(datetime.date(2024, 4, 22)))
        self.assertTrue(zodiaco.es_cuspide(datetime.date(2024, 4, 22), margen=3))

    def test_el_sideral_tiene_sus_propias_cuspides(self):
        self.assertTrue(zodiaco.es_cuspide(datetime.date(2024, 4, 14), sistema="sideral"))
        self.assertFalse(zodiaco.es_cuspide(datetime.date(2024, 4, 14)))

    def test_cuspide_rechaza_un_margen_no_valido(self):
        for malo in (-1, 1.5, True):
            with self.assertRaises(ValueError):
                zodiaco.cuspide(datetime.date(2024, 4, 19), margen=malo)


class PruebasDeHusoHorario(unittest.TestCase):
    utc = datetime.timezone.utc

    def test_un_datetime_con_huso_se_pasa_a_la_hora_de_china(self):
        # Las 20:00 UTC del 16/02/2026 son las 04:00 del 17/02 en China: ya es el año del Caballo.
        r = zodiaco.animal_chino_de_fecha(datetime.datetime(2026, 2, 16, 20, 0, tzinfo=self.utc))
        self.assertEqual(r["signo"]["id"], "caballo")

    def test_antes_de_la_medianoche_de_china_sigue_el_anio_anterior(self):
        r = zodiaco.animal_chino_de_fecha(datetime.datetime(2026, 2, 16, 15, 59, tzinfo=self.utc))
        self.assertEqual(r["signo"]["id"], "serpiente")

    def test_un_huso_al_oeste_tambien_se_convierte(self):
        nueva_york = datetime.timezone(datetime.timedelta(hours=-5))
        r = zodiaco.animal_chino_de_fecha(datetime.datetime(2026, 2, 16, 12, 0, tzinfo=nueva_york))
        self.assertEqual(r["signo"]["id"], "caballo")  # 17:00 UTC = 01:00 del 17/02 en China

    def test_sin_huso_se_toma_tal_cual(self):
        self.assertEqual(zodiaco.animal_chino_de_fecha(datetime.datetime(2026, 2, 16, 23, 59))["signo"]["id"], "serpiente")
        self.assertEqual(zodiaco.animal_chino_de_fecha(datetime.date(2026, 2, 16))["signo"]["id"], "serpiente")


class PruebasDeNombresDelCiclo(unittest.TestCase):
    def test_nombres_conocidos(self):
        casos = {
            (2026, "es"): "Caballo de Fuego", (2026, "en"): "Fire Horse", (2024, "de"): "Holz-Drache",
            (2021, "de"): "Metall-Ochse", (2009, "de"): "Erd-Ochse", (2032, "fr"): "Rat d'Eau",
            (2032, "it"): "Topo d'Acqua", (2024, "zh"): "木龙", (2026, "fi"): "Tulihevonen",
            (2026, "id"): "Kuda Api", (2026, "ro"): "Cal de Foc", (2026, "pt"): "Cavalo de Fogo",
        }
        for (anio, idioma), esperado in casos.items():
            self.assertEqual(zodiaco.nombre_del_anio(anio, idioma), esperado, (anio, idioma))

    def test_los_idiomas_sin_forma_fija_usan_la_generica(self):
        datos = zodiaco.cargar_datos()
        for codigo, regla in datos["nombres_del_ciclo"].items():
            if not regla["idiomatica"]:
                self.assertEqual(regla["plantilla"], "{animal} ({elemento})", codigo)
        self.assertEqual(zodiaco.nombre_del_anio(2026, "ru"), "Лошадь (Огонь)")

    def test_los_60_nombres_son_distintos_en_cada_idioma(self):
        for codigo in generar.IDIOMAS:
            nombres = {zodiaco.nombre_del_anio(a, codigo) for a in range(1984, 2044)}
            self.assertEqual(len(nombres), 60, codigo)

    def test_rechaza_un_idioma_desconocido(self):
        with self.assertRaises(ValueError):
            zodiaco.nombre_del_anio(2026, "xx")

    def test_la_validacion_detecta_una_plantilla_rota(self):
        datos = copy.deepcopy(cargar_datos())
        datos["nombres_del_ciclo"]["es"]["plantilla"] = "{animal}"
        self.assertTrue(any("nombres_del_ciclo/es" in e for e in generar.validar(datos)))


class PruebasDeCompatibilidad(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        datos = cargar_datos()
        cls.occidentales = [s["id"] for s in datos["signos"] if s["tipo"] == "occidental"]
        cls.chinos = [s["id"] for s in datos["signos"] if s["tipo"] == "chino"]

    def test_es_simetrica(self):
        for grupo in (self.occidentales, self.chinos):
            for a in grupo:
                for b in grupo:
                    self.assertEqual(zodiaco.compatibilidad(a, b), zodiaco.compatibilidad(b, a), (a, b))

    def test_parejas_occidentales_conocidas(self):
        casos = {("aries", "leo"): "alta", ("aries", "geminis"): "alta", ("aries", "libra"): "media",
                 ("aries", "cancer"): "baja", ("aries", "capricornio"): "baja", ("aries", "tauro"): "neutra",
                 ("tauro", "virgo"): "alta", ("tauro", "escorpio"): "media"}
        for (a, b), afinidad in casos.items():
            self.assertEqual(zodiaco.compatibilidad(a, b)["afinidad"], afinidad, (a, b))

    def test_cada_animal_tiene_dos_del_trino_un_amigo_secreto_y_un_choque(self):
        for a in self.chinos:
            otros = [zodiaco.compatibilidad(a, b)["relaciones"] for b in self.chinos if b != a]
            self.assertEqual(sum("trino" in r for r in otros), 2, a)
            self.assertEqual(sum("amigos_secretos" in r for r in otros), 1, a)
            self.assertEqual(sum("choque" in r for r in otros), 1, a)

    def test_parejas_chinas_conocidas(self):
        self.assertIn("trino", zodiaco.compatibilidad("tigre", "perro")["relaciones"])
        self.assertIn("amigos_secretos", zodiaco.compatibilidad("caballo", "cabra")["relaciones"])
        self.assertIn("choque", zodiaco.compatibilidad("serpiente", "cerdo")["relaciones"])

    def test_rechaza_mezclar_zodiacos_o_ids_desconocidos(self):
        with self.assertRaises(ValueError):
            zodiaco.compatibilidad("aries", "rata")
        with self.assertRaises(ValueError):
            zodiaco.compatibilidad("aries", "unicornio")


class PruebasDeDecanatos(unittest.TestCase):
    def test_los_regentes_siguen_el_orden_caldeo(self):
        esperados = {"aries": ["marte", "sol", "venus"], "tauro": ["mercurio", "luna", "saturno"],
                     "capricornio": ["jupiter", "marte", "sol"], "piscis": ["saturno", "jupiter", "marte"]}
        for signo, regentes in esperados.items():
            self.assertEqual(zodiaco.regentes_de_decanatos(signo), regentes, signo)

    def test_decanatos_en_fechas_conocidas(self):
        casos = {(1990, 3, 21): (1, "aries"), (1990, 3, 30): (1, "aries"), (1990, 3, 31): (2, "leo"),
                 (1990, 4, 9): (2, "leo"), (1990, 4, 10): (3, "sagitario"), (1990, 4, 19): (3, "sagitario")}
        for fecha, (numero, regente_por_triplicidad) in casos.items():
            d = zodiaco.decanato(datetime.date(*fecha))
            self.assertEqual((d["signo"]["id"], d["numero"], d["signo_regente"]["id"]),
                             ("aries", numero, regente_por_triplicidad), fecha)

    def test_capricornio_cruza_el_fin_de_anio(self):
        self.assertEqual(zodiaco.decanato(datetime.date(2025, 12, 31))["numero"], 1)
        self.assertEqual(zodiaco.decanato(datetime.date(2026, 1, 1))["numero"], 2)
        self.assertEqual(zodiaco.decanato(datetime.date(2026, 1, 19))["numero"], 3)

    def test_cada_dia_del_anio_tiene_un_decanato_del_1_al_3(self):
        dia = datetime.date(2024, 1, 1)
        while dia.year == 2024:
            for sistema in zodiaco.SISTEMAS:
                self.assertIn(zodiaco.decanato(dia, sistema)["numero"], (1, 2, 3), (dia, sistema))
            dia += datetime.timedelta(days=1)

    def test_los_tramos_cubren_el_signo_sin_huecos(self):
        for s in cargar_datos()["signos"]:
            if s["tipo"] != "occidental":
                continue
            tramos = zodiaco.tramos_de_decanatos(s)
            self.assertEqual(tramos[0][0], s["tropical"]["desde"], s["id"])
            self.assertEqual(tramos[-1][1], s["tropical"]["hasta"], s["id"])


class PruebasDeHusos(unittest.TestCase):
    """La regla de huso del README: el año chino a la hora de China, la Luna en UTC, lo demás el día de la fecha."""

    def test_un_datetime_con_huso_usa_su_propio_dia_en_las_consultas_de_calendario(self):
        # 23:30 del 9/06 en UTC-5 ya es 10/06 en UTC, pero el día de quien nació es el 9.
        t = datetime.datetime(2025, 6, 9, 23, 30, tzinfo=datetime.timezone(datetime.timedelta(hours=-5)))
        d = datetime.date(2025, 6, 9)
        self.assertEqual(zodiaco.signo_occidental(t)["id"], zodiaco.signo_occidental(d)["id"])
        self.assertEqual(zodiaco.decanato(t)["numero"], zodiaco.decanato(d)["numero"])
        self.assertEqual(zodiaco.angel_de_fecha(t)["angel"]["numero"], zodiaco.angel_de_fecha(d)["angel"]["numero"])
        self.assertEqual(zodiaco.arbol_celta(t)["mes"]["id"], "uath")
        self.assertEqual(zodiaco.arbol_de_fecha(t)["arbol"]["id"], zodiaco.arbol_de_fecha(d)["arbol"]["id"])
        self.assertEqual(zodiaco.camino_de_vida(t), zodiaco.camino_de_vida(d))

    def test_el_anio_chino_pasa_a_la_hora_de_china_solo_si_el_datetime_lleva_huso(self):
        con_huso = datetime.datetime(2026, 2, 16, 20, tzinfo=datetime.timezone.utc)   # 17/02 04:00 en China: Caballo
        sin_huso = datetime.datetime(2026, 2, 16, 20)                                 # se toma tal cual: 16/02, Serpiente
        self.assertEqual(zodiaco.animal_chino_de_fecha(con_huso)["signo"]["id"], "caballo")
        self.assertEqual(zodiaco.animal_chino_de_fecha(sin_huso)["signo"]["id"], "serpiente")
        self.assertEqual(zodiaco.animal_chino_de_fecha(datetime.date(2026, 2, 16))["signo"]["id"], "serpiente")

    def test_las_primeras_horas_del_anio_nuevo_chino_dan_el_animal_nuevo(self):
        # Contar el día en UTC los daría del año anterior: es lo que descartó «todo en UTC».
        china = datetime.timezone(datetime.timedelta(hours=8))
        for anio, dia in list(zodiaco.fechas_anio_nuevo().items())[::10]:
            for h in (0, 3, 7):
                t = datetime.datetime(dia.year, dia.month, dia.day, h, tzinfo=china)
                self.assertEqual(zodiaco.animal_chino_de_fecha(t)["anio_lunar"], anio, t)

    def test_dia_de(self):
        china = zodiaco.HORA_DE_CHINA
        t = datetime.datetime(2026, 2, 16, 20, tzinfo=datetime.timezone.utc)
        self.assertEqual(zodiaco._dia_de(t), datetime.date(2026, 2, 16))
        self.assertEqual(zodiaco._dia_de(t, china), datetime.date(2026, 2, 17))
        self.assertEqual(zodiaco._dia_de(datetime.datetime(2026, 2, 16, 20), china), datetime.date(2026, 2, 16))
        self.assertEqual(zodiaco._dia_de(datetime.date(2026, 2, 16), china), datetime.date(2026, 2, 16))
        with self.assertRaises(TypeError):
            zodiaco._dia_de("2026-02-16")
