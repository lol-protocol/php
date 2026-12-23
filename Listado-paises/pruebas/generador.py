"""Pruebas del generador de tablas (generar_tabla.py y listado/tablas/)."""
import subprocess
import sys
import unittest

import generar_tabla
from listado.comun import filas_csv
from listado.niveles import lenguas_de
from listado.tablas.escenarios import ESCENARIOS_GEN, ESCENARIOS_POS, puestos
from pruebas.ayudas import RUTAS


class GeneradorDeTablas(unittest.TestCase):
    def test_los_datos_del_proyecto_son_validos_y_las_tablas_estan_al_dia(self):
        generar_tabla.main(comprobar=True)

    def test_un_argumento_mal_escrito_se_rechaza_en_vez_de_reescribir_las_salidas(self):
        for script in ("generar_tabla.py", "historia_poblacion.py"):
            corrida = subprocess.run([sys.executable, script, "--comprobr"], cwd=RUTAS.raiz, capture_output=True, text=True)
            self.assertEqual(corrida.returncode, 2, script)
            self.assertIn("--comprobr", corrida.stderr)

    def test_puestos_comparten_el_puesto_en_empate_y_saltan_al_siguiente(self):
        registros = [{"c": "A", "p": 9}, {"c": "B", "p": 9}, {"c": "C", "p": 4}, {"c": "D", "p": 1}]
        resultado = puestos(registros, lambda d: d["p"], lambda d: d["c"] == "D")
        self.assertEqual(resultado, {"A": 1, "B": 1, "C": 3, "D": None})

    def test_ip_es_el_maximo_de_las_lenguas_y_ip_local_el_de_la_primera(self):
        niveles = {f["lengua"]: int(f["nivel"]) for f in filas_csv(RUTAS.niveles_lenguas)}
        for f in filas_csv(RUTAS.paises_pos):
            lenguas = lenguas_de(f)
            self.assertEqual(int(f["indice_pos"]), max(niveles[l] for l in lenguas), f["codigo"])
            self.assertEqual(int(f["indice_pos_local"]), niveles[lenguas[0]], f["codigo"])

    def test_la_prioridad_y_exclusion_del_csv_final_coinciden_con_la_regla_vigente(self):
        """priorizacion.csv sale de ESCENARIOS_GEN[0]/ESCENARIOS_POS[0], no de una fórmula aparte que podría
        desincronizarse de la etiquetada «Vigente» en escenarios.md."""
        _, puntaje_gen, excluido_gen = ESCENARIOS_GEN[0]
        _, puntaje_pos, excluido_pos = ESCENARIOS_POS[0]
        for f in filas_csv(RUTAS.priorizacion):
            d = {"ig": int(f["indice_genealogia"]), "io": int(f["indice_operabilidad"]),
                 "il": int(f["indice_lectura"]), "ipl": int(f["indice_pos_local"])}
            self.assertEqual(int(f["prioridad_genealogia"]), puntaje_gen(d), f["codigo"])
            self.assertEqual(f["excluido_genealogia"] == "si", excluido_gen(d), f["codigo"])
            self.assertEqual(int(f["prioridad_pos"]), puntaje_pos(d), f["codigo"])
            self.assertEqual(f["excluido_pos"] == "si", excluido_pos(d), f["codigo"])
