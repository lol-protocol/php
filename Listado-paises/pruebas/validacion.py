"""Pruebas de la validación de los CSV, el orden y el texto de las tablas (listado/tablas/)."""
import csv
import shutil
import unittest
from unittest import mock

import generar_tabla
from listado.comun import filas_csv
from listado.tablas import vista
from listado.tablas.columnas import COLUMNAS_PAISES, ESCALAS_PAISES, NUMERICAS_PAISES, RANGOS
from listado.tablas.formato import clave_nombre, si_no, tabla_md
from listado.tablas.validacion_fila import errores_de_fila
from pruebas.ayudas import RUTAS, rutas_temporales


class ValidacionDeFilas(unittest.TestCase):
    def setUp(self):
        self.rutas = rutas_temporales(self)

    def fila_de_ejemplo(self, **cambios):
        return {**filas_csv(RUTAS.paises)[0], **cambios}

    def errores(self, fila):
        return errores_de_fila("x", 2, fila, ESCALAS_PAISES, NUMERICAS_PAISES)

    def proyecto_con(self, **cambios):
        """Rutas de un proyecto temporal con los CSV de verdad y la primera fila de paises.csv cambiada."""
        shutil.copy(RUTAS.paises_pos, self.rutas.paises_pos)
        shutil.copy(RUTAS.niveles_lenguas, self.rutas.niveles_lenguas)
        filas = filas_csv(RUTAS.paises)
        filas[0].update(cambios)
        with self.rutas.paises.open("w", encoding="utf-8", newline="") as f:
            escritor = csv.DictWriter(f, fieldnames=COLUMNAS_PAISES)
            escritor.writeheader()
            escritor.writerows(filas)
        return self.rutas

    def test_la_fila_del_proyecto_no_da_errores(self):
        self.assertEqual(self.errores(self.fila_de_ejemplo()), [])

    def test_un_numero_negativo_o_no_finito_es_un_error(self):
        for campo, valor, texto in (("poblacion_millones", "nan", "finito"), ("pib_per_capita_usd", "inf", "finito"),
                                    ("pib_per_capita_usd", "-500", "negativo"), ("idh", "-0.1", "negativo")):
            errores = self.errores(self.fila_de_ejemplo(**{campo: valor}))
            self.assertTrue(any(campo in e and texto in e for e in errores), (campo, valor, errores))

    def test_los_emigrantes_no_pasan_del_100_por_ciento(self):
        self.assertIn("emigrantes_pct", RANGOS)
        with self.assertRaises(SystemExit) as error:
            generar_tabla.main(comprobar=True, rutas=self.proyecto_con(emigrantes_pct="250"))
        self.assertIn("emigrantes_pct fuera de 0–100: 250", str(error.exception))

    def test_el_tope_de_io_por_internet_sale_de_la_constante(self):
        # Con el tope en 2, un IO 3 con poco internet es un error; antes solo se miraban IO 4 y 5 a mano.
        rutas = self.proyecto_con(usuarios_internet="10", indice_operabilidad="3")
        with mock.patch("listado.tablas.validacion.TOPE_IO_INTERNET", (60, 2)):
            with self.assertRaises(SystemExit) as error:
                generar_tabla.main(comprobar=True, rutas=rutas)
        self.assertIn("IO 3 supera el tope 2", str(error.exception))


class ErroresDeEdicion(unittest.TestCase):
    """Descuidos al editar los CSV a mano: generar_tabla debe decir cuál es, no caerse ni dejarlo pasar."""

    def error_al_agregar(self, nombre, cambiar):
        rutas = rutas_temporales(self)
        for ruta in ("paises", "paises_pos", "niveles_lenguas"):
            shutil.copy(getattr(RUTAS, ruta), getattr(rutas, ruta))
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
        rutas = rutas_temporales(self)
        plantilla = rutas.plantilla_vista
        plantilla.write_text('<script>const D = /*DATOS*/null; const M = /*MAPA*/null;</script>\n<div class="pagina"></div>',
                             encoding="utf-8")
        shutil.copy(RUTAS.mapa, rutas.mapa)
        with self.assertRaises(SystemExit) as error:
            vista.vista_html([], {}, rutas=rutas)
        mensaje = str(error.exception)
        self.assertIn("vista_plantilla.html no tiene las marcas", mensaje)
        self.assertIn("/*ANIOS*/null", mensaje)
        self.assertIn("/*ESCENARIOS*/null", mensaje)
        self.assertNotIn("/*DATOS*/null", mensaje)

    def test_si_no(self):
        self.assertEqual([si_no(True), si_no(False)], ["sí", "no"])
        self.assertEqual(si_no(True, sin_acento=True), "si")

    def test_la_vista_busca_sin_acentos(self):
        for nombre, texto in (("plantilla", vista.leer_plantilla(RUTAS.plantilla_vista)),
                              ("vista.html", RUTAS.vista.read_text(encoding="utf-8"))):
            self.assertIn('normalize("NFD")', texto, nombre)
            self.assertNotIn(".toLowerCase().includes(texto)", texto, nombre)
