"""Las reglas del léxico básico: lemas, rasgos y formas repetidas o faltantes."""
from .apoyo import *  # noqa: F401,F403


def setUpModule():
    preparar()


class LexicoFormas(PruebaDeLexico):
    def test_letras_latinas_en_un_idioma_de_otra_escritura(self):
        self.assertCadaValorRompe("lexico", "forma", ("red",), "letras latinas en ru", idioma="ru", tipo="lema")

    def test_rasgos_de_flexion_no_validos(self):
        self.assertCadaValorRompe("lexico", "rasgos", ("Gender=Foo",), "rasgos de flexión no válidos", tipo="flexion")

    def test_un_lema_no_lleva_rasgos(self):
        self.assertCadaValorRompe("lexico", "rasgos", ("Number=Plur",), "un lema no lleva rasgos", tipo="lema")

    def test_un_lema_solo_puede_llevar_el_rasgo_de_propuesta_de_ia(self):
        filas, fila = real_y_fila("lexico", idioma="es", concepto="white", tipo="lema")
        fila["rasgos"] = "origen=ia"
        self.assertEqual(self.validar(filas), [], "la marca de propuesta sin revisar es válida en un lema")
        for rasgos in ("origen=nativo", "origen=IA", "region=GB"):
            fila["rasgos"] = rasgos
            self.assertSoloError(self.validar(filas), "un lema no lleva rasgos (solo 'origen=ia'")

    def test_los_lemas_de_ia_reales_son_solo_los_de_los_huecos(self):
        # Cada lema con origen=ia llena un hueco: el idioma no tenía lema para ese concepto en master antes de la propuesta.
        propuestas = [(f["idioma"], f["concepto"]) for f in REAL["lexico"] if f["tipo"] == "lema" and f["rasgos"] == "origen=ia"]
        self.assertEqual(len(propuestas), len(set(propuestas)))
        self.assertFalse(any(c in gt.BASICOS for _, c in propuestas), "los conceptos básicos nunca son propuestas")

    def test_dos_lemas_para_el_mismo_concepto_e_idioma(self):
        filas = real("lexico")
        i = primera(filas, tipo="lema")
        filas.insert(i + 1, {**filas[i], "forma": "otro"})
        self.assertSoloError(self.validar(filas), "tiene más de un lema")

    def test_falta_un_termino_basico(self):
        filas = real("lexico")
        del filas[primera(filas, concepto="white", idioma="sw", tipo="lema")]
        self.assertSoloError(self.validar(filas), "faltan 1 términos básicos")

    def test_formas_sin_lema(self):
        filas = real("lexico")
        del filas[primera(filas, concepto="gold", idioma="nl", tipo="lema")]
        self.assertSoloError(self.validar(filas), "gold/nl tiene formas pero no lema")

    def test_fila_repetida(self):
        filas = real("lexico")
        i = primera(filas, tipo="sinonimo")
        filas.insert(i + 1, dict(filas[i]))
        self.assertSoloError(self.validar(filas), "fila repetida")
