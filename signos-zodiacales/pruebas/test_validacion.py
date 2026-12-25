"""Los validadores: lo que dejaban pasar hasta la 1.4.1 y los datos mal formados, que se reportan en vez de tumbarlos."""
import random

from zodiaco_nucleo.calendario import _el_que_cubre
from zodiaco_nucleo.luna import _modulo_360

from .apoyo import *  # noqa: F401,F403


class PruebasDeLosHuecosDeLaValidacion(unittest.TestCase):
    def setUp(self):
        self.datos = copy.deepcopy(cargar_datos())

    def assertDetecta(self, texto, errores):
        self.assertTrue(any(texto in e for e in errores), errores)

    def test_faltan_signos(self):
        self.datos["signos"].pop()
        self.assertDetecta("tienen que ser 12 de tipo chino, no 11", generar.validar(self.datos))

    def test_un_hueco_o_un_solape_entre_signos(self):
        aries = self.datos["signos"][0]
        aries["tropical"]["hasta"] = [4, 10]
        self.assertDetecta("signos/tropical: el 11/04 cae en 0 signos", generar.validar(self.datos))
        aries["tropical"]["hasta"] = [4, 25]
        self.assertDetecta("cae en 2 signos", generar.validar(self.datos))

    def test_un_termino_que_nadie_usa_y_un_nombre_con_espacios(self):
        self.datos["terminos"]["sobra"] = self.datos["terminos"]["fuego"]
        self.datos["signos"][0]["nombres"]["es"] = " Aries "
        errores = generar.validar(self.datos)
        self.assertDetecta("sobra", errores)
        self.assertDetecta("aries/nombres/es: texto vacío o con espacios de más", errores)

    def test_un_numero_con_dos_rasgos_que_se_dicen_igual(self):
        num = copy.deepcopy(zodiaco.cargar_numerologia())
        num["numeros"][0]["rasgos"] = ["animo", "valentia"]  # en neerlandés, las dos son «moed»
        self.assertDetecta("se dicen igual en nl", generar.validar_numerologia(num, zodiaco.cargar_arboles(), zodiaco.cargar_espiritus()))

    def test_el_anio_nuevo_solo_admite_la_forma_con_guiones(self):
        fechas = json.loads(zodiaco.ANIO_NUEVO.read_text(encoding="utf-8"))["fechas"]
        for mala in ("20260217", "2026-W08-2", None):  # date.fromisoformat() admite las dos primeras
            self.assertDetecta("anio-nuevo-lunar/2026: la fecha no es AAAA-MM-DD", generar.validar_anio_nuevo({**fechas, "2026": mala}))


class PruebasDeDatosMalFormados(unittest.TestCase):
    def estropear(self, azar, dato):
        """Una copia de `dato` con un valor cualquiera quitado o cambiado por otro de otro tipo."""
        dato = copy.deepcopy(dato)
        nodo = dato
        while True:
            clave = azar.choice(list(nodo) if isinstance(nodo, dict) else range(len(nodo)))
            if not isinstance(nodo[clave], (dict, list)) or not nodo[clave] or azar.random() < 0.25:
                break
            nodo = nodo[clave]
        if azar.random() < 0.3:
            del nodo[clave]
        else:
            nodo[clave] = azar.choice([None, 7, "x", [], {}, [None], {"x": 1}, [[1]], True])
        return dato

    def test_ningun_dato_mal_formado_tumba_la_validacion(self):
        azar = random.Random(1)
        buenos = [cargar_datos(), json.loads(zodiaco.ANIO_NUEVO.read_text(encoding="utf-8")), zodiaco.cargar_espiritus(),
                  zodiaco.cargar_arboles(), zodiaco.cargar_numerologia(), generar.CHANGELOG.read_text(encoding="utf-8")]
        self.assertEqual(generar.errores_de_los_datos(*buenos), [])
        for n in range(150):
            datos = list(buenos)
            datos[n % 5] = self.estropear(azar, datos[n % 5])
            self.assertIsInstance(generar.errores_de_los_datos(*datos), list)
        for k in range(5):
            for malo in (None, [], {}, "x", 7):
                datos = list(buenos)
                datos[k] = malo
                self.assertTrue(generar.errores_de_los_datos(*datos), (k, malo))


class PruebasDeEntradasDeLasConsultas(unittest.TestCase):
    def test_tramos_de_decanatos_rechaza_un_sistema_desconocido(self):
        with self.assertRaisesRegex(ValueError, "sistema debe ser uno de"):
            zodiaco.tramos_de_decanatos(zodiaco.cargar_datos()["signos"][0], "marciano")

    def test_la_cuspide_en_los_extremos_del_calendario(self):
        # 9999-12-31 se usa a menudo como «sin fecha»: buscar el día siguiente daba OverflowError.
        for dia in (datetime.date.min, datetime.date.max):
            self.assertIsNone(zodiaco.cuspide(dia))
            self.assertEqual([s["id"] for s in zodiaco.cuspide(dia, margen=15)],
                             [s["id"] for s in zodiaco.cuspide(dia.replace(year=2001), margen=15)])

    def test_un_instante_que_se_sale_del_calendario_en_china_no_esta_en_la_tabla(self):
        # Daba OverflowError; tiene que ser el mismo ValueError que cualquier otro año fuera de 1900–2099.
        utc = datetime.timezone.utc
        for instante in (datetime.datetime.max.replace(tzinfo=utc),
                         datetime.datetime.min.replace(tzinfo=datetime.timezone(datetime.timedelta(hours=10)))):
            with self.assertRaisesRegex(ValueError, "solo hay fechas"):
                zodiaco.animal_chino_de_fecha(instante)

    def test_los_grados_nunca_llegan_a_360(self):
        # -1e-17 % 360.0 da 360.0 justo, que está fuera de [0, 360).
        self.assertEqual([_modulo_360(g) for g in (-1e-17, 0.0, 360.0, -90.0, 725.0)], [0.0, 0.0, 0.0, 270.0, 5.0])

    def test_un_dia_que_nadie_cubre_dice_cual_es(self):
        with self.assertRaisesRegex(LookupError, "ningún signo cubre el 03/04"):
            _el_que_cubre((4, 3), [([1, 1], [4, 2], "a"), ([4, 4], [12, 31], "b")], "ningún signo")

    def test_mayuscula_inicial_de_un_texto_vacio(self):
        self.assertEqual(zodiaco.mayuscula_inicial("", "es"), "")
        self.assertEqual(zodiaco.mayuscula_inicial("irade", "tr"), "İrade")


class PruebasDeLosFinalesDeLinea(unittest.TestCase):
    def test_un_archivo_con_crlf_esta_desactualizado_y_se_reescribe_con_lf(self):
        with tempfile.TemporaryDirectory() as carpeta:
            ruta = pathlib.Path(carpeta) / "a.md"
            ruta.write_bytes(b"uno\r\ndos\r\n")
            self.assertEqual(generar.desactualizados({ruta: "uno\ndos\n"}), [ruta])
            self.assertEqual(generar.escribir_los_que_cambian({ruta: "uno\ndos\n"}), 1)
            self.assertEqual(ruta.read_bytes(), b"uno\ndos\n")
