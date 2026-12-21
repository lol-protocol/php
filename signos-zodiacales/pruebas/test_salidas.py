"""Lo que escribe generar.py: SVG, galería, vectores del port a PHP y la escritura de lo que cambia."""
from .apoyo import *  # noqa: F401,F403


class PruebasDeSalidas(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.datos = cargar_datos()
        cls.archivos = generar.esperados(cls.datos)
        cls.svgs = {ruta: texto for ruta, texto in cls.archivos.items() if ruta.suffix == ".svg"}

    def test_hay_un_svg_por_signo_y_por_variante_de_idioma(self):
        ids = {ident for s in self.datos["signos"] for ident, _ in generar.ilustraciones(s)}
        self.assertIn("conejo-vi", ids)  # el Gato (Mèo) que el vietnamita pone en el lugar del Conejo
        for carpeta in (generar.SALIDA_SVG, generar.SALIDA_SVG_SIN_FONDO):
            self.assertEqual({p.stem for p in self.svgs if p.parent == carpeta}, ids, carpeta.name)

    def test_los_svg_con_fondo_son_ligeros(self):
        # El fondo de estrellas va en pocos trazos de puntos; un <circle> por estrella lo duplicaría.
        for ruta, texto in self.svgs.items():
            if ruta.parent == generar.SALIDA_SVG:
                self.assertLess(len(texto.encode("utf-8")), 4500, ruta.name)

    def test_hay_una_ficha_por_idioma_y_un_indice(self):
        fichas = {p.stem for p in self.archivos if p.suffix == ".md"}
        self.assertEqual(fichas, set(generar.IDIOMAS) | {"README"})

    def test_cada_svg_es_xml_valido(self):
        for ruta, texto in self.svgs.items():
            self.assertEqual(ElementTree.fromstring(texto).tag, SVG_NS + "svg", ruta.name)

    def test_ningun_svg_lleva_texto_en_un_idioma(self):
        # El nombre accesible lo pone quien muestra el SVG, en el idioma de quien lo ve.
        for ruta, texto in self.svgs.items():
            self.assertNotRegex(texto, r"<(text|title|desc)\b", f"{ruta.parent.name}/{ruta.name}")

    def test_ningun_svg_trae_scripts_ni_enlaces_externos(self):
        for ruta, texto in self.svgs.items():
            self.assertNotRegex(texto, r"<script|href=|xlink:|javascript:|<image", ruta.name)

    def test_la_variante_sin_fondo_es_transparente_y_toma_el_color_del_texto(self):
        for ruta, texto in self.svgs.items():
            if ruta.parent != generar.SALIDA_SVG_SIN_FONDO:
                continue
            self.assertNotIn("<rect", texto, ruta.name)
            self.assertNotRegex(texto, r"#[0-9a-fA-F]{3,6}\b", f"{ruta.name}: color fijo")
            self.assertIn("currentColor", texto, ruta.name)

    def test_los_ids_internos_son_unicos_entre_todos_los_svg(self):
        # Si varios SVG se incrustan en la misma página, sus ids no pueden chocar.
        vistos = {}
        for ruta, texto in self.svgs.items():
            for ident in re.findall(r'\sid="([^"]+)"', texto):
                self.assertNotIn(ident, vistos, f"{ident} en {ruta.name} y {vistos.get(ident)}")
                vistos[ident] = ruta.name

    def test_cada_svg_dibuja_una_estrella_por_punto_de_los_datos(self):
        por_id = {ident: d for s in self.datos["signos"] for ident, d in generar.ilustraciones(s)}
        for ruta, texto in self.svgs.items():
            ultimo_grupo = list(ElementTree.fromstring(texto).iter(SVG_NS + "g"))[-1]
            self.assertEqual(len(list(ultimo_grupo)), len(por_id[ruta.stem]["constelacion"]["estrellas"]),
                             f"{ruta.parent.name}/{ruta.name}")

    def test_los_trazos_de_la_figura_solo_usan_comandos_de_trazado(self):
        permitido = re.compile(r"^[MmLlHhVvCcSsQqTtAaZz0-9eE\s,.\-+]+$")
        for s in self.datos["signos"]:
            for d in s["figura"]:
                self.assertRegex(d, permitido, f"{s['id']}: {d[:40]}")

    def test_los_numeros_del_fondo_no_dependen_de_la_version_de_python(self):
        # Valores fijados a mano: si cambian, todos los SVG cambian y --comprobar falla en la CI.
        azar = generar.numeros("aries:fondo")
        self.assertEqual([round(next(azar), 6) for _ in range(3)], PRIMEROS_NUMEROS)

    def test_la_ficha_de_cada_idioma_nombra_los_veinticuatro_signos(self):
        for ruta, texto in self.archivos.items():
            if ruta.suffix != ".md" or ruta.stem == "README":
                continue
            encabezados = [l for l in texto.splitlines() if l.startswith("### ")]
            for s in self.datos["signos"]:
                nombre = s["nombres"][ruta.stem]
                self.assertTrue(any(l.endswith(" " + nombre) for l in encabezados), f"{s['id']} en {ruta.name}")

    def test_las_fichas_hindi_y_bengali_traen_las_fechas_siderales(self):
        aries = next(s for s in self.datos["signos"] if s["id"] == "aries")
        for codigo in generar.SISTEMAS_LOCALES:
            self.assertIn("14/04 – 14/05", generar.rasgos(aries, self.datos["terminos"], codigo))
        self.assertNotIn("14/04", generar.rasgos(aries, self.datos["terminos"], "es"))

    def test_los_archivos_committeados_estan_al_dia(self):
        resultado = subprocess.run(
            [sys.executable, str(generar.RAIZ / "generar.py"), "--comprobar"],
            capture_output=True, text=True, cwd=generar.RAIZ,
        )
        self.assertEqual(resultado.returncode, 0, resultado.stdout + resultado.stderr)


class PruebasDeGaleria(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.datos = cargar_datos()
        cls.html = generar.esperados(cls.datos)[generar.GALERIA]
        cls.contenido = json.loads(re.search(r"const DATOS = (.*);\n", cls.html).group(1).replace("<\\/", "</"))

    def test_trae_los_30_idiomas_y_los_24_signos(self):
        self.assertEqual([c for c, _ in self.contenido["idiomas"]], list(generar.IDIOMAS))
        self.assertEqual([s["id"] for s in self.contenido["signos"]], [s["id"] for s in self.datos["signos"]])

    def test_cada_imagen_que_pide_existe(self):
        for s in self.contenido["signos"]:
            for codigo in generar.IDIOMAS:
                nombre = s["archivos"].get(codigo, s["id"])
                for carpeta in (generar.SALIDA_SVG, generar.SALIDA_SVG_SIN_FONDO):
                    self.assertTrue((carpeta / f"{nombre}.svg").exists(), f"{carpeta.name}/{nombre}.svg")

    def test_no_carga_nada_de_fuera(self):
        self.assertNotRegex(self.html, r"https?://|<link\b|src=\"http")

    def test_los_datos_no_cierran_el_script_antes_de_tiempo(self):
        bloque = self.html.split("<script>", 1)[1].rsplit("</script>", 1)[0]
        self.assertNotIn("</", bloque.replace("<\\/", ""))


class PruebasDeVectores(unittest.TestCase):
    """datos/vectores.json es lo que comparten Python y los ports: tiene que estar completo y sus errores, fallar."""

    @classmethod
    def setUpClass(cls):
        cls.datos = cargar_datos()
        cls.vectores = json.loads(generar.vectores_de(cls.datos))

    def test_estan_todas_las_consultas_con_el_tamano_esperado(self):
        v = self.vectores
        self.assertEqual(v["version"], zodiaco.version())
        self.assertEqual({k: len(x) for k, x in v["signo_occidental"].items()}, {"tropical": 366, "sideral": 366})
        self.assertEqual(len(v["cuspide"]), 366)
        self.assertEqual(len(v["animal_chino"]), 200)
        self.assertEqual(len(v["animal_chino_de_fecha"]), 400)
        self.assertEqual(set(v["nombre_del_anio"]), set(generar.IDIOMAS))
        self.assertEqual(len(v["compatibilidad"]), 2 * 12 * 12)
        self.assertEqual({k: len(x) for k, x in v["decanato"].items()}, {"tropical": 366, "sideral": 366})
        self.assertEqual(set(v["revision"]), set(generar.IDIOMAS))
        self.assertEqual(len(v["espiritu_de_fecha"]), 366)
        self.assertEqual(len(v["tramos_de_espiritus"]), 12)
        self.assertEqual(len(v["cualidades_de"]["es"]), 144)
        self.assertEqual((len(v["arbol_celta"]), len(v["arbol_de_fecha"])), (366, 366))
        self.assertEqual(len(v["nakshatra_de_instante"]), len(generar.INSTANTES_LUNARES))
        self.assertEqual(len(v["rasgos_de"]["es"]), 13 + 21 + 27)
        self.assertEqual(set(v["rasgos_de_sha256"]), set(generar.IDIOMAS))
        self.assertEqual(len(v["camino_de_vida"]), len(generar.FECHAS_NUMEROLOGICAS))
        self.assertEqual({n for _, n in v["camino_de_vida"]}, {1, 2, 3, 4, 5, 6, 7, 8, 9, 11, 22, 33})
        self.assertEqual(len(v["rasgos_de_numero"]["es"]), 12)
        self.assertEqual({len(x) for c, x in v["rasgos_de_numero"].items() if c != "es"}, {3})
        self.assertEqual({len(x) for c, x in v["cualidades_de"].items() if c != "es"}, {len(generar.MUESTRA_DE_CUALIDADES)})

    def test_el_archivo_committeado_es_el_que_genera_generar_py(self):
        self.assertEqual(generar.VECTORES.read_text(encoding="utf-8"), generar.vectores_de(self.datos))

    def test_cada_caso_de_error_lanza_excepcion_en_python(self):
        con_fecha = {"signo_occidental", "cuspide", "animal_chino_de_fecha", "angel_de_fecha", "demonio_de_fecha",
                     "arbol_celta", "arbol_de_fecha", "camino_de_vida", "anio_personal"}
        for caso in self.vectores["errores"]:
            args = list(caso["args"])
            if caso["funcion"] in con_fecha:
                args[0] = datetime.date.fromisoformat(args[0])
            with self.subTest(caso=caso), self.assertRaises((TypeError, ValueError, LookupError)):
                getattr(zodiaco, caso["funcion"])(*args)

    def test_los_instantes_con_huso_dan_lo_mismo_que_en_la_hora_de_china(self):
        for texto, anio_lunar, _ in self.vectores["animal_chino_de_instante"]:
            instante = datetime.datetime.fromisoformat(texto)
            en_china = instante.astimezone(zodiaco.HORA_DE_CHINA).replace(tzinfo=None)
            self.assertEqual(zodiaco.animal_chino_de_fecha(en_china)["anio_lunar"], anio_lunar, texto)

    def test_hay_un_instante_que_cambia_de_dia_al_pasar_a_china(self):
        # Sin la conversión, 16/02/2026 20:00 UTC sería Serpiente; en China ya es el 17 y es Caballo.
        sin_convertir = zodiaco.animal_chino_de_fecha(datetime.date(2026, 2, 16))["anio_lunar"]
        convertido = zodiaco.animal_chino_de_fecha(datetime.datetime(2026, 2, 16, 20, tzinfo=datetime.timezone.utc))["anio_lunar"]
        self.assertEqual((sin_convertir, convertido), (2025, 2026))


class PruebasDeEscribirLosQueCambian(unittest.TestCase):
    def test_solo_escribe_lo_que_falta_o_es_distinto(self):
        with tempfile.TemporaryDirectory() as carpeta:
            igual, distinto, nuevo = (pathlib.Path(carpeta) / x for x in ("igual.txt", "distinto.txt", "nuevo.txt"))
            igual.write_text("a", encoding="utf-8")
            distinto.write_text("viejo", encoding="utf-8")
            marca = igual.stat().st_mtime_ns
            escritos = generar.escribir_los_que_cambian({igual: "a", distinto: "nuevo", nuevo: "b"})
            self.assertEqual(escritos, 2)
            self.assertEqual(igual.stat().st_mtime_ns, marca)  # el que ya estaba al día ni se toca
            self.assertEqual((distinto.read_text(encoding="utf-8"), nuevo.read_text(encoding="utf-8")), ("nuevo", "b"))
            self.assertEqual(generar.escribir_los_que_cambian({igual: "a", distinto: "nuevo", nuevo: "b"}), 0)
