"""La generación de archivos: tablas, huellas y fuentes fijadas."""
from .apoyo import *  # noqa: F401,F403


class GeneracionTest(unittest.TestCase):
    """Sobre los datos reales del repositorio."""

    @classmethod
    def setUpClass(cls):
        cls.errores, cls.datos = validacion.validar()

    def test_datos_reales_validos(self):
        self.assertEqual(self.errores, [])

    def test_salida_al_dia(self):
        for ruta, contenido in g.salida_esperada(self.datos).items():
            self.assertTrue(ruta.exists(), ruta)
            self.assertEqual(ruta.read_text(encoding="utf-8"), contenido, f"{ruta.name} no está al día")

    def test_hay_una_pagina_por_idioma_y_son_veinte(self):
        self.assertEqual(len(comun.IDIOMAS), 20)
        for codigo in comun.IDIOMAS:
            self.assertEqual(len(codigo), 3, codigo)
            self.assertTrue((comun.POR_IDIOMA / f"{codigo}.md").exists(), codigo)

    def test_arabe_y_hebreo_van_de_derecha_a_izquierda(self):
        for codigo in ("ara", "heb"):
            self.assertIn('<div dir="rtl">', paginas_md.pagina_idioma(codigo, self.datos))
        self.assertNotIn("dir=", paginas_md.pagina_idioma("spa", self.datos))

    def test_todo_idioma_tiene_terminos(self):
        # No es una regla del validador (un idioma puede quedar vacío un tiempo), pero hoy se cumple y
        # el «Resumen» del README lo dice: si deja de cumplirse, que sea a propósito.
        self.assertEqual({f["idioma"] for f in self.datos["causas_historicas"]}, set(comun.IDIOMAS))

    def test_ningun_dato_se_da_por_verificado_sin_fuente(self):
        for tabla in ("causas_historicas", "epidemias", "hereditarias", "hitos_registro"):
            for f in self.datos[tabla]:
                if f["estado"] == "verificado":
                    self.assertTrue(f["fuente"], (tabla, f))

    def test_las_hereditarias_son_de_poblacion_no_de_personas(self):
        # Ninguna columna habla de una persona, y toda fila dice dónde es mayor la frecuencia.
        self.assertEqual(validacion_base.COLUMNAS["hereditarias"], [
            "id", "nombre_spa", "nombre_eng", "herencia", "omim", "mondo", "frecuencia_mayor_en", "inicio_tipico",
            "nota", "estado", "fuente"])
        self.assertTrue(all(f["frecuencia_mayor_en"] for f in self.datos["hereditarias"]))


class HuellaTest(unittest.TestCase):
    def test_valor_conocido(self):
        # FNV-1a de 32 bits de «|||»; el port a JS (js/mortalidad.test.js) da lo mismo con su propia implementación.
        self.assertEqual(textos.huella("", "", "", ""), "13fe3a3b")
        self.assertEqual(len(textos.huella("tisis", "spa", "tuberculosis", "alta")), 8)

    def test_cambia_con_cualquiera_de_los_cuatro_datos(self):
        base = textos.huella("tisis", "spa", "tuberculosis", "alta")
        for otra in (("Tisis", "spa", "tuberculosis", "alta"), ("tisis", "por", "tuberculosis", "alta"),
                     ("tisis", "spa", "viruela", "alta"), ("tisis", "spa", "tuberculosis", "media")):
            self.assertNotEqual(textos.huella(*otra), base)

    def test_las_revisiones_reales_son_validas_y_estan_al_dia_con_el_glosario(self):
        errores, datos = validacion.validar()
        self.assertEqual(errores, [])
        contadores, abiertas, caducadas, desacuerdos, huerfanas = revisiones_md.estado_de_revision(datos)
        self.assertEqual((caducadas, huerfanas), ([], []))   # nadie debe dejar revisiones que ya no corresponden


class FuentesTest(unittest.TestCase):
    def test_el_manifiesto_cubre_todas_las_fuentes(self):
        self.assertEqual(set(descargar_fuentes.leer_manifiesto()), set(fuentes_urls.FUENTES))
        for huella in descargar_fuentes.leer_manifiesto().values():
            self.assertRegex(huella, r"^[0-9a-f]{64}$")

    def test_las_url_estan_fijadas_a_un_commit(self):
        for url in fuentes_urls.FUENTES.values():
            self.assertRegex(url, r"/[0-9a-f]{40}/", url)
