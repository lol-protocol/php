"""Pruebas de signos-zodiacales: coherencia de los datos, las consultas de zodiaco.py y lo que genera generar.py.

Uso, desde esta carpeta:  python3 -m unittest -v pruebas
Solo usa la biblioteca estándar.
"""
import copy
import csv
import datetime
import fnmatch
import io
import json
import pathlib
import re
import subprocess
import sys
import tempfile
import unittest
from unittest import mock
from xml.etree import ElementTree

import generar
import generar_manifiesto
import zodiaco

SVG_NS = "{http://www.w3.org/2000/svg}"

# Rango de caracteres que tiene que aparecer en los textos de cada idioma de otro alfabeto.
ALFABETOS = {
    "ru": r"[Ѐ-ӿ]", "uk": r"[Ѐ-ӿ]", "el": r"[Ͱ-Ͽἀ-῿]",
    "ar": r"[؀-ۿ]", "fa": r"[؀-ۿ]", "ur": r"[؀-ۿ]",
    "he": r"[֐-׿]", "hi": r"[ऀ-ॿ]", "bn": r"[ঀ-৿]",
    "th": r"[฀-๿]", "ko": r"[가-힯]", "ja": r"[぀-ヿ一-鿿]",
    "zh": r"[一-鿿]",
}
# Lo que no puede aparecer en un idioma de alfabeto latino (texto pegado en la columna equivocada).
NO_LATINO = r"[Ͱ-ϿЀ-ӿ֐-׿؀-ۿऀ-৿฀-๿぀-ヿ一-鿿가-힯]"


def cargar_datos():
    with generar.DATOS.open(encoding="utf-8") as f:
        return json.load(f)


textos_de = generar.textos_de  # la lista de textos traducidos vive en el generador: la usan las pruebas y revision/


def dias_del_anio_bisiesto():
    dia = datetime.date(2024, 1, 1)
    while dia.year == 2024:
        yield dia
        dia += datetime.timedelta(days=1)


class PruebasDeDatos(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.datos = cargar_datos()
        cls.signos = cls.datos["signos"]
        cls.occidentales = [s for s in cls.signos if s["tipo"] == "occidental"]
        cls.chinos = [s for s in cls.signos if s["tipo"] == "chino"]

    def test_los_datos_pasan_la_validacion(self):
        self.assertEqual(generar.validar(self.datos), [])

    def test_hay_doce_signos_de_cada_tipo(self):
        self.assertEqual(len(self.occidentales), 12)
        self.assertEqual(len(self.chinos), 12)

    def test_son_treinta_idiomas(self):
        self.assertEqual(len(generar.IDIOMAS), 30)

    def test_los_dos_zodiacos_cubren_el_anio_sin_huecos_ni_solapes(self):
        # Se recorre 2024, que es bisiesto: el 29 de febrero también tiene que caer en un signo.
        for sistema in zodiaco.SISTEMAS:
            for dia in dias_del_anio_bisiesto():
                clave = (dia.month, dia.day)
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


class PruebasDeValidacion(unittest.TestCase):
    """validar() tiene que atrapar datos rotos, no solo aprobar los buenos."""

    def setUp(self):
        self.datos = copy.deepcopy(cargar_datos())

    def errores_con(self, texto):
        return [e for e in generar.validar(self.datos) if texto in e]

    def test_detecta_un_idioma_que_falta(self):
        del self.datos["signos"][0]["nombres"]["da"]
        self.assertTrue(self.errores_con("nombres"))

    def test_detecta_un_texto_vacio(self):
        self.datos["signos"][3]["descripciones"]["es"] = "  "
        self.assertTrue(self.errores_con("vacío"))

    def test_detecta_una_fecha_que_no_existe(self):
        self.datos["signos"][0]["tropical"]["desde"] = [2, 31]
        self.assertTrue(self.errores_con("tropical"))

    def test_detecta_una_fecha_en_texto(self):
        self.datos["signos"][0]["sideral"]["hasta"] = "14/05"
        self.assertTrue(self.errores_con("sideral"))

    def test_detecta_un_simbolo_que_falta(self):
        del self.datos["signos"][0]["simbolo"]
        self.assertTrue(self.errores_con("simbolo"))

    def test_detecta_una_rama_sin_hanzi(self):
        chino = next(s for s in self.datos["signos"] if s["tipo"] == "chino")
        chino["rama"] = {"pinyin": "Zi"}
        self.assertTrue(self.errores_con("rama"))

    def test_detecta_troncos_mal_ordenados(self):
        t = self.datos["troncos"]
        t[0], t[2] = t[2], t[0]
        self.assertTrue(self.errores_con("troncos"))

    def test_detecta_una_linea_a_una_estrella_inexistente(self):
        self.datos["signos"][0]["constelacion"]["lineas"].append([0, 99])
        self.assertTrue(self.errores_con("no existe"))

    def test_detecta_una_estrella_fuera_del_cuadro(self):
        self.datos["signos"][0]["constelacion"]["estrellas"][0] = [250, 10]
        self.assertTrue(self.errores_con("fuera del cuadro"))

    def test_detecta_un_elemento_invalido(self):
        self.datos["signos"][0]["elemento"] = "plasma"
        self.assertTrue(self.errores_con("elemento"))

    def test_detecta_una_figura_vacia(self):
        self.datos["signos"][0]["figura"] = []
        self.assertTrue(self.errores_con("figura"))

    def test_detecta_un_termino_sin_traducir(self):
        del self.datos["terminos"]["fuego"]["ja"]
        self.assertTrue(self.errores_con("terminos/fuego"))

    def test_detecta_ids_repetidos(self):
        self.datos["signos"][1]["id"] = self.datos["signos"][0]["id"]
        self.assertTrue(self.errores_con("repetidos"))


    def test_detecta_una_version_mal_escrita(self):
        for mala in ("1.1", "v1.1.0", "", "1.1.0-beta"):
            self.datos["version"] = mala
            self.assertTrue(self.errores_con("version:"), mala)

    def test_detecta_un_idioma_sin_estado_de_revision(self):
        del self.datos["revision"]["sw"]
        self.assertTrue(self.errores_con("revision: no tiene exactamente"))

    def test_detecta_un_estado_de_revision_desconocido(self):
        self.datos["revision"]["es"]["estado"] = "casi_revisado"
        self.assertTrue(self.errores_con("revision/es"))

    def test_un_idioma_revisado_necesita_quien_y_cuando(self):
        self.datos["revision"]["es"] = {"estado": "revisado"}
        self.assertTrue(self.errores_con("revision/es"))
        self.datos["revision"]["es"] = {"estado": "revisado", "por": "Ana", "fecha": "2026-13-01"}
        self.assertTrue(self.errores_con("revision/es"))
        self.datos["revision"]["es"] = {"estado": "revisado", "por": "  ", "fecha": "2026-10-26"}
        self.assertTrue(self.errores_con("revision/es"))

    def test_un_idioma_revisado_completo_es_valido(self):
        self.datos["revision"]["es"] = {"estado": "revisado", "por": "Ana", "fecha": "2026-10-26"}
        self.assertEqual(generar.validar(self.datos), [])
        self.assertIn("Revisada por Ana (2026-10-26)", generar.indice_de(self.datos))
        self.assertIn("Traducción revisada por Ana el 2026-10-26.", generar.ficha_de(self.datos, "es"))

    def test_sin_revisar_no_lleva_mas_campos(self):
        self.datos["revision"]["es"] = {"estado": "sin_revisar", "por": "Ana"}
        self.assertTrue(self.errores_con("revision/es"))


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


# SHA-256 de "aries:fondo:0", ":1" y ":2", primeros 8 bytes / 2**64 (calculado aparte con sha256sum).
PRIMEROS_NUMEROS = [0.255966, 0.36027, 0.556261]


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
        coros = [zodiaco.CHOROS[(n - 1) // 8] for n in range(1, 73)]
        self.assertEqual([coros.count(c) for c in zodiaco.CHOROS], [8] * 9)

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


class PruebasDeValidacionDeEspiritus(unittest.TestCase):
    def setUp(self):
        self.esp = copy.deepcopy(zodiaco.cargar_espiritus())

    def errores_con(self, texto):
        return [e for e in generar.validar_espiritus(self.esp) if texto in e]

    def test_detecta_un_angel_que_falta(self):
        del self.esp["angeles"][10]
        self.assertTrue(self.errores_con("espiritus/angeles: tienen que ser 72"))

    def test_detecta_numeros_desordenados(self):
        self.esp["demonios"][0]["numero"], self.esp["demonios"][1]["numero"] = 2, 1
        self.assertTrue(self.errores_con("espiritus/demonios: tienen que ser 72"))

    def test_detecta_una_cualidad_que_no_esta_en_el_glosario(self):
        self.esp["angeles"][0]["cualidades"].append("inventada")
        self.assertTrue(self.errores_con("'inventada' no está en el glosario"))

    def test_detecta_dos_cualidades_de_una_ficha_que_se_dicen_igual(self):
        self.esp["cualidades"]["lealtad"]["fa"] = self.esp["cualidades"]["fidelidad"]["fa"]
        self.assertTrue(self.errores_con("'fidelidad' y 'lealtad' se dicen igual en fa"))

    def test_detecta_un_alias_que_ya_es_de_otro(self):
        self.esp["angeles"][0]["alias"] = [self.esp["angeles"][1]["nombre"]]
        self.assertTrue(self.errores_con("ya es de"))
        self.esp["angeles"][0]["alias"] = [self.esp["demonios"][0]["nombre"]]
        self.assertTrue(self.errores_con("ya es de"))

    def test_detecta_un_alias_que_no_es_una_lista_de_nombres(self):
        for malo in ("Sitael", [1], [""], ["---"]):
            self.esp["angeles"][2]["alias"] = malo
            self.assertTrue(self.errores_con("alias es una lista de nombres"), malo)

    def test_un_alias_valido_no_da_errores(self):
        self.esp["angeles"][0]["alias"] = ["Vehu-Iah"]
        self.assertEqual(generar.validar_espiritus(self.esp), [])

    def test_detecta_una_cualidad_que_nadie_usa(self):
        self.esp["cualidades"]["sobrante"] = dict(self.esp["cualidades"]["amor"])
        self.assertTrue(self.errores_con("espiritus/cualidades/sobrante: nadie la usa"))

    def test_detecta_una_cualidad_sin_un_idioma(self):
        del self.esp["cualidades"]["amor"]["sw"]
        self.assertTrue(self.errores_con("espiritus/cualidades/amor: no tiene exactamente"))

    def test_detecta_un_texto_vacio(self):
        self.esp["cualidades"]["amor"]["fi"] = "  "
        self.assertTrue(self.errores_con("espiritus/cualidades/amor/fi"))

    def test_detecta_un_termino_que_falta(self):
        del self.esp["terminos"]["rango_rey"]
        self.assertTrue(self.errores_con("espiritus/terminos"))

    def test_detecta_un_rango_desconocido_y_legiones_invalidas(self):
        self.esp["demonios"][0]["rangos"] = ["emperador"]
        self.assertTrue(self.errores_con("espiritus/demonios/1: rangos"))
        self.esp["demonios"][0]["rangos"] = ["rey"]
        self.esp["demonios"][0]["legiones"] = 0
        self.assertTrue(self.errores_con("espiritus/demonios/1: legiones"))
        self.esp["demonios"][0]["legiones"] = None
        self.assertEqual(self.errores_con("legiones"), [])

    def test_detecta_ids_repetidos_y_cualidades_repetidas(self):
        self.esp["angeles"][1]["id"] = self.esp["angeles"][0]["id"]
        self.assertTrue(self.errores_con("ids repetidos"))
        self.esp["angeles"][1]["id"] = "jeliel"
        self.esp["angeles"][0]["cualidades"] = ["amor", "amor"]
        self.assertTrue(self.errores_con("espiritus/angeles/1: de 1 a 5 cualidades"))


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
            if (dia.month, dia.day) == (12, 23):
                self.assertIsNone(r)
            else:
                cuenta[r["mes"]["id"]] = cuenta.get(r["mes"]["id"], 0) + 1
        self.assertEqual(set(cuenta.values()), {28})
        self.assertEqual(len(cuenta), 13)

    def test_el_horoscopo_tiene_21_arboles_y_cubre_cada_dia_una_sola_vez(self):
        self.assertEqual(len(self.arb["horoscopo"]), 21)
        for dia in dias_del_anio_bisiesto():
            h = zodiaco.arbol_de_fecha(dia)
            self.assertTrue(zodiaco._en_rango((dia.month, dia.day), h["tramo"][0], h["tramo"][1]), dia)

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

    def test_hay_27_nakshatras_y_en_11_las_fuentes_no_coinciden(self):
        naks = self.arb["nakshatras"]
        self.assertEqual([n["numero"] for n in naks], list(range(1, 28)))
        self.assertEqual((naks[0]["nombre"], naks[-1]["nombre"]), ("Ashwini", "Revati"))
        self.assertEqual(sum(n["variable"] for n in naks), 11)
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
        fichas = ([m["rasgos"] for m in datos["calendario_celta"]["meses"]]
                  + [h["rasgos"] for h in datos["horoscopo"]] + [n["rasgos"] for n in datos["nakshatras"]])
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
            self.assertEqual(ficha.count("\\*"), 11 + 1, codigo)           # 11 nakshatras marcados y su nota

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


class PruebasDeNumerologia(unittest.TestCase):
    """El número del camino de vida, el año personal y los rasgos de los 12 números."""

    @classmethod
    def setUpClass(cls):
        cls.num = zodiaco.cargar_numerologia()

    def test_los_datos_pasan_la_validacion(self):
        self.assertEqual(generar.validar_numerologia(self.num, zodiaco.cargar_arboles(), zodiaco.cargar_espiritus()), [])

    def test_reducir_numero(self):
        for n, con_maestros, sin_maestros in ((0, 0, 0), (9, 9, 9), (10, 1, 1), (29, 11, 2), (38, 11, 2), (44, 8, 8), (22, 22, 4),
                                              (33, 33, 6), (99, 9, 9), (1999, 1, 1)):  # 1999 → 28 → 10 → 1
            self.assertEqual(zodiaco.reducir_numero(n), con_maestros, n)
            self.assertEqual(zodiaco.reducir_numero(n, maestros=False), sin_maestros, n)

    def test_reducir_numero_rechaza_negativos_y_lo_que_no_es_un_entero(self):
        for malo in (-1, True, 2.5, "9"):
            with self.assertRaises(ValueError):
                zodiaco.reducir_numero(malo)

    def test_el_camino_de_vida_en_fechas_conocidas(self):
        casos = {(1990, 4, 3): 8, (1980, 1, 19): 11, (1980, 1, 3): 22, (1980, 4, 29): 33, (2000, 1, 1): 4, (1999, 12, 31): 8}
        for (a, m, d), esperado in casos.items():
            self.assertEqual(zodiaco.camino_de_vida(datetime.date(a, m, d)), esperado, (a, m, d))

    def test_el_camino_de_vida_siempre_es_uno_de_los_12_y_salen_los_12(self):
        vistos, dia = set(), datetime.date(1900, 1, 1)
        while dia.year < 2100:
            vistos.add(zodiaco.camino_de_vida(dia))
            dia += datetime.timedelta(days=1)
        self.assertEqual(vistos, {1, 2, 3, 4, 5, 6, 7, 8, 9, 11, 22, 33})

    def test_el_camino_de_vida_acepta_un_datetime(self):
        self.assertEqual(zodiaco.camino_de_vida(datetime.datetime(1990, 4, 3, 23, 59)), 8)

    def test_el_anio_personal_va_de_1_a_9(self):
        self.assertEqual(zodiaco.anio_personal(datetime.date(1990, 4, 3), 2026), 8)   # 3+4+2+0+2+6 = 17 → 8
        self.assertEqual(zodiaco.anio_personal(datetime.date(1990, 4, 3), 2027), 9)
        self.assertEqual(zodiaco.anio_personal(datetime.date(1990, 4, 3), 2028), 1)   # 3+4+2+0+2+8 = 19 → 10 → 1
        self.assertEqual({zodiaco.anio_personal(datetime.date(1990, 4, 3), a) for a in range(1990, 2100)}, set(range(1, 10)))
        self.assertEqual(zodiaco.anio_personal(datetime.date(1980, 1, 19), 2026), 3)  # 1+9+1+2+0+2+6 = 21 → 3

    def test_el_anio_personal_rechaza_entradas_no_validas(self):
        with self.assertRaises(TypeError):
            zodiaco.anio_personal("1990-04-03", 2026)
        for malo in (0, -5, "2026", True):
            with self.assertRaises(ValueError):
                zodiaco.anio_personal(datetime.date(1990, 4, 3), malo)

    def test_el_camino_de_vida_rechaza_lo_que_no_es_una_fecha(self):
        with self.assertRaises(TypeError):
            zodiaco.camino_de_vida("1990-04-03")

    def test_los_rasgos_de_los_12_numeros_en_espanol(self):
        esperados = {1: "Liderazgo, independencia, iniciativa", 11: "Intuición, inspiración, idealismo",
                     22: "Construcción, determinación, liderazgo", 33: "Compasión, ternura, devoción"}
        for numero, texto in esperados.items():
            self.assertEqual(zodiaco.rasgos_de_numero(numero, "es"), texto)

    def test_los_rasgos_salen_en_los_30_idiomas_con_su_separador(self):
        for n in self.num["numeros"]:
            for codigo in generar.IDIOMAS:
                self.assertTrue(zodiaco.rasgos_de_numero(n["numero"], codigo).strip(), (n["numero"], codigo))
        self.assertIn("،", zodiaco.rasgos_de_numero(1, "ar"))
        self.assertIn("、", zodiaco.rasgos_de_numero(1, "ja"))

    def test_rasgos_de_numero_rechaza_entradas_no_validas(self):
        for args, error in (((10, "es"), ValueError), ((1, "xx"), ValueError), (("1", "es"), TypeError), ((True, "es"), TypeError)):
            with self.assertRaises(error):
                zodiaco.rasgos_de_numero(*args)

    def test_cada_ficha_trae_la_tabla_con_los_12_numeros(self):
        for codigo in generar.IDIOMAS:
            ficha = generar.ficha_de(cargar_datos(), codigo)
            tramo = ficha[ficha.index(self.num["terminos"]["titulo"][codigo]):]
            filas = [l for l in tramo.splitlines() if re.match(r"\| \d+ \|", l)]
            self.assertEqual([l.split(" | ")[0].strip("| ") for l in filas], ["1", "2", "3", "4", "5", "6", "7", "8", "9", "11", "22", "33"], codigo)
            self.assertIn(self.num["terminos"]["nota"][codigo], ficha, codigo)


class PruebasDeValidacionDeNumerologia(unittest.TestCase):
    def setUp(self):
        self.num = copy.deepcopy(zodiaco.cargar_numerologia())
        self.arb, self.esp = zodiaco.cargar_arboles(), zodiaco.cargar_espiritus()

    def errores_con(self, texto):
        return [e for e in generar.validar_numerologia(self.num, self.arb, self.esp) if texto in e]

    def test_detecta_un_numero_que_falta_o_esta_desordenado(self):
        del self.num["numeros"][9]
        self.assertTrue(self.errores_con("tienen que ser 1 a 9, 11, 22 y 33"))

    def test_detecta_un_rasgo_que_no_esta_en_ningun_glosario(self):
        self.num["numeros"][0]["rasgos"].append("inventado")
        self.assertTrue(self.errores_con("'inventado' no está en ningún glosario"))

    def test_detecta_un_texto_sin_un_idioma_o_vacio(self):
        del self.num["terminos"]["nota"]["fi"]
        self.assertTrue(self.errores_con("numerologia/terminos/nota: no tiene exactamente"))
        self.num["terminos"]["titulo"]["es"] = " "
        self.assertTrue(self.errores_con("numerologia/terminos/titulo/es"))

    def test_detecta_un_termino_que_falta_y_rasgos_repetidos(self):
        del self.num["terminos"]["col_numero"]
        self.assertTrue(self.errores_con("numerologia/terminos"))
        self.num["numeros"][1]["rasgos"] = ["armonia", "armonia"]
        self.assertTrue(self.errores_con("numerologia/numeros/2: de 1 a 5 rasgos"))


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


class PruebasDelReadme(unittest.TestCase):
    """Los números que cita el README salen de los datos: si cambian, esta prueba avisa."""

    @classmethod
    def setUpClass(cls):
        cls.readme = (generar.RAIZ / "README.md").read_text(encoding="utf-8")

    def cifra(self, patron):
        encontrado = re.search(patron, self.readme)
        self.assertIsNotNone(encontrado, patron)
        return int(encontrado.group(1))

    def test_el_glosario_de_cualidades(self):
        self.assertEqual(self.cifra(r"el glosario: (\d+) claves"), len(zodiaco.cargar_espiritus()["cualidades"]))

    def test_los_arboles_del_horoscopo(self):
        horoscopo = len(zodiaco.cargar_arboles()["horoscopo"])
        self.assertEqual(self.cifra(r"Son (\d+) árboles con"), horoscopo)

    def test_los_arboles_del_esquema(self):
        self.assertEqual(self.cifra(r"// (\d+) árboles × 30"), len(zodiaco.cargar_arboles()["arboles"]))

    def test_los_textos_por_idioma_de_los_paquetes_de_revision(self):
        textos_en_espanol = sum(1 for _, codigo, _ in generar.textos_de(zodiaco.cargar_datos()) if codigo == "es")
        self.assertEqual(self.cifra(r"Son (\d+) textos por idioma"), textos_en_espanol)


class PruebasDelManifiesto(unittest.TestCase):
    """manifiesto.tsv: una fila por archivo, con lo que se mide y lo que se sabe."""

    @classmethod
    def setUpClass(cls):
        cls.archivos = generar.esperados(cargar_datos())
        cls.texto = cls.archivos[generar.MANIFIESTO]
        cls.filas = [linea.split("\t") for linea in cls.texto.split("\n")[:-1]]

    def test_es_un_tsv_sin_comillas_con_las_columnas_de_siempre(self):
        self.assertEqual(self.filas[0], list(generar.COLUMNAS))
        self.assertTrue(all(len(f) == len(generar.COLUMNAS) for f in self.filas))
        self.assertNotIn('"', self.texto)
        self.assertTrue(self.texto.endswith("\n") and "\r" not in self.texto)

    def test_cada_archivo_del_proyecto_tiene_su_fila_y_cada_fila_su_archivo(self):
        todos = generar_manifiesto.archivos_del_proyecto(self.archivos)
        patrones = [f[0] for f in self.filas[1:]]
        for relativa in todos:
            self.assertTrue(any(fnmatch.fnmatchcase(relativa, p) for p in patrones), relativa)
        for patron in patrones:
            self.assertTrue(any(fnmatch.fnmatchcase(r, patron) for r in todos), patron)

    def test_falla_si_falta_o_sobra_una_fila(self):
        with mock.patch.object(generar_manifiesto, "FILAS", generar_manifiesto.FILAS[1:]):
            with self.assertRaisesRegex(ValueError, "sin fila"):
                generar.manifiesto_de(self.archivos)
        sobra = (*generar_manifiesto.FILAS, ("no-existe.py", "x", "x", "no", "sí", "x", "🟢 alta", "x"))
        with mock.patch.object(generar_manifiesto, "FILAS", sobra):
            with self.assertRaisesRegex(ValueError, "no coincide con ningún archivo"):
                generar.manifiesto_de(self.archivos)

    def test_las_cifras_son_las_del_archivo(self):
        fila = dict(zip(generar.COLUMNAS, next(f for f in self.filas if f[0] == "generar_rutas.py")))
        texto = (generar.RAIZ / "generar_rutas.py").read_text(encoding="utf-8")
        self.assertEqual(int(fila["lineas"]), len(texto.splitlines()))
        self.assertEqual(int(fila["bytes"]), len(texto.encode("utf-8")))
        self.assertEqual(fila["lenguaje"], "Python")

    def test_las_familias_suman_sus_archivos(self):
        fila = dict(zip(generar.COLUMNAS, next(f for f in self.filas if f[0] == "revision/*.csv")))
        self.assertEqual(int(fila["archivos"]), len(generar.IDIOMAS))
        self.assertEqual(int(fila["bytes"]), sum(len(t.encode("utf-8")) for r, t in self.archivos.items() if r.parent == generar.SALIDA_REVISION))

    def test_el_manifiesto_no_se_mide_a_si_mismo(self):
        fila = dict(zip(generar.COLUMNAS, next(f for f in self.filas if f[0] == "manifiesto.tsv")))
        for columna in ("lineas", "lineas_de_codigo", "bytes", "tiene_comentarios", "datos_en_duro", "contiene_emojis"):
            self.assertEqual(fila[columna], "—", columna)

    def test_calidad_y_banderas_usan_solo_los_valores_permitidos(self):
        for fila in self.filas[1:]:
            f = dict(zip(generar.COLUMNAS, fila))
            self.assertIn(f["calidad"], ("🟢 alta", "🟡 media", "🟠 baja"), f["archivo"])
            self.assertIn(f["generado"], ("sí", "no"), f["archivo"])
            self.assertIn(f["se_edita_a_mano"], ("sí", "no"), f["archivo"])
            self.assertIn(f["tiene_comentarios"], ("sí", "no", "—"), f["archivo"])
            self.assertIn(f["contiene_emojis"], ("sí", "no", "—"), f["archivo"])
            self.assertRegex(f["datos_en_duro"], r"^(—|sí \(\d+\)|no \(0\))$", f["archivo"])
            self.assertRegex(f["version_minima_detectada"], r"^(—|≥\d+\.\d+)$", f["archivo"])
            self.assertTrue(f["que_es"].strip() and f["probado_por"].strip() and f["nota_de_calidad"].strip(), f["archivo"])

    def test_lo_generado_no_se_edita_y_lo_escrito_a_mano_no_se_genera(self):
        for fila in self.filas[1:]:
            f = dict(zip(generar.COLUMNAS, fila))
            self.assertNotEqual(f["generado"], f["se_edita_a_mano"], f["archivo"])

    def test_las_versiones_probadas_siguen_las_del_workflow(self):
        flujo = (generar.RAIZ.parent / ".github" / "workflows" / "pruebas-signos-zodiacales.yml").read_text(encoding="utf-8")
        self.assertIn(re.search(r'python-version: "([\d.]+)"', flujo).group(1), generar_manifiesto.VERSION_PROBADA["Python"])
        for version in re.search(r"php-version: \[(.*?)\]", flujo).group(1).replace('"', "").split(","):
            self.assertIn(version.strip(), generar_manifiesto.VERSION_PROBADA["PHP"])

    def test_es_determinista(self):
        self.assertEqual(generar.manifiesto_de(self.archivos), self.texto)


class PruebasDeLosDetectoresDelManifiesto(unittest.TestCase):
    def test_comentarios_de_python(self):
        texto = '"""Doc\nde dos líneas."""\n# solo comentario\nx = 1  # con código\ny = 2\n'
        self.assertEqual(generar_manifiesto.lineas_de_comentario_python(texto), (4, 3))
        self.assertEqual(generar_manifiesto.lineas_de_comentario_python("x = 1\n"), (0, 0))
        self.assertEqual(generar_manifiesto.lineas_de_comentario_python('x = "# no es comentario"\n'), (0, 0))

    def test_comentarios_de_php(self):
        texto = "<?php\n/**\n * Doc\n */\n// línea\n$x = 1; // al final\n$u = 'http://x';\n#[Attr]\n"
        self.assertEqual(generar_manifiesto.lineas_de_comentario_php(texto), (5, 4))

    def test_comentarios_de_html(self):
        self.assertEqual(generar_manifiesto.lineas_de_comentario_html("<a><!-- uno -->\n<!--\ndos\n--></a>"), (4, 4))

    def test_datos_en_duro_de_python(self):
        grande = "T = (" + ", ".join(str(n) for n in range(40)) + ")\n"
        texto_largo = 'Q = """' + "x\n" * 14 + '"""\n'
        self.assertEqual(generar_manifiesto.datos_en_duro_python(grande + "P = (1, 2)\n" + texto_largo), 2)
        self.assertEqual(generar_manifiesto.datos_en_duro_python("def f():\n    return [" + ", ".join(map(str, range(60))) + "]\n"), 0)

    def test_datos_en_duro_de_php(self):
        texto = "class A {\n  private const X = [\n 1,\n 2,\n 3,\n ];\n  const Y = [1, 2];\n}\n"
        self.assertEqual(generar_manifiesto.datos_en_duro_php(texto), 1)

    def test_version_minima_de_python(self):
        self.assertIsNone(generar_manifiesto.version_minima_python("x = 1\n"))
        self.assertEqual(generar_manifiesto.version_minima_python("if (n := 1): pass\n"), "≥3.8")
        self.assertEqual(generar_manifiesto.version_minima_python("a = {1: 2} | {3: 4}\n"), "≥3.9")
        self.assertEqual(generar_manifiesto.version_minima_python("a = {1: 2} | {3: 4}\nzip([], [], strict=True)\n"), "≥3.10")
        self.assertEqual(generar_manifiesto.version_minima_python("'x'.removeprefix('y')\n"), "≥3.9")

    def test_version_minima_de_php(self):
        self.assertIsNone(generar_manifiesto.version_minima_php("<?php\n$x = 1;\n"))
        self.assertEqual(generar_manifiesto.version_minima_php("<?php\n$f = strlen(...);\n"), "≥8.1")
        self.assertEqual(generar_manifiesto.version_minima_php("<?php\n$r = match ($x) { default => 1 };\n"), "≥8.0")

    def test_emojis(self):
        self.assertTrue(generar_manifiesto.EMOJI.search("hola 🔭"))
        self.assertTrue(generar_manifiesto.EMOJI.search("♈"))
        self.assertIsNone(generar_manifiesto.EMOJI.search("añ ü 火马 العربية"))


if __name__ == "__main__":
    unittest.main()
