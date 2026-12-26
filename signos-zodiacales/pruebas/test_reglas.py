"""Las reglas de los validadores, una por una: cada caso rompe un dato y tiene que salir su aviso."""
import contextlib
from unittest import mock

from .apoyo import *  # noqa: F401,F403

VEHUIAH, BAEL = ("angeles", 0), ("demonios", 0)
BETH, ASHWINI = ("calendario_celta", "meses", 0), ("nakshatras", 0)
CIELO = ("signos", 0, "constelacion")

# (ruta hasta el dato, valor nuevo —o BORRAR—, aviso). Con «...» al final de la ruta, el valor se agrega a esa lista.
BORRAR = object()
CASOS = {
    "signos": [
        (("sobra",), 1, "signos.json: faltan o sobran los campos ['sobra']"),
        (("signos", 0, "rama"), {}, "aries: faltan o sobran los campos ['rama']"),
        (("signos", 0, "constelacion"), BORRAR, "aries: faltan o sobran los campos ['constelacion']"),
        (("signos", 0, "id"), "Aries 1", "id no válido 'Aries 1'"),
        (("signos",), {}, "la lista «signos»"),
        (("nombres_del_ciclo", "es", "elisión"), True, "nombres_del_ciclo/es: faltan o sobran los campos ['elisión']"),
        (("nombres_del_ciclo", "de", "elementos", "fuego"), " ", "nombres_del_ciclo/de: elementos solo puede"),
        (("nombres_del_ciclo", "de", "elementos", "aire"), "Luft", "nombres_del_ciclo/de: elementos solo puede"),
        (("troncos", 0, "hanzi"), "", "troncos/0: falta hanzi"),
        (("troncos", 0, "pinyin"), "", "troncos/0: falta hanzi"),
        (("troncos", 0, "nota"), "x", "troncos/0: faltan o sobran los campos ['nota']"),
        ((*CIELO, "estrellas", 0), [-1, 50], "fuera del cuadro"),
        ((*CIELO, "estrellas", 0), [201, 50], "fuera del cuadro"),
        ((*CIELO, "estrellas", 0), [50, -1], "fuera del cuadro"),
        ((*CIELO, "estrellas", 0), [50, 201], "fuera del cuadro"),
        ((*CIELO, "lineas", ...), [1, 1], "une la estrella 1 consigo misma"),
        ((*CIELO, "lineas", ...), [0, True], "una estrella que no existe"),
        (("signos", 0, "figura", ...), 'M0 0"/><script>', "un trazo vacío o no válido"),
        (("signos", 0, "figura", ...), " ", "un trazo vacío o no válido"),
    ],
    "espiritus": [
        ((*VEHUIAH, "legiones"), 3, "espiritus/angeles/1: faltan o sobran los campos ['legiones']"),
        ((*VEHUIAH, "nombre"), " ", "espiritus/angeles/1: nombre vacío"),
        ((*VEHUIAH, "id"), "Vehuiah", "espiritus/angeles: id no válido 'Vehuiah'"),
        ((*VEHUIAH, "id"), "jeliel", "espiritus/angeles: ids repetidos ['jeliel']"),
        ((*BAEL, "legiones"), BORRAR, "espiritus/demonios/1: faltan o sobran los campos ['legiones']"),
        ((*BAEL, "legiones"), 0, "legiones es un entero positivo o null"),
        ((*BAEL, "legiones"), True, "legiones es un entero positivo o null"),
        ((*BAEL, "rangos"), ["rey", "papa"], "rangos tiene que ser"),
        ((*BAEL, "rangos"), ["rey", "rey"], "rangos tiene que ser"),
        (("angeles",), {}, "espiritus/angeles: tiene que ser una lista"),
        (("cualidades",), [], "espiritus/cualidades: tiene que ser un objeto"),
        (("sobra",), [], "espiritus: tiene que tener"),
    ],
    "arboles": [
        ((*BETH, "id"), "luis", "arboles/calendario_celta: ids repetidos ['luis']"),
        ((*BETH, "id"), BORRAR, "arboles/calendario_celta: id no válido ''"),
        ((*BETH, "ogham"), "", "arboles/calendario_celta/beth: ogham vacío"),
        ((*BETH, "desde"), [2, 30], "arboles/calendario_celta/beth: desde o hasta no son fechas"),
        ((*BETH, "hasta"), [2, 30], "arboles/calendario_celta/beth: desde o hasta no son fechas"),
        (("calendario_celta", "dia_sin_arbol"), [12, 24], "tienen que ser 13 meses y el día sin árbol"),
        (("horoscopo", 0, "tramos", 0), [[1, 1]], "tramo no válido"),
        (("horoscopo", 0, "tramos", 0), [[1, 1], [2, 30]], "tramo no válido"),
        (("horoscopo", 0, "arbol"), "olivo", "tienen que ser 21 árboles distintos"),
        ((*ASHWINI, "id"), "Ash Wini", "arboles/nakshatras: id no válido 'Ash Wini'"),
        ((*ASHWINI, "id"), "bharani", "arboles/nakshatras: ids repetidos ['bharani']"),
        ((*ASHWINI, "numero"), 2, "numerados del 1 al 27"),
        ((*ASHWINI, "varible"), True, "arboles/nakshatras/1: faltan o sobran los campos ['varible']"),
        (("arboles", "olivo", "nota"), "x", "arboles/arboles/olivo: faltan o sobran los campos ['nota']"),
        (("arboles", "aliso", "nombres", "ur"), "ایلڈر", "arboles/arboles: 'aliso' y 'sauco' se dicen igual en ur"),
    ],
    "numerologia": [
        (("numeros", 0, "nota"), "x", "numerologia/numeros/1: faltan o sobran los campos ['nota']"),
        (("numeros", 0, "numero"), 10, "tienen que ser 1 a 9, 11, 22 y 33"),
    ],
    "anio_nuevo": [
        (("2099",), BORRAR, "faltan o sobran años"),
        (("2100",), "2100-02-09", "faltan o sobran años"),
        (("2026",), "2026-02-21", "no cae entre el 21/01 y el 20/02"),
        (("2026",), "2026-01-20", "no cae entre el 21/01 y el 20/02"),
        (("2026",), "2025-02-17", "no cae entre el 21/01 y el 20/02"),
        (("2027",), "2027-01-21", "anio-nuevo-lunar/2027: un año lunar dura"),
    ],
}


def romper(datos, ruta, valor):
    """Una copia de `datos` con el dato de `ruta` cambiado, borrado o agregado."""
    datos = copy.deepcopy(datos)
    *camino, ultimo = ruta
    dentro = datos
    for paso in camino:
        dentro = dentro[paso]
    if ultimo is ...:
        dentro.append(valor)
    elif valor is BORRAR:
        del dentro[ultimo]
    else:
        dentro[ultimo] = valor
    return datos


class PruebasDeLasReglas(unittest.TestCase):
    def test_cada_dato_roto_da_su_aviso(self):
        esp, arb = zodiaco.cargar_espiritus(), zodiaco.cargar_arboles()
        validadores = {
            "signos": (cargar_datos(), generar.validar_signos),
            "espiritus": (esp, generar.validar_espiritus),
            "arboles": (arb, lambda a: generar.validar_arboles(a, esp)),
            "numerologia": (zodiaco.cargar_numerologia(), lambda n: generar.validar_numerologia(n, arb, esp)),
            "anio_nuevo": (cargar_anio_nuevo()["fechas"], generar.validar_anio_nuevo),
        }
        for archivo, casos in CASOS.items():
            buenos, validar = validadores[archivo]
            self.assertEqual(validar(buenos), [], archivo)
            for ruta, valor, aviso in casos:
                with self.subTest(archivo=archivo, ruta=ruta):
                    errores = validar(romper(buenos, ruta, valor))
                    self.assertTrue(any(aviso in e for e in errores), f"{aviso!r} no está en {errores}")

    def test_los_valores_justo_en_el_limite_valen(self):
        for ruta, valor in (((*CIELO, "estrellas", 0), [0, 0]), ((*CIELO, "estrellas", 0), [200, 200])):
            self.assertEqual(generar.validar_signos(romper(cargar_datos(), ruta, valor)), [])
        for ruta, valor in (((*BAEL, "legiones"), 1), ((*BAEL, "legiones"), None), ((*BAEL, "rangos"), list(zodiaco.RANGOS))):
            self.assertEqual(generar.validar_espiritus(romper(zodiaco.cargar_espiritus(), ruta, valor)), [])


class PruebasDeLosLimitesDeLasConsultas(unittest.TestCase):
    def test_los_limites_que_si_valen(self):
        cambio = datetime.date(1990, 4, 20)
        self.assertIsNone(zodiaco.cuspide(cambio, margen=0))
        self.assertIsNotNone(zodiaco.cuspide(cambio))
        self.assertIn(zodiaco.anio_personal(cambio, 1), range(1, 10))
        self.assertTrue(zodiaco.cualidades_de("demonio", 72, "es"))

    def test_los_errores_dicen_que_entrada_esta_mal(self):
        for aviso, consulta in (
            ("signo desconocido: 'x'", lambda: zodiaco.compatibilidad("x", "aries")),
            ("signo desconocido: 'x'", lambda: zodiaco.compatibilidad("aries", "x")),
            ("solo se comparan signos del mismo zodiaco", lambda: zodiaco.compatibilidad("rata", "aries")),
            ("entre 1 y 72, no 73", lambda: zodiaco.cualidades_de("angel", 73, "es")),
            ("entre 1 y 72, no 0", lambda: zodiaco.cualidades_de("angel", 0, "es")),
        ):
            with self.subTest(aviso=aviso), self.assertRaisesRegex(ValueError, aviso):
                consulta()


class PruebasDeLaOrden(unittest.TestCase):
    """python3 generar.py [--comprobar], sin tocar los archivos de verdad."""

    def correr(self, *opciones):
        salida = io.StringIO()
        with mock.patch.object(generar.sys, "argv", ["generar.py", *opciones]), contextlib.redirect_stdout(salida), \
                mock.patch.object(generar, "escribir_los_que_cambian", return_value=0) as escribir:
            codigo = generar.main()
        return codigo, salida.getvalue(), escribir.called

    def test_comprobar_no_escribe_y_sin_opciones_si(self):
        self.assertEqual(self.correr("--comprobar"), (0, "Todo al día.\n", False))
        codigo, salida, escribio = self.correr()
        self.assertEqual((codigo, escribio), (0, True))
        self.assertIn("Escritos 0 de", salida)

    def test_un_argumento_desconocido_no_escribe_nada(self):
        for argumentos in (["--comprobrar"], ["--comprobar", "x"], ["comprobar"]):
            with self.assertRaisesRegex(SystemExit, "Uso: "):
                self.correr(*argumentos)

    def test_comprobar_falla_si_un_archivo_no_esta_al_dia(self):
        with mock.patch.object(generar, "desactualizados", return_value=[generar.GALERIA]):
            codigo, salida, _ = self.correr("--comprobar")
        self.assertEqual(codigo, 1)
        self.assertIn("galeria.html", salida)

    def test_con_datos_no_validos_termina_y_los_lista(self):
        import generar_cargar
        with mock.patch.object(generar_cargar, "errores_de_los_datos", return_value=["uno", "dos"]), \
                self.assertRaisesRegex(SystemExit, "no son válidos:\n  uno\n  dos"):
            generar_cargar.cargar()
