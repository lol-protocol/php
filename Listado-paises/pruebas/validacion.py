"""Pruebas de la validación de los CSV, el orden y el texto de las tablas (listado/tablas/)."""
import re
import unittest
from unittest import mock

import generar_tabla
from listado.comun import escribir_dicts, filas_csv
from listado.tablas import vista
from listado.tablas.columnas import (COLUMNAS_NIVELES, COLUMNAS_PAISES, COLUMNAS_POS, ESCALAS_PAISES, NUMERICAS_PAISES,
                                     RANGOS)
from listado.tablas.formato import clave_nombre, comprobar_o_escribir, si_no, tabla_md
from listado.tablas.lectura import leer
from listado.tablas.validacion import validar
from listado.tablas.validacion_fila import errores_de_fila
from pruebas.ayudas import RUTAS, proyecto_con_los_csv, rutas_temporales


class ValidacionDeFilas(unittest.TestCase):
    def fila_de_ejemplo(self, **cambios):
        return {**filas_csv(RUTAS.paises)[0], **cambios}

    def errores(self, fila):
        return errores_de_fila("x", 2, fila, ESCALAS_PAISES, NUMERICAS_PAISES)

    def proyecto_con(self, **cambios):
        """Un proyecto temporal con los CSV de verdad y la primera fila de paises.csv cambiada."""
        rutas = proyecto_con_los_csv(self)
        filas = filas_csv(rutas.paises)
        filas[0].update(cambios)
        escribir_dicts(rutas.paises, COLUMNAS_PAISES, filas)
        return rutas

    def test_la_fila_del_proyecto_no_da_errores(self):
        self.assertEqual(self.errores(self.fila_de_ejemplo()), [])

    def test_un_numero_negativo_o_no_finito_es_un_error(self):
        for campo, valor, texto in (("poblacion_millones", "nan", "finito"), ("pib_per_capita_usd", "inf", "finito"),
                                    ("pib_per_capita_usd", "-500", "negativo"), ("idh", "-0.1", "negativo")):
            errores = self.errores(self.fila_de_ejemplo(**{campo: valor}))
            self.assertTrue(any(campo in e and texto in e for e in errores), (campo, valor, errores))

    def test_un_numero_que_solo_entiende_python_es_un_error(self):
        for valor in ("4_2.6", " 42.6", "42.6 ", "٤٢", "1e3", "+5", "42,6"):
            errores = self.errores(self.fila_de_ejemplo(poblacion_millones=valor))
            self.assertEqual(errores, [f"x línea 2 (AF): poblacion_millones no es numérico: '{valor}'"])

    def test_los_emigrantes_no_pasan_del_100_por_ciento(self):
        self.assertIn("emigrantes_pct", RANGOS)
        with self.assertRaisesRegex(SystemExit, "emigrantes_pct fuera de 0–100: 250"):
            generar_tabla.main(comprobar=True, rutas=self.proyecto_con(emigrantes_pct="250"))

    def test_el_tope_de_io_por_internet_sale_de_la_constante(self):
        # Con el tope en 2, un IO 3 con poco internet es un error; antes solo se miraban IO 4 y 5 a mano.
        rutas = self.proyecto_con(usuarios_internet="10", indice_operabilidad="3")
        with mock.patch("listado.tablas.validacion_cruzada.TOPE_IO_INTERNET", (60, 2)):
            with self.assertRaises(SystemExit) as error:
                generar_tabla.main(comprobar=True, rutas=rutas)
        self.assertIn("IO 3 supera el tope 2", str(error.exception))


class ReglasEntreArchivos(unittest.TestCase):
    """Cada regla que relaciona los tres CSV, rota a propósito en una sola celda."""

    def error_al_cambiar(self, archivo, clave, **cambios):
        """El mensaje de validar() con los CSV de verdad y esas celdas cambiadas en la fila de `clave`."""
        tablas = {"paises": leer(RUTAS.paises, COLUMNAS_PAISES), "paises_pos": leer(RUTAS.paises_pos, COLUMNAS_POS),
                  "niveles_lenguas": leer(RUTAS.niveles_lenguas, COLUMNAS_NIVELES)}
        (fila,) = [f for _, f in tablas[archivo] if clave in (f.get("codigo"), f.get("lengua"))]
        fila.update(cambios)
        with self.assertRaises(SystemExit) as error:
            validar(*tablas.values())
        return str(error.exception)

    def test_cada_regla_rota_se_informa(self):
        # Malaui: chichewa (IP local 3) e inglés (IP 5). Santa Lucía: el inglés es la lengua local.
        casos = [
            ("niveles_lenguas", "chichewa", {"nivel": "4"}, "(chichewa): nivel 4 debería ser 3"),
            ("niveles_lenguas", "chichewa", {"palabras_anotadas": "muchas"}, "columnas numéricas no válidas"),
            ("niveles_lenguas", "chichewa", {"palabras_anotadas": "-5", "nivel": "1"}, "columnas numéricas no válidas"),
            ("niveles_lenguas", "chichewa", {"treebanks_ud": "-1"}, "columnas numéricas no válidas"),
            ("niveles_lenguas", "chichewa", {"paginas_web_pct": "nan"}, "columnas numéricas no válidas"),
            ("niveles_lenguas", "chichewa", {"paginas_web_pct": "-3"}, "columnas numéricas no válidas"),
            ("niveles_lenguas", "chichewa", {"paginas_web_pct": "250"}, "paginas_web_pct fuera de 0–100: 250"),
            ("niveles_lenguas", "chichewa", {"codigos": "NY"}, "(chichewa): codigos 'NY' debe ser uno o más ISO 639-3"),
            ("niveles_lenguas", "chichewa", {"codigos": ""}, "(chichewa): codigos '' debe ser uno o más ISO 639-3"),
            ("paises", "MW", {"pais": ""}, "pais '' está vacío o tiene espacios de más"),
            ("paises", "MW", {"pais": " Malaui"}, "pais ' Malaui' está vacío o tiene espacios de más"),
            ("paises", "MW", {"comentarios": ""}, "comentarios '' está vacío o tiene espacios de más"),
            ("paises", "MW", {"pib_per_capita_usd": "417.9"}, "pib_per_capita_usd debe ser un entero: 417.9"),
            ("paises_pos", "MW", {"indice_pos": "4"}, "IP 4 debería ser 5"),
            ("paises_pos", "MW", {"indice_pos_local": "2"}, "IP local 2 debería ser 3 (nivel de «chichewa»)"),
            ("paises_pos", "MW", {"idioma_principal": "chichewa; inventada"}, "lenguas sin nivel en niveles_lenguas.csv: ['inventada']"),
            ("paises_pos", "MW", {"comentarios_pos": ""}, "debe empezar por «IP por inglés"),
            ("paises_pos", "LC", {"comentarios_pos": "IP por inglés (mejor recurso listado)."}, "no debe empezar por «IP por»"),
            ("paises", "MW", {"alfabetizacion_adultos": "40"}, "supera el tope 1 de una alfabetización del 40.0 %"),
            ("paises_pos", "MW", {"codigo": "LC"}, "paises_pos.csv: códigos repetidos ['LC']"),
            ("paises_pos", "MW", {"codigo": "ZZ"}, "no tienen los mismos códigos; diferencia: ['MW', 'ZZ']"),
        ]
        for archivo, clave, cambios, mensaje in casos:
            with self.subTest(mensaje):
                self.assertIn(mensaje, self.error_al_cambiar(archivo, clave, **cambios))

    def test_un_encabezado_distinto_se_rechaza(self):
        with self.assertRaisesRegex(SystemExit, "Encabezado inesperado en paises.csv"):
            leer(RUTAS.paises, COLUMNAS_PAISES[::-1])

    def test_comprobar_nombra_lo_que_no_esta_al_dia_y_no_lo_escribe(self):
        carpeta = rutas_temporales(self).raiz
        igual, viejo, falta = carpeta / "igual.md", carpeta / "viejo.md", carpeta / "falta.md"
        igual.write_text("a", encoding="utf-8")
        viejo.write_text("viejo", encoding="utf-8")
        salidas = [(igual, "a"), (viejo, "nuevo"), (falta, "b")]
        self.assertEqual(comprobar_o_escribir(salidas, comprobar=True), ["viejo.md", "falta.md"])
        self.assertEqual((viejo.read_text(encoding="utf-8"), falta.exists()), ("viejo", False))
        comprobar_o_escribir(salidas, comprobar=False)
        self.assertEqual(comprobar_o_escribir(salidas, comprobar=True), [])


class ErroresDeEdicion(unittest.TestCase):
    """Descuidos al editar los CSV a mano: generar_tabla debe decir cuál es, no caerse ni dejarlo pasar."""

    def error_al_agregar(self, nombre, cambiar):
        rutas = proyecto_con_los_csv(self)
        ruta = getattr(rutas, nombre)
        lineas = ruta.read_text(encoding="utf-8").splitlines()
        ruta.write_text("\n".join(cambiar(lineas)) + "\n", encoding="utf-8")
        with self.assertRaises(SystemExit) as error:
            generar_tabla.main(comprobar=True, rutas=rutas)
        return str(error.exception)

    def test_una_lengua_repetida(self):
        self.assertIn("lengua repetida", self.error_al_agregar("niveles_lenguas", lambda l: l + [l[1]]))

    def test_una_fila_a_la_que_le_faltan_columnas(self):
        self.assertIn("número de columnas", self.error_al_agregar("niveles_lenguas", lambda l: l + ["Rara,xxx"]))
        self.assertIn("número de columnas", self.error_al_agregar(
            "paises_pos", lambda l: [l[0], ",".join(l[1].split(",")[:5]), *l[2:]]))

    def test_dos_filas_cortadas_y_un_pais_repetido_a_la_vez_no_hacen_caer_al_validador(self):
        def descuidos(lineas):
            repetido = lineas[10].replace(lineas[10].split(",")[1], lineas[11].split(",")[1], 1)
            return [lineas[0], "AF", "AL", *lineas[3:10], repetido, *lineas[11:]]
        mensaje = self.error_al_agregar("paises", descuidos)
        self.assertIn("país repetido", mensaje)
        self.assertEqual(mensaje.count("número de columnas"), 2)
        self.assertNotIn("None", mensaje)

    def test_una_region_mal_escrita(self):
        self.assertIn("region 'Azia' no es un valor válido", self.error_al_agregar(
            "paises", lambda l: [x.replace(",Asia,", ",Azia,") for x in l]))

    def test_un_pais_o_una_lengua_repetidos_y_un_codigo_en_minusculas(self):
        repetir_pais = lambda l: [*l, l[1].replace(l[1].split(",")[0], "ZZ", 1)]
        self.assertIn("país repetido", self.error_al_agregar("paises", repetir_pais))
        self.assertIn("mayúsculas", self.error_al_agregar("paises", lambda l: [l[0], l[1][:2].lower() + l[1][2:], *l[2:]]))

        def repetir_lengua(lineas):
            codigo, idiomas, resto = lineas[1].split(",", 2)
            return [lineas[0], f"{codigo},{idiomas}; {idiomas.split(';')[0]},{resto}", *lineas[2:]]
        self.assertIn("una lengua está repetida", self.error_al_agregar("paises_pos", repetir_lengua))


class OrdenYTextos(unittest.TestCase):
    def test_el_nombre_se_ordena_sin_acentos_como_en_la_vista(self):
        nombres = ["Libia", "Liberia", "Líbano", "México", "Moldavia", "Mónaco"]
        self.assertEqual(sorted(nombres, key=clave_nombre),
                         ["Líbano", "Liberia", "Libia", "México", "Moldavia", "Mónaco"])

    def test_una_barra_vertical_no_rompe_la_tabla_markdown(self):
        tabla = tabla_md("T", "n", ["A", "B"], [["uno | dos", "tres\ncuatro"]])
        self.assertIn("| uno \\| dos | tres cuatro |", tabla)

    def test_una_plantilla_sin_marcas_falla_con_un_mensaje_en_vez_de_dejar_la_vista_sin_datos(self):
        rutas = rutas_temporales(self, "mapa")
        plantilla = rutas.plantilla_vista
        plantilla.write_text('<script>const D = /*DATOS*/null; const M = /*MAPA*/null;</script>\n<div class="pagina"></div>',
                             encoding="utf-8")
        with self.assertRaises(SystemExit) as error:
            vista.vista_html([], {}, rutas=rutas)
        mensaje = str(error.exception)
        self.assertIn("vista_plantilla.html no tiene las marcas", mensaje)
        self.assertIn("/*ANIOS*/null", mensaje)
        self.assertIn("/*ESCENARIOS*/null", mensaje)
        self.assertNotIn("/*DATOS*/null", mensaje)

    def test_cada_script_y_estilo_de_la_plantilla_se_incluye_una_vez(self):
        carpeta = RUTAS.plantilla_vista.parent
        incluidos = re.findall(r"/\*ARCHIVO (\S+)\*/", RUTAS.plantilla_vista.read_text(encoding="utf-8"))
        self.assertEqual(sorted(incluidos), sorted(p.name for p in carpeta.iterdir() if p != RUTAS.plantilla_vista))

    def test_si_no(self):
        self.assertEqual([si_no(True), si_no(False)], ["sí", "no"])
        self.assertEqual(si_no(True, sin_acento=True), "si")

    def test_la_vista_busca_sin_acentos(self):
        for nombre, texto in (("plantilla", vista.leer_plantilla(RUTAS.plantilla_vista)),
                              ("vista.html", RUTAS.vista.read_text(encoding="utf-8"))):
            self.assertIn('normalize("NFD")', texto, nombre)
            self.assertNotIn(".toLowerCase().includes(texto)", texto, nombre)
