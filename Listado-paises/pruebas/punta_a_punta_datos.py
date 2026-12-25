"""Prueba de punta a punta de preparar_datos.main sobre fuentes sintéticas mínimas."""
import unittest

import preparar_datos
from listado.comun import ANIO_PIB_NOMINAL, filas_csv, serie_por_clave
from listado.descarga.catalogo import FUENTES_RETIRADAS
from pruebas.ayudas import por_clave, rutas_temporales
from pruebas.fuentes_sinteticas import escribir_fuentes


class PrepararDatosDePuntaAPunta(unittest.TestCase):
    """Seis países: AA está en todas las fuentes; BB no está en OWID y usa la población del Banco
    Mundial; CC solo está en la población de Gapminder (serie larga, sin población actual);
    DD y EE, en la serie histórica de OWID (DD desde su poblamiento, EE desde 1800); FF tiene datos en 0.
    """

    def setUp(self):
        self.rutas = rutas_temporales(self)
        self.d = self.rutas.raiz

    def preparar(self, sin=()):
        """Corre preparar_datos con las fuentes sintéticas, menos los argumentos de `sin`."""
        fuentes = escribir_fuentes(self.d)
        preparar_datos.main([x for par in fuentes.items() if par[0] not in sin for x in par], self.rutas)

    def serie_larga(self):
        """código -> {año: población} de poblacion_larga.csv."""
        return serie_por_clave(filas_csv(self.rutas.poblacion_larga), "codigo", "anio", "poblacion", int)

    def test_las_fuentes_retiradas_son_opcionales(self):
        self.preparar(sin=[f"--{fuente}" for fuente in FUENTES_RETIRADAS])
        larga = self.serie_larga()
        self.assertEqual(larga["AA"][1500], 800_000)  # sin Clio-Infra: HYDE con la cuota de 1700
        self.assertNotIn("CC", larga)  # solo estaba en la población de Gapminder

    def test_prepara_las_columnas_la_serie_larga_y_la_natalidad(self):
        self.preparar()
        paises = por_clave(self.rutas.paises)
        aa, bb, cc = paises["AA"], paises["BB"], paises["CC"]
        self.assertEqual(aa["poblacion_millones"], "4.00")
        self.assertEqual(aa["idh"], "0.800")
        self.assertEqual(aa["pib_per_capita_usd"], "20000")
        self.assertEqual(aa["pib_per_capita_ppa_usd"], "30000")
        self.assertEqual(aa["alfabetizacion_adultos"], "")  # 2009 es anterior al mínimo
        self.assertEqual(aa["usuarios_internet"], "80.0")
        self.assertEqual(aa["emigrantes_pct"], "10.0")  # 400 000 / 4 000 000
        self.assertEqual((aa["libertad_fh"], aa["democracia_eiu"], aa["corrupcion_cpi"]), ("parcial", "61.5", "45"))
        self.assertEqual(bb["libertad_fh"], "")  # 2010 es anterior al mínimo
        self.assertEqual(bb["poblacion_millones"], "0.250")  # Banco Mundial, sin OWID
        self.assertEqual(bb["pib_per_capita_usd"], "10000")  # de dos años antes
        self.assertEqual(bb["alfabetizacion_adultos"], "70.0")  # manda Gapminder, aunque el Banco Mundial tenga 2023
        self.assertEqual(paises["EE"]["alfabetizacion_adultos"], "65.0")  # sin Gapminder: Banco Mundial
        self.assertEqual(paises["FF"]["alfabetizacion_adultos"], "")  # el del Banco Mundial es de 2009
        self.assertEqual(cc["poblacion_millones"], "")  # Gapminder no da la población actual
        # DD no está en co2-data pero sí en la serie histórica de OWID (2023, 50 000): esa es su población.
        self.assertEqual(paises["DD"]["poblacion_millones"], "0.050")
        # Un 0 de la fuente es un dato, no un dato que falta.
        ff = paises["FF"]
        self.assertEqual((ff["idh"], ff["pib_per_capita_ppa_usd"], ff["emigrantes_pct"]), ("0.000", "0", "0.0"))
        detalle = {(f["codigo"], f["columna"]): (f["anio"], f["fuente"]) for f in filas_csv(self.rutas.datos_detalle)}
        self.assertEqual(detalle[("BB", "poblacion_millones")], ("2024", "Banco Mundial"))
        self.assertEqual(detalle[("BB", "pib_per_capita_usd")], (str(ANIO_PIB_NOMINAL - 2), "Banco Mundial"))
        self.assertEqual(detalle[("BB", "alfabetizacion_adultos")], ("2020", "UNESCO vía Gapminder"))
        self.assertEqual(detalle[("EE", "alfabetizacion_adultos")], ("2021", "UNESCO vía Banco Mundial"))
        self.assertNotIn(("CC", "poblacion_millones"), detalle)
        self.assertEqual(detalle[("DD", "poblacion_millones")], ("2023", "Our World in Data (serie histórica)"))

        larga = self.serie_larga()
        # AA: Clio 1500 empalmado con Maddison 1700 (factor 800 000 / 640 000 = 1,25), y antes HYDE
        # con la cuota de 1500.
        self.assertEqual(larga["AA"][1500], 375_000)
        self.assertEqual(larga["AA"][1700], 800_000)
        self.assertEqual(larga["AA"][-10000], round(375_000 / 1e8 * 1e6))
        self.assertEqual(larga["BB"][1960], 100_000)
        self.assertNotIn(2030, larga["CC"])  # la proyección de Gapminder no entra
        self.assertEqual(larga["CC"][2010], 5000)
        self.assertEqual(larga["CC"][2024], 6000)  # extendida con Europa: 5000 x 1,2e8 / 1e8
        self.assertEqual(min(larga["DD"]), 1600)  # nada antes del poblamiento, ni Maddison ni HYDE
        self.assertEqual(min(larga["EE"]), -10000)  # empieza en 1800: HYDE completa hacia atrás

        natalidad = {(f["codigo"], int(f["anio"])): float(f["tasa_por_mil"])
                     for f in filas_csv(self.rutas.natalidad)}
        self.assertEqual(natalidad[("AA", 2015)], 30.0)
        self.assertEqual(natalidad[("AA", 2016)], 20.0)  # entre Gapminder 2015 (30) y Banco Mundial 2017 (10)
        self.assertEqual(natalidad[("AA", 2017)], 10.0)  # Banco Mundial
        self.assertEqual(natalidad[("EE", 2020)], 12.0)
