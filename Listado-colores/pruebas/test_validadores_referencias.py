"""Las reglas de referencias.csv."""
from .apoyo import *  # noqa: F401,F403


def setUpModule():
    preparar()


class Referencias(PruebaConErrores):
    def validar(self, filas):
        errores = []
        ids = gt.validar_referencias(filas, errores)
        return errores, ids

    def test_devuelve_los_ids(self):
        errores, ids = self.validar(real("referencias"))
        self.assertEqual(errores, [])
        self.assertEqual(ids, {f["id"] for f in REAL["referencias"]})

    def test_id_no_valido(self):
        self.assertCadaValorRompe("referencias", "id", ("Foo_Bar", "foo bar", "-foo", "foo--bar", ""), "id no válido", solo=False, resultado=lambda r: r[0])

    def test_id_repetido(self):
        filas = real("referencias")
        filas.insert(1, dict(filas[0]))
        self.assertSoloError(self.validar(filas)[0], "id repetido")

    def test_tipo_o_verificacion_desconocidos(self):
        for campo in ("tipo", "verificacion"):
            filas = real("referencias")
            filas[0][campo] = "otro"
            self.assertSoloError(self.validar(filas)[0], "tipo o verificacion no válidos")

    def test_cita_vacia_o_con_barra(self):
        self.assertCadaValorRompe("referencias", "cita", ("", "a|b", "a\nb"), "cita vacía o con", resultado=lambda r: r[0])

    def test_url_que_no_es_https(self):
        self.assertCadaValorRompe("referencias", "url", ("http://ejemplo.org",), "la url debe empezar por https://", tipo="web", resultado=lambda r: r[0])

    def test_pagina_web_sin_url(self):
        self.assertCadaValorRompe("referencias", "url", ("",), "una página web necesita url", tipo="web", resultado=lambda r: r[0])

    def test_orden_roto(self):
        filas = real("referencias")
        filas[0], filas[1] = filas[1], filas[0]
        self.assertSoloError(self.validar(filas)[0], "ordenadas por id")
