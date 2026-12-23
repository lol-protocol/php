"""Lo que comparten las pruebas: imports comunes, `carpeta_temporal`, `escribir` y `Plantilla` (una carpeta datos/ temporal con filas válidas)."""
import collections
import csv
import inspect
import json
import tempfile
import unittest
from pathlib import Path
from unittest import mock

import comun
import consultas
import consultas_londres
import descargar_fuentes
import fuentes_urls
import epidemias_md
import generar_tabla as g
import paginas_md
import revisiones_md
import validacion
import validacion_base
import validacion_series
import vista_html
import leer_rda
import modelo
import modelo_ajuste
import modelo_lectura
import preparar_alias
import preparar_bandas
import preparar_constantes
import preparar_construir
import preparar_historicos
import preparar_lectores
import preparar_series
import textos



def escribir_csv(ruta, cabecera, filas):
    """Escribe un CSV de prueba (UTF-8, con su encabezado) y devuelve su ruta."""
    with Path(ruta).open("w", encoding="utf-8", newline="") as f:
        e = csv.writer(f)
        e.writerow(cabecera)
        e.writerows(filas)
    return Path(ruta)


def carpeta_temporal(prueba):
    """Una carpeta vacía que existe mientras dura `prueba` (la borra sola al terminar)."""
    tmp = tempfile.TemporaryDirectory()
    prueba.addCleanup(tmp.cleanup)
    return Path(tmp.name)


def escribir(carpeta, nombre, filas):
    escribir_csv(carpeta / f"{nombre}.csv", validacion_base.COLUMNAS[nombre], filas)


class Plantilla(unittest.TestCase):
    """Una carpeta datos/ temporal con filas válidas, que cada prueba estropea a su manera."""

    def setUp(self):
        self.datos = carpeta_temporal(self)
        escribir(self.datos, "revisiones", [])
        escribir(self.datos, "paises", [("CL", "Chile", "América"), ("GB", "Reino Unido", "Europa")])
        escribir(self.datos, "causas_modernas", [("tuberculosis", "Tuberculosis", "Tuberculosis", "A15;A16", "infecciosa")])
        escribir(self.datos, "causas_historicas", [("tisis", "spa", "tuberculosis", "alta", "", "", "", "borrador", "")])
        escribir(self.datos, "epidemias", [("peste", "Peste", "Y. pestis", "", "1346", "1353", "Europa;Asia", "", "", "", "", "media", "", "borrador", "")])
        escribir(self.datos, "hereditarias", [("fq", "Fibrosis quística", "Cystic fibrosis", "autosómica recesiva", "219700", "MONDO:0009061", "todas las poblaciones", "infancia", "", "borrador", "")])
        escribir(self.datos, "hitos_registro", [("CL", "civil", "1885", "", "borrador", "")])
        escribir(self.datos, "modelo_logcuadratico", [(sexo, str(e), "-1", "1", "0", "0") for sexo in modelo.SEXOS for e in modelo.EDADES])
        escribir(self.datos, "londres_muertes", [("1665", "97306", "655", "verificado", "londres-owid")])
        escribir(self.datos, "inglaterra_tasas", [("1541", "39.84", "29.41", "verificado", "wrigley-schofield-owid")])
        escribir(self.datos, "esperanza_vida", [])
        # validar() lee de comun.DATOS a través de leer_csv(DATOS / ...), que validacion_base y validacion importaron.
        for modulo in (validacion_base, validacion):
            parche = mock.patch.object(modulo, "DATOS", self.datos)
            parche.start()
            self.addCleanup(parche.stop)

    def errores(self):
        return validacion.validar()[0]

    def assertHayError(self, *fragmentos, errores=None, msg=None):
        """Falla si ningún error contiene todos los `fragmentos`; por omisión mira los de `self.errores()`."""
        errores = self.errores() if errores is None else errores
        self.assertTrue(any(all(f in e for f in fragmentos) for e in errores), msg or errores)

    def cambiar(self, nombre, indice, columna, valor):
        columnas, filas = comun.leer_csv(self.datos / f"{nombre}.csv")
        filas[indice][columna] = valor
        escribir(self.datos, nombre, [[f[c] for c in columnas] for f in filas])


class FilasDeEsperanza:
    """Para las pruebas sobre los datos reales de esperanza_vida.csv: sus filas y un índice por (país, desde, sexo, edad)."""

    @classmethod
    def setUpClass(cls):
        cls.filas = comun.filas_csv("esperanza_vida")
        cls.indice = {(f["codigo"], f["desde"], f["sexo"], f["edad"]): f for f in cls.filas}
