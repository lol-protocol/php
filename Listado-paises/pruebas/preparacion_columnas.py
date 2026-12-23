"""Pruebas de natalidad y columnas que arma preparar_datos (listado/preparacion/)."""
import json
import shutil
import tempfile
import unittest
from pathlib import Path

import historia_poblacion
from listado.comun import ANIO_PIB_NOMINAL, ANIO_PIB_NOMINAL_MINIMO, filas_csv
from listado.poblacion.nacimientos import ANIO_FIN
from listado.preparacion.valores_por_anio import formato_millones, pib_nominal, ultimo_dato
from listado.preparacion.constantes import FACTOR_NATALIDAD
from listado.preparacion.lectores import leer_bm_api
from listado.preparacion.natalidad import natalidad_pais
from pruebas.ayudas import RUTAS, rutas_temporales


class ColumnasPreparadas(unittest.TestCase):
    def test_natalidad_escala_la_ultima_tasa_con_la_fecundidad(self):
        fin = ANIO_FIN
        serie = natalidad_pais({fin - 2: 30.0}, {fin - 2: 3.0, fin - 1: 2.0})
        self.assertEqual(serie[fin - 2], 30.0)
        self.assertAlmostEqual(serie[fin - 1], 20.0)  # 30 x 2 / 3
        self.assertEqual(serie[fin], 30.0)  # sin fecundidad ese año: la última tasa
        self.assertNotIn(fin + 1, natalidad_pais({fin + 1: 30.0}, {}))

    def test_la_api_del_banco_mundial_en_varias_paginas_se_rechaza(self):
        carpeta = tempfile.mkdtemp()
        self.addCleanup(shutil.rmtree, carpeta)
        ruta = Path(carpeta) / "bm.json"
        ruta.write_text(json.dumps([{"pages": 2}, []]), encoding="utf-8")
        with self.assertRaises(SystemExit):
            leer_bm_api(ruta)
        ruta.write_text(json.dumps([{"pages": 1}, [{"countryiso3code": "AAA", "date": "2020", "value": 1.5}]]),
                        encoding="utf-8")
        self.assertEqual(leer_bm_api(ruta), {"AAA": {2020: 1.5}})

    def test_natalidad_del_banco_mundial_solo_despues_de_gapminder_o_completa_sin_el(self):
        bm = {2000: 20.0, 2015: 18.0, 2016: 10.0}
        con_gapminder = natalidad_pais({2000: 30.0, 2015: 25.0}, {}, bm)
        self.assertEqual((con_gapminder[2000], con_gapminder[2015], con_gapminder[2016]), (30.0, 25.0, 10.0))
        sin_gapminder = natalidad_pais({}, {1990: 2.0}, bm)
        self.assertEqual((sin_gapminder[1990], sin_gapminder[2000], sin_gapminder[2015]), (14.0, 20.0, 18.0))
        self.assertEqual(sin_gapminder[2008], 20.0 + (18.0 - 20.0) * 8 / 15)  # hueco: interpolación

    def test_natalidad_sin_tasa_usa_la_fecundidad_y_sin_nada_queda_vacia(self):
        self.assertEqual(natalidad_pais({}, {1900: 6.0}), {1900: FACTOR_NATALIDAD * 6.0})
        self.assertEqual(natalidad_pais({}, {}), {})

    def test_millones_con_tres_cifras_significativas_como_minimo(self):
        self.assertEqual([formato_millones(p) for p in (1_450_900_000, 67_500_000, 4_000_000, 185_482, 33_606, 9_000)],
                         ["1450.9", "67.5", "4.00", "0.185", "0.034", "0.009"])
        for personas in range(100_000, 1_000_000, 1_237):  # por debajo de un millón, un error de 0,5 % como mucho
            self.assertLessEqual(abs(float(formato_millones(personas)) * 1e6 - personas) / personas, 0.005)

    def test_ultimo_dato_solo_si_es_desde_el_anio_minimo(self):
        self.assertEqual(ultimo_dato({2015: 50.0, 2022: 60.0}, 2010), (2022, 60.0))
        self.assertIsNone(ultimo_dato({2008: 50.0}, 2010))
        self.assertIsNone(ultimo_dato({}, 2010))

    def test_pib_nominal_usa_el_ultimo_anio_con_dato_dentro_del_rango(self):
        self.assertEqual(pib_nominal({ANIO_PIB_NOMINAL - 1: 200.0, ANIO_PIB_NOMINAL - 2: 100.0}),
                         (ANIO_PIB_NOMINAL - 1, 200.0))
        self.assertIsNone(pib_nominal({ANIO_PIB_NOMINAL_MINIMO - 1: 100.0}))

    def test_la_columna_de_nacidos_coincide_con_el_calculo_sobre_los_archivos_de_entrada(self):
        rutas = rutas_temporales(self)
        for origen, destino in ((RUTAS.paises, rutas.paises), (RUTAS.poblacion_larga, rutas.poblacion_larga),
                                (RUTAS.natalidad, rutas.natalidad)):
            shutil.copy(origen, destino)
        historia_poblacion.main(rutas)
        guardado = {f["codigo"]: f["poblacion_historica_acumulada"] for f in filas_csv(RUTAS.paises)}
        calculado = {f["codigo"]: f["poblacion_historica_acumulada"] for f in filas_csv(rutas.paises)}
        self.assertEqual(guardado, calculado)
