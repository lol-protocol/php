"""El validador de datos/ (validar()) con datos inventados: cada regla rota a propósito debe dar su error."""
from .apoyo import *  # noqa: F401,F403


class ValidadorTest(Plantilla):
    def test_datos_validos(self):
        self.assertEqual(self.errores(), [])

    def test_columnas_incorrectas(self):
        (self.datos / "hitos_registro.csv").write_text("codigo,tipo\nCL,civil\n", encoding="utf-8")
        self.assertTrue(any("las columnas deberían ser" in e for e in self.errores()))

    def test_idioma_de_dos_letras_no_vale(self):
        self.cambiar("causas_historicas", 0, "idioma", "es")
        self.assertTrue(any("ISO 639-3" in e for e in self.errores()))

    def test_un_termino_en_otra_escritura_es_un_error(self):
        self.cambiar("causas_historicas", 0, "termino", "чахотка")   # cirílico en una fila de español
        self.assertTrue(any("escritura de su idioma" in e for e in self.errores()))

    def test_causa_inexistente(self):
        self.cambiar("causas_historicas", 0, "causa_id", "peste_inventada")
        self.assertTrue(any("no está en causas_modernas.csv" in e for e in self.errores()))

    def test_verificado_exige_fuente(self):
        self.cambiar("causas_historicas", 0, "estado", "verificado")
        self.assertTrue(any("necesita su fuente" in e for e in self.errores()))
        self.cambiar("causas_historicas", 0, "fuente", "Farr, 1839")
        self.assertEqual(self.errores(), [])

    def test_termino_repetido_con_la_misma_causa(self):
        escribir(self.datos, "causas_historicas", [
            ("tisis", "spa", "tuberculosis", "alta", "", "", "", "borrador", ""),
            ("Tisis", "spa", "tuberculosis", "media", "", "", "", "borrador", ""),
        ])
        self.assertTrue(any("con la misma causa ya está" in e for e in self.errores()))

    def test_anios_en_desorden(self):
        self.cambiar("epidemias", 0, "desde", "1400")
        self.assertTrue(any("posterior a hasta" in e for e in self.errores()))

    def test_region_inexistente(self):
        self.cambiar("epidemias", 0, "regiones", "Europa;Atlantida")
        self.assertTrue(any("Atlantida" in e for e in self.errores()))

    def test_muertes_van_juntas(self):
        self.cambiar("epidemias", 0, "muertes_min", "100")
        self.assertTrue(any("van juntas" in e for e in self.errores()))

    def test_cie10_mal_formado(self):
        self.cambiar("causas_modernas", 0, "cie10", "A15;tb")
        self.assertTrue(any("cie10 «tb»" in e for e in self.errores()))

    def test_omim_de_seis_digitos(self):
        self.cambiar("hereditarias", 0, "omim", "123")
        self.assertTrue(any("omim" in e for e in self.errores()))

    def test_mondo_con_forma_valida(self):
        self.cambiar("hereditarias", 0, "mondo", "MONDO:12")
        self.assertTrue(any("mondo" in e for e in self.errores()))

    def test_un_omim_sin_su_mondo_no_esta_verificado(self):
        self.cambiar("hereditarias", 0, "mondo", "")
        self.assertTrue(any("sin su término MONDO" in e for e in self.errores()))

    def test_hereditaria_exige_donde_es_mas_frecuente(self):
        self.cambiar("hereditarias", 0, "frecuencia_mayor_en", "")
        self.assertTrue(any("frecuencia_mayor_en" in e for e in self.errores()))


class ValidadorPaisesYLondresTest(Plantilla):
    def test_region_de_un_pais(self):
        self.cambiar("paises", 0, "region", "Atlantida")
        self.assertTrue(any("region «Atlantida»" in e for e in self.errores()))

    def test_pais_repetido(self):
        escribir(self.datos, "paises", [("CL", "Chile", "América"), ("CL", "Chile otra vez", "América")])
        self.assertTrue(any("repetido" in e for e in self.errores()))

    def test_epidemia_con_pais_que_no_existe(self):
        self.cambiar("epidemias", 0, "paises", "ZZ")
        self.assertTrue(any("«ZZ» no está en paises.csv" in e for e in self.errores()))

    def test_epidemia_con_pais_de_otra_region(self):
        self.cambiar("epidemias", 0, "paises", "CL")  # Chile es de América y la epidemia, de Europa y Asia
        self.assertTrue(any("que no está entre las regiones" in e for e in self.errores()))

    def test_hito_con_pais_que_no_existe(self):
        self.cambiar("hitos_registro", 0, "codigo", "ZZ")
        self.assertTrue(any("no está en paises.csv" in e for e in self.errores()))

    def test_esperanza_con_pais_que_no_existe(self):
        escribir(self.datos, "esperanza_vida", [["ZZ", "1900", "1909", "T", "0", "30.0", "", "", "", "C", "borrador", ""]])
        self.assertTrue(any("«ZZ»" in e for e in self.errores()))

    def test_londres_viruela_no_supera_el_total(self):
        self.cambiar("londres_muertes", 0, "muertes_viruela", "99999")
        self.assertTrue(any("superan" in e for e in self.errores()))

    def test_londres_anio_repetido(self):
        escribir(self.datos, "londres_muertes", [("1665", "10", "1", "verificado", "x"), ("1665", "11", "1", "verificado", "x")])
        self.assertTrue(any("repetido" in e for e in self.errores()))

    def test_inglaterra_anio_repetido_o_desordenado(self):
        escribir(self.datos, "inglaterra_tasas", [("1546", "37", "31", "verificado", "x"), ("1541", "39", "29", "verificado", "x")])
        self.assertTrue(any("fuera de orden" in e for e in self.errores()))
        escribir(self.datos, "inglaterra_tasas", [("1541", "39", "29", "verificado", "x"), ("1541", "38", "30", "verificado", "x")])
        self.assertTrue(any("fuera de orden" in e for e in self.errores()))

    def test_inglaterra_tasa_fuera_de_rango(self):
        self.cambiar("inglaterra_tasas", 0, "mortalidad", "290")
        self.assertTrue(any("mortalidad" in e and "tasa por mil" in e for e in self.errores()))

    def test_inglaterra_verificado_exige_fuente(self):
        self.cambiar("inglaterra_tasas", 0, "fuente", "")
        self.assertTrue(any("verificado" in e for e in self.errores()))

    def test_londres_verificado_exige_fuente(self):
        self.cambiar("londres_muertes", 0, "fuente", "")
        self.assertTrue(any("necesita su fuente" in e for e in self.errores()))


class EsperanzaDeVidaTest(Plantilla):
    FILA = ["CL", "1900", "1909", "T", "20", "38.5", "0.62", "36.0", "41.0", "B", "borrador", ""]

    def probar(self, **cambios):
        fila = list(self.FILA)
        for columna, valor in cambios.items():
            fila[validacion_base.COLUMNAS["esperanza_vida"].index(columna)] = valor
        escribir(self.datos, "esperanza_vida", [fila])
        return self.errores()

    def test_fila_valida(self):
        self.assertEqual(self.probar(), [])

    def test_region_valida(self):
        self.assertEqual(self.probar(codigo="R:Europa"), [])
        self.assertTrue(self.probar(codigo="R:Marte"))

    def test_esperanza_fuera_de_la_banda(self):
        self.assertTrue(any("entre incertidumbre" in e for e in self.probar(esperanza_restante="50")))

    def test_supervivencia_es_una_probabilidad(self):
        self.assertTrue(any("0 a 1" in e for e in self.probar(supervivencia_hasta_edad="62")))

    def test_sexo_y_calidad(self):
        self.assertTrue(self.probar(sexo="X"))
        self.assertTrue(self.probar(calidad="Z"))

    def test_periodo_abierto_no_vale(self):
        self.assertTrue(any("falta hasta" in e for e in self.probar(hasta="")))

    def test_fila_repetida(self):
        escribir(self.datos, "esperanza_vida", [self.FILA, self.FILA])
        self.assertTrue(any("repetido" in e for e in self.errores()))


class RevisionesTest(Plantilla):
    """revisiones.csv: el validador y el informe, sobre un glosario de un solo término."""

    def revision(self, **cambios):
        fila = {"idioma": "spa", "termino": "tisis", "causa_id": "tuberculosis",
                "huella": textos.huella("tisis", "spa", "tuberculosis", "alta"), "resultado": "correcto",
                "revisor": "Ana", "fecha": "2026-11-20", "nota": ""}
        fila.update(cambios)
        return [fila[c] for c in validacion_base.COLUMNAS["revisiones"]]

    def estado(self, *revisiones):
        escribir(self.datos, "revisiones", list(revisiones))
        errores, datos = validacion.validar()
        self.assertEqual(errores, [])
        return revisiones_md.estado_de_revision(datos), datos

    def test_vacio_es_valido_y_todo_sin_revisar(self):
        (contadores, abiertas, caducadas, desacuerdos, huerfanas), _ = self.estado()
        self.assertEqual((contadores["spa"]["total"], contadores["spa"]["revisado"]), (1, 0))
        self.assertEqual((abiertas, caducadas, desacuerdos, huerfanas), ([], [], [], []))

    def test_una_revision_correcta_con_la_huella_vigente_cuenta(self):
        (contadores, *_), _ = self.estado(self.revision())
        self.assertEqual(contadores["spa"]["revisado"], 1)

    def test_si_el_dato_cambia_la_revision_caduca(self):
        (contadores, _, caducadas, *_), _ = self.estado(self.revision(huella="00000000"))
        self.assertEqual((contadores["spa"]["revisado"], contadores["spa"]["caducado"], len(caducadas)), (0, 1, 1))

    def test_una_duda_deja_el_termino_abierto(self):
        (contadores, abiertas, *_), _ = self.estado(self.revision(resultado="dudoso", nota="¿no será otra cosa?"))
        self.assertEqual((contadores["spa"]["revisado"], contadores["spa"]["abierto"], len(abiertas)), (0, 1, 1))

    def test_dos_personas_en_desacuerdo(self):
        (contadores, _, _, desacuerdos, _), _ = self.estado(self.revision(), self.revision(revisor="Luis", resultado="corregir", nota="mejor otra causa"))
        self.assertEqual(len(desacuerdos), 1)
        self.assertEqual(contadores["spa"]["revisado"], 0)   # con una duda abierta no cuenta como revisado

    def test_una_revision_de_un_termino_que_ya_no_existe_es_huerfana_no_un_error(self):
        (_, _, _, _, huerfanas), _ = self.estado(self.revision(termino="consunción inventada"))
        self.assertEqual(len(huerfanas), 1)

    def test_el_informe_dice_cuanto_esta_revisado(self):
        _, datos = self.estado(self.revision())
        texto = revisiones_md.informe_revisiones(datos)
        self.assertIn("**1 de 1 términos revisados** (100 %)", texto)
        self.assertIn("Nada por ahora.", texto)

    def test_validador(self):
        casos = {"idioma": ("es", "ISO 639-3"), "resultado": ("quizá", "resultado"), "revisor": ("", "falta el revisor"),
                 "fecha": ("20/11/2026", "AAAA-MM-DD"), "huella": ("xyz", "huella")}
        for campo, (valor, mensaje) in casos.items():
            escribir(self.datos, "revisiones", [self.revision(**{campo: valor})])
            self.assertTrue(any(mensaje in e for e in self.errores()), campo)
        for resultado in ("corregir", "dudoso", "corregido"):
            escribir(self.datos, "revisiones", [self.revision(resultado=resultado)])
            self.assertTrue(any("necesita su nota" in e for e in self.errores()), resultado)

    def test_un_revisor_no_revisa_dos_veces_lo_mismo(self):
        escribir(self.datos, "revisiones", [self.revision(), self.revision(fecha="2026-11-21")])
        self.assertTrue(any("ya revisó este término" in e for e in self.errores()))
