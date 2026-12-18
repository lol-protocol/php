"""Comprobaciones sobre los datos reales de datos/: Londres, Inglaterra, esperanza de vida, plausibilidad y normalización."""
from .apoyo import *  # noqa: F401,F403


class LondresYColeraTest(unittest.TestCase):
    def escribir(self, carpeta, nombre, cabecera, filas):
        ruta = Path(carpeta) / nombre
        with ruta.open("w", encoding="utf-8", newline="") as f:
            e = csv.writer(f)
            e.writerow(cabecera)
            e.writerows(filas)
        return ruta

    def test_construir_londres_salta_los_vacios_y_ordena(self):
        cab = ["Entity", "Year", "Deaths from Smallpox in London (X)", "Deaths from all causes in London (X)", "Tasa"]
        with tempfile.TemporaryDirectory() as tmp:
            ruta = self.escribir(tmp, "l.csv", cab, [
                ["UK", 1666, 38.0, 12738.0, 0.3], ["UK", 1665, 655, 97306, 0.7], ["UK", 1650, "", 5000, ""]])
            self.assertEqual(preparar_historicos.construir_londres(ruta), [
                [1665, 97306, 655, "verificado", preparar_constantes.FUENTE_LONDRES],
                [1666, 12738, 38, "verificado", preparar_constantes.FUENTE_LONDRES]])

    def test_construir_paises(self):
        with tempfile.TemporaryDirectory() as tmp:
            ruta = self.escribir(tmp, "p.csv", ["codigo", "pais", "tipo", "region"],
                                 [["GB", "Reino Unido", "estado", "Europa"], ["CL", "Chile", "estado", "América"]])
            self.assertEqual(preparar_historicos.construir_paises(ruta), [["CL", "Chile", "América"], ["GB", "Reino Unido", "Europa"]])

    def fila_colera(self, **cambios):
        fila = {"id": "c", "fuente": preparar_constantes.FUENTE_COLERA, "hasta": "1832", "muertes_min": "31000", "muertes_max": "31000"}
        return fila | cambios

    def test_la_cifra_de_colera_debe_ser_la_de_la_fuente(self):
        with tempfile.TemporaryDirectory() as tmp:
            ruta = self.escribir(tmp, "c.csv", ["Entity", "Year", "Cholera deaths"], [["GB", 1832, 31000], ["GB", 1849, 62000]])
            preparar_historicos.comprobar_colera(ruta, [self.fila_colera(), self.fila_colera(fuente="otra", muertes_min="1", muertes_max="2")])
            for malo in (self.fila_colera(muertes_min="30000"), self.fila_colera(muertes_max="32000"),
                         self.fila_colera(hasta="1900")):
                with self.assertRaises(SystemExit):
                    preparar_historicos.comprobar_colera(ruta, [malo])


class InglaterraTest(unittest.TestCase):
    def test_construir_inglaterra_salta_los_vacios_y_ordena(self):
        cab = ["Entity", "Year", "Crude Birth Rate (per 1,000) (X)", "Crude Death Rate (per 1,000) (X)"]
        with tempfile.TemporaryDirectory() as tmp:
            ruta = Path(tmp) / "i.csv"
            with ruta.open("w", encoding="utf-8", newline="") as f:
                e = csv.writer(f)
                e.writerow(cab)
                e.writerows([["England", 1546, 37.06, 31.24], ["England", 1541, 39.84, 29.41], ["England", 1543, "", 30.0]])
            self.assertEqual(preparar_historicos.construir_inglaterra(ruta), [
                [1541, "39.84", "29.41", "verificado", preparar_constantes.FUENTE_INGLATERRA],
                [1546, "37.06", "31.24", "verificado", preparar_constantes.FUENTE_INGLATERRA]])


class EsperanzaDeVidaRealTest(unittest.TestCase):
    """Sobre los datos reales de esperanza_vida.csv."""

    @classmethod
    def setUpClass(cls):
        cls.filas = comun.filas_csv("esperanza_vida")
        cls.indice = {(f["codigo"], f["desde"], f["sexo"], f["edad"]): f for f in cls.filas}

    def test_hay_datos(self):
        self.assertGreater(len(self.filas), 5000)
        self.assertGreater(len({f["codigo"] for f in self.filas}), 150)

    def test_solo_las_edades_que_hay(self):
        self.assertEqual({f["edad"] for f in self.filas}, {"0", "5", "15", "30", "45", "60"})
        # Antes de 1800 solo hay la esperanza al nacer, de los pocos países con datos (ver test_antes_de_1800).
        self.assertEqual({f["edad"] for f in self.filas if int(f["desde"]) < 1800}, {"0"})

    def test_calidad_c_antes_de_1950_y_siempre_para_lo_modelado(self):
        for f in self.filas:
            modelada = f["fuente"] in (preparar_constantes.FUENTE_MODELO, preparar_constantes.FUENTE_MODELO_SEXO, preparar_constantes.FUENTE_RILEY)
            self.assertEqual(f["calidad"], "C" if modelada or int(f["desde"]) < 1950 else "B", f)

    def test_las_edades_modeladas_son_las_que_se_dicen(self):
        modeladas = {f["edad"] for f in self.filas if f["fuente"] == preparar_constantes.FUENTE_MODELO}
        self.assertEqual(modeladas, {str(e) for e in preparar_constantes.EDADES_DEL_MODELO})
        for f in self.filas:
            if f["fuente"] == preparar_constantes.FUENTE_MODELO:
                self.assertEqual(f["sexo"], "T")
                self.assertTrue(0 < float(f["supervivencia_hasta_edad"]) < 1, f)
            if f["fuente"] == preparar_constantes.FUENTE_MODELO_SEXO:
                self.assertIn(f["sexo"], ("F", "M"))
                self.assertGreaterEqual(int(f["desde"]), 1950)
                # A los 5 años no se guarda la supervivencia: sería la de ambos sexos, no la de este.
                self.assertEqual(f["supervivencia_hasta_edad"] == "", f["edad"] == "5", f)

    def test_la_edad_esperada_de_muerte_no_baja_con_la_edad(self):
        # Quien llega a una edad mayor muere, en promedio, a una edad igual o mayor: x + e(x) no decrece. Entre la
        # edad 5 (derivada) y la 15 (modelada) hay una tolerancia por venir de dos métodos.
        for (codigo, desde, sexo, edad), f in self.indice.items():
            if edad == "15":
                f5 = self.indice[(codigo, desde, sexo, "5")]
                self.assertGreaterEqual(15 + float(f["esperanza_restante"]), 5 + float(f5["esperanza_restante"]) - 0.25, f)
                if f5["supervivencia_hasta_edad"]:
                    self.assertLess(float(f["supervivencia_hasta_edad"]), float(f5["supervivencia_hasta_edad"]) + 1e-9, f)
        for codigo, desde, sexo in {(c, d, s) for (c, d, s, e) in self.indice if e == "15"}:
            previo = None
            for edad in ("15", "30", "45", "60"):
                f = self.indice[(codigo, desde, sexo, edad)]
                actual = (int(edad) + float(f["esperanza_restante"]), float(f["supervivencia_hasta_edad"]))
                if previo is not None:
                    self.assertGreaterEqual(actual[0], previo[0] - 0.06, (codigo, desde, edad))
                    # Con tres decimales, dos edades seguidas con mortalidad casi nula pueden quedar iguales.
                    self.assertLessEqual(actual[1], previo[1], (codigo, desde, edad))
                previo = actual

    def test_toda_fila_de_edad_5_tiene_su_fila_de_edad_0_y_cuadra(self):
        for (codigo, desde, sexo, edad), f in self.indice.items():
            if edad == "5" and sexo == "T":
                e0 = float(self.indice[(codigo, desde, "T", "0")]["esperanza_restante"])
                self.assertGreaterEqual(float(f["esperanza_restante"]) + 5, e0 - 0.06, f)
                self.assertTrue(0 < float(f["supervivencia_hasta_edad"]) < 1, f)

    def test_los_valores_son_plausibles(self):
        for f in self.filas:
            if f["edad"] == "0":
                self.assertTrue(15 <= float(f["esperanza_restante"]) <= 90, f)

    def test_los_periodos_son_decadas_completas(self):
        for f in self.filas:
            self.assertEqual(int(f["hasta"]) - int(f["desde"]), 9, f)
            self.assertEqual(int(f["desde"]) % 10, 0, f)

    def test_cada_fila_dice_su_fuente_con_un_identificador_conocido(self):
        self.assertEqual({f["fuente"] for f in self.filas},
                         {preparar_constantes.FUENTE_E0, preparar_constantes.FUENTE_E5, preparar_constantes.FUENTE_SEXO, preparar_constantes.FUENTE_MODELO, preparar_constantes.FUENTE_MODELO_SEXO, preparar_constantes.FUENTE_RILEY})

    def test_toda_fila_trae_su_banda_y_contiene_a_la_cifra(self):
        for f in self.filas:
            self.assertTrue(f["incertidumbre_baja"] != "" and f["incertidumbre_alta"] != "", f)
            self.assertLessEqual(float(f["incertidumbre_baja"]), float(f["esperanza_restante"]), f)
            self.assertGreaterEqual(float(f["incertidumbre_alta"]), float(f["esperanza_restante"]), f)

    def test_las_bandas_son_mas_anchas_cuanto_mas_atras(self):
        def ancho(codigo, desde):
            f = self.indice[(codigo, str(desde), "T", "0")]
            return float(f["incertidumbre_alta"]) - float(f["incertidumbre_baja"])
        self.assertGreater(ancho("SE", 1800), ancho("SE", 1900))
        self.assertGreater(ancho("SE", 1900), ancho("SE", 1950))
        self.assertAlmostEqual(ancho("SE", 1950), 2 * 0.6, places=1)
        self.assertAlmostEqual(ancho("SE", 1900), 2 * 5.0, places=1)
        self.assertAlmostEqual(ancho("SE", 1800), 2 * 8.0, places=1)
        self.assertAlmostEqual(ancho("GB", 1540), 2 * 10.0, places=1)

    def test_antes_de_1800_cuatro_paises_y_cinco_regiones_y_solo_la_esperanza_al_nacer(self):
        previas = [f for f in self.filas if int(f["desde"]) < 1800]
        self.assertEqual({f["codigo"] for f in previas}, {"GB", "SE", "FI", "DK", "R:África", "R:América", "R:Asia", "R:Europa", "R:Oceanía"})
        for f in previas:
            if f["codigo"].startswith("R:"):
                self.assertEqual(f["desde"], "1770", f)   # el valor previo a la transición, que Riley fija en 1770
        for f in previas:
            self.assertEqual((f["sexo"], f["edad"], f["fuente"], f["calidad"]), ("T", "0", preparar_constantes.FUENTE_RILEY, "C"), f)
            self.assertEqual(int(f["desde"]) % 10, 0, f)
        self.assertEqual(min(int(f["desde"]) for f in previas), 1540)

    def test_mujeres_y_hombres_desde_1950_con_todas_las_edades_modeladas(self):
        for sexo in ("F", "M"):
            edades = {f["edad"] for f in self.filas if f["sexo"] == sexo}
            self.assertEqual(edades, {"0", "5", "15", "30", "45", "60"}, sexo)
            self.assertGreaterEqual(min(int(f["desde"]) for f in self.filas if f["sexo"] == sexo), 1950)

    def test_las_mujeres_viven_mas_que_los_hombres_a_los_15_y_los_60_casi_siempre(self):
        mas, total = 0, 0
        for (codigo, desde, sexo, edad), f in self.indice.items():
            if sexo == "F" and edad in ("15", "60") and (codigo, desde, "M", edad) in self.indice:
                total += 1
                mas += float(f["esperanza_restante"]) >= float(self.indice[(codigo, desde, "M", edad)]["esperanza_restante"])
        self.assertGreater(total, 1000)
        self.assertGreater(mas / total, 0.95)

    def test_esta_al_dia_con_construir_para_un_pais_conocido(self):
        # Cualquier cambio a mano de una fila de edad 5 la desalinearía de su fila de edad 0.
        f0, f5 = self.indice[("SE", "1900", "T", "0")], self.indice[("SE", "1900", "T", "5")]
        self.assertEqual(f5["fuente"], preparar_constantes.FUENTE_E5)
        self.assertEqual(f0["fuente"], preparar_constantes.FUENTE_E0)


class EpidemiasYLondresRealesTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.epidemias = {f["id"]: f for f in comun.filas_csv("epidemias")}
        cls.londres = {int(f["anio"]): f for f in comun.filas_csv("londres_muertes")}

    def test_los_numeros_citados_en_el_texto_de_la_peste_de_londres_son_los_de_la_serie(self):
        texto = self.epidemias["peste_de_londres_1665"]["mortalidad"]
        self.assertIn("97 306", texto)
        self.assertIn("12 738", texto)
        self.assertEqual(self.londres[1665]["muertes_totales"], "97306")
        self.assertEqual(self.londres[1666]["muertes_totales"], "12738")

    def test_las_filas_verificadas_traen_una_fuente_conocida(self):
        verificadas = {i: e for i, e in self.epidemias.items() if e["estado"] == "verificado"}
        self.assertEqual(set(verificadas), {"colera_gran_bretana_1831_1832", "colera_gran_bretana_1849", "colera_gran_bretana_1866"})
        for e in verificadas.values():
            self.assertEqual(e["fuente"], preparar_constantes.FUENTE_COLERA)
            self.assertEqual(e["muertes_min"], e["muertes_max"])

    def test_toda_epidemia_con_causa_la_tiene_en_el_glosario(self):
        causas = {f["causa_id"] for f in comun.filas_csv("causas_historicas")}
        for e in self.epidemias.values():
            if e["causa_id"]:
                self.assertIn(e["causa_id"], causas, e["id"])

    def test_la_serie_de_londres_es_la_de_1629_a_1902(self):
        self.assertEqual((min(self.londres), max(self.londres)), (1629, 1902))
        self.assertEqual(len(self.londres), 241)

    def test_epidemias_md_esta_al_dia_y_lista_todas(self):
        _, datos = validacion.validar()
        texto = (comun.RAIZ / "epidemias.md").read_text(encoding="utf-8")
        self.assertEqual(texto, paginas_md.tabla_epidemias(datos))
        for e in self.epidemias.values():
            self.assertIn(e["nombre"], texto)


class PlausibilidadTest(unittest.TestCase):
    """Estadística de edades de muerte y supervivencia, por país y década (modelada)."""

    FUNCIONES = ("probabilidad_de_llegar_a", "supervivientes_esperados", "fraccion_de_muertes_antes_de",
                 "edad_de_muerte_percentil", "edades_de_muerte_comunes")

    @classmethod
    def setUpClass(cls):
        cls.muestra = [f for f in comun.filas_csv("esperanza_vida")
                       if f["sexo"] == "T" and f["edad"] == "5" and f["fuente"] == preparar_constantes.FUENTE_E5][::13]

    def test_el_contrato_ninguna_funcion_recibe_una_persona(self):
        # Solo país, año, sexo y edades o cantidades: nunca una ficha, un nombre, un apellido ni un origen.
        for nombre in self.FUNCIONES:
            parametros = set(inspect.signature(getattr(consultas, nombre)).parameters)
            self.assertLessEqual(parametros, consultas.PARAMETROS_PERMITIDOS, nombre)

    def test_llegar_a_los_5_es_la_supervivencia_guardada(self):
        self.assertGreater(len(self.muestra), 200)
        for f in self.muestra:
            anio = int(f["desde"]) + 3
            self.assertAlmostEqual(consultas.probabilidad_de_llegar_a(f["codigo"], anio, 5), float(f["supervivencia_hasta_edad"]), delta=6e-4, msg=f)

    def test_la_probabilidad_de_llegar_baja_con_la_edad_y_empieza_en_uno(self):
        for codigo, anio in (("SE", 1805), ("CL", 1895), ("JP", 1985), ("NG", 1955)):
            valores = [consultas.probabilidad_de_llegar_a(codigo, anio, e) for e in (0, 1, 5, 15, 40, 70, 90, 110)]
            self.assertEqual(valores[0], 1.0)
            self.assertTrue(all(a >= b for a, b in zip(valores, valores[1:])), (codigo, valores))

    def test_los_percentiles_estan_en_orden_y_dentro_de_0_a_110(self):
        for f in self.muestra[::6]:
            anio = int(f["desde"]) + 3
            comunes = consultas.edades_de_muerte_comunes(f["codigo"], anio)
            self.assertEqual(list(comunes), ["p10", "p25", "p50", "p75", "p90"])
            valores = list(comunes.values())
            self.assertEqual(valores, sorted(valores), f)
            self.assertTrue(0 <= valores[0] and valores[-1] <= 110, f)

    def test_percentil_y_fraccion_son_inversas(self):
        for codigo, anio, desde in (("SE", 1805, 0), ("CL", 1895, 15), ("ES", 1955, 40), ("JP", 1985, 0)):
            for p in (0.1, 0.5, 0.9):
                edad = consultas.edad_de_muerte_percentil(codigo, anio, p, desde)
                self.assertAlmostEqual(consultas.fraccion_de_muertes_antes_de(codigo, anio, edad, desde), p, places=9, msg=(codigo, anio, desde, p))

    def test_la_fraccion_respeta_la_edad_de_partida(self):
        self.assertEqual(consultas.fraccion_de_muertes_antes_de("SE", 1805, 15, 15), 0.0)
        self.assertGreater(consultas.fraccion_de_muertes_antes_de("SE", 1805, 110), 0.999)
        # De quien llegaba a los 15 moría antes de los 40 una fracción distinta de la de todos los nacidos.
        self.assertNotAlmostEqual(consultas.fraccion_de_muertes_antes_de("SE", 1805, 40, 15), consultas.fraccion_de_muertes_antes_de("SE", 1805, 40, 0), places=3)

    def test_antes_de_los_15_moria_mucha_gente_en_1805_y_poca_en_1995(self):
        antes = consultas.fraccion_de_muertes_antes_de("SE", 1805, 15)
        despues = consultas.fraccion_de_muertes_antes_de("SE", 1995, 15)
        self.assertGreater(antes, 0.3)
        self.assertLess(despues, 0.02)

    def test_supervivientes_esperados_es_lineal_en_los_nacidos(self):
        uno = consultas.supervivientes_esperados("SE", 1805, 1, 5)
        self.assertAlmostEqual(consultas.supervivientes_esperados("SE", 1805, 6, 5), 6 * uno, places=12)
        self.assertEqual(consultas.supervivientes_esperados("SE", 1805, 0, 5), 0)
        self.assertAlmostEqual(uno, consultas.probabilidad_de_llegar_a("SE", 1805, 5), places=12)

    def test_la_esperanza_por_trapecios_cuadra_con_la_guardada(self):
        edades = modelo.EDADES
        for codigo, anio in (("SE", 1805), ("CL", 1895), ("JP", 1985), ("NG", 1955)):
            l = [consultas.probabilidad_de_llegar_a(codigo, anio, e) for e in edades]
            area = sum((edades[i + 1] - edades[i]) * (l[i] + l[i + 1]) / 2 for i in range(len(edades) - 1))
            self.assertAlmostEqual(area, consultas.esperanza_restante(codigo, anio, 0), delta=0.5, msg=(codigo, anio))

    def test_las_mujeres_mueren_mas_tarde_que_los_hombres_casi_siempre(self):
        mas, total = 0, 0
        mujeres = [f for f in comun.filas_csv("esperanza_vida") if f["sexo"] == "F" and f["edad"] == "5" and int(f["desde"]) >= 1950]
        for f in mujeres[::6]:
            anio = int(f["desde"]) + 3
            m = consultas.edad_de_muerte_percentil(f["codigo"], anio, 0.5, 15, "M")
            w = consultas.edad_de_muerte_percentil(f["codigo"], anio, 0.5, 15, "F")
            if m is not None and w is not None:
                total += 1
                mas += w >= m
        self.assertGreater(total, 100)
        self.assertGreater(mas / total, 0.95)

    def test_sin_datos_es_none_no_un_error(self):
        for codigo, anio in (("GB", 1545), ("R:Europa", 1775), ("XX", 1900), ("SE", 1799), ("SE", 2010)):
            self.assertIsNone(consultas.probabilidad_de_llegar_a(codigo, anio, 5), (codigo, anio))
            self.assertIsNone(consultas.edades_de_muerte_comunes(codigo, anio), (codigo, anio))
        self.assertIsNone(consultas.probabilidad_de_llegar_a("SE", 1805, 5, "F"))   # mujeres, solo desde 1950

    def test_entradas_invalidas(self):
        for llamada in (lambda: consultas.probabilidad_de_llegar_a("SE", 1805, 111), lambda: consultas.probabilidad_de_llegar_a("SE", 1805, -1),
                        lambda: consultas.probabilidad_de_llegar_a("SE", 1805, 5, "X"), lambda: consultas.edad_de_muerte_percentil("SE", 1805, 0),
                        lambda: consultas.edad_de_muerte_percentil("SE", 1805, 1), lambda: consultas.supervivientes_esperados("SE", 1805, -1, 5),
                        lambda: consultas.fraccion_de_muertes_antes_de("SE", 1805, 10, 20)):
            with self.assertRaises(ValueError):
                llamada()


class NormalizarTest(unittest.TestCase):
    def test_normalizar(self):
        self.assertEqual(textos.normalizar("  Schlagfluß "), "schlagfluss")
        self.assertEqual(textos.normalizar("CÓLERA   morbo"), "colera morbo")
        self.assertEqual(textos.normalizar("اَلسُّلّ"), textos.normalizar("السل"))
