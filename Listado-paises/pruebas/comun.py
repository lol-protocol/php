"""Pruebas de los ayudantes comunes (listado/comun.py y listado/preparacion/valores_por_anio.py)."""
import unittest
from collections import defaultdict

from listado import comun
from listado.preparacion.valores_por_anio import en_anio, poner_dato
from pruebas.ayudas import rutas_temporales


class AyudantesComunes(unittest.TestCase):
    def test_serie_por_clave_salta_claves_y_valores_vacios_y_convierte(self):
        filas = [{"c": "AA", "a": "2000", "v": "1.5"}, {"c": "AA", "a": "2001", "v": ""},
                 {"c": "", "a": "2000", "v": "9"}, {"c": "BB", "a": "1999", "v": "0"}]
        self.assertEqual(comun.serie_por_clave(filas, lambda f: f["c"], lambda f: f["a"], lambda f: f["v"]),
                         {"AA": {2000: 1.5}, "BB": {1999: 0.0}})
        self.assertEqual(comun.serie_por_clave([{"c": "A", "a": 1, "v": 0}], lambda f: f["c"], lambda f: f["a"],
                                               lambda f: f["v"]), {"A": {1: 0.0}})  # 0 numérico no es vacío
        self.assertEqual(comun.serie_por_clave([{"c": "A", "a": 1, "v": "x"}], lambda f: f["c"], lambda f: f["a"],
                                               lambda f: f["v"], convertir=str), {"A": {1: "x"}})

    def test_lista_une_o_dice_que_no_hay(self):
        self.assertEqual(comun.lista(["AA", "BB"]), "AA, BB")
        self.assertEqual(comun.lista([]), "ninguno")
        self.assertEqual(comun.lista([], "ninguna"), "ninguna")

    def test_poner_dato_escribe_y_anota_o_deja_vacio_y_anota_la_falta(self):
        fila, faltan, detalle = {"codigo": "AA", "idh": "x"}, defaultdict(list), []
        poner_dato(fila, "idh", (2023, 0.5), "{:.3f}".format, "PNUD", faltan, detalle)
        self.assertEqual((fila["idh"], faltan, detalle), ("0.500", {}, [("AA", "idh", 2023, "PNUD")]))
        poner_dato(fila, "idh", None, "{:.3f}".format, "PNUD", faltan, detalle)
        self.assertEqual((fila["idh"], faltan, len(detalle)), ("", {"idh": ["AA"]}, 1))
        self.assertEqual(en_anio({2020: 1.0}, 2020), (2020, 1.0))
        self.assertIsNone(en_anio({2020: 1.0}, 2021))

    def test_una_fila_con_columnas_de_mas_no_trunca_el_archivo(self):
        ruta = rutas_temporales(self).paises
        comun.escribir_dicts(ruta, ["a"], [{"a": "1"}, {"a": "2"}])
        antes = ruta.read_bytes()
        with self.assertRaises(ValueError):
            comun.escribir_dicts(ruta, ["a"], [{"a": "1"}, {"a": "2", None: ["sobra"]}])
        self.assertEqual(antes, b"a\r\n1\r\n2\r\n")
        self.assertEqual(ruta.read_bytes(), antes)
