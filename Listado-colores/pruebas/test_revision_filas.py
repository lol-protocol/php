"""revisiones.csv: qué filas son válidas (idioma, alcance, veredicto, revisor, fecha y nota)."""
from .apoyo import *  # noqa: F401,F403


def setUpModule():
    preparar()


class RevisionFilas(PruebaDeRevision):
    def test_el_registro_real_empieza_vacio(self):
        self.assertEqual(REAL["revisiones"], [], "nadie ha revisado nada todavía: si cambia, actualiza README y revisiones.md")

    def test_lo_que_se_puede_revisar(self):
        universo = universo_revisable()
        for codigo, _ in gt.IDIOMAS:
            self.assertEqual(len(universo[(codigo, "nombres")]), 148)
            self.assertEqual(universo[(codigo, "significados")], universo[(codigo, "nombres")])
            conceptos = list(dict.fromkeys(f["concepto"] for f in REAL["lexico"] if f["idioma"] == codigo))
            self.assertEqual(universo[(codigo, "lexico")], conceptos)
        self.assertEqual({i for i, a in universo if a == "categorias"}, {"en", "es"})
        self.assertEqual(len(universo[("en", "categorias")]), 61)
        self.assertEqual(len(universo[("es", "categorias")]), 32)
        self.assertNotIn(("fr", "categorias"), universo)

    def test_una_fila_valida_y_el_orden_no_importa(self):
        filas = [self.fila(), self.fila(elemento="red", veredicto="corregir", nota="mejor «rojo»"),
                 self.fila(idioma="en", elemento="blue"), self.fila(alcance="lexico", elemento="white"),
                 self.fila(alcance="categorias", elemento="lilac", idioma="en"), self.fila(revisor="Luis")]
        self.assertEqual(self.validar(filas), [])
        self.assertEqual(self.validar(filas[::-1]), [])

    def test_idioma_o_alcance_desconocidos_son_errores(self):
        self.assertSoloError(self.validar([self.fila(idioma="xx")]), "idioma desconocido 'xx'")
        self.assertSoloError(self.validar([self.fila(alcance="todo")]), "alcance desconocido 'todo'")

    def test_veredicto_desconocido(self):
        self.assertSoloError(self.validar([self.fila(veredicto="quizá")]), "veredicto desconocido 'quizá'")

    def test_el_revisor_no_puede_estar_vacio_ni_llevar_espacios_o_saltos(self):
        for revisor in ("", " ", " Ana", "Ana ", "A\nna"):
            self.assertSoloError(self.validar([self.fila(revisor=revisor)]), "revisor vacío")

    def test_la_fecha_es_aaaa_mm_dd_y_existe(self):
        for fecha in ("", "23/10/2026", "2026-1-5", "2026-10-23T10:00", "hoy"):
            self.assertSoloError(self.validar([self.fila(fecha=fecha)]), "la fecha debe ser AAAA-MM-DD")
        self.assertSoloError(self.validar([self.fila(fecha="2026-02-30")]), "fecha que no existe")
        self.assertEqual(self.validar([self.fila(fecha="2028-02-29")]), [], "29 de febrero de un año bisiesto")

    def test_la_nota_no_lleva_espacios_sobrantes_ni_saltos(self):
        for nota in (" x", "x ", "x\ny"):
            self.assertSoloError(self.validar([self.fila(nota=nota)]), "nota con espacios sobrantes")

    def test_corregir_y_dudoso_necesitan_nota_y_correcto_y_corregido_no(self):
        for veredicto in ("corregir", "dudoso"):
            self.assertSoloError(self.validar([self.fila(veredicto=veredicto)]), "necesita una nota")
            self.assertEqual(self.validar([self.fila(veredicto=veredicto, nota="algo")]), [])
        for veredicto in ("correcto", "corregido"):
            self.assertEqual(self.validar([self.fila(veredicto=veredicto)]), [])

    def test_una_fila_por_revisor_y_elemento(self):
        self.assertSoloError(self.validar([self.fila(), self.fila(veredicto="dudoso", nota="x")]),
                             "Ana ya revisó nombres/aliceblue en es")
        self.assertEqual(self.validar([self.fila(), self.fila(revisor="Luis")]), [], "otro revisor: vale")
        self.assertEqual(self.validar([self.fila(), self.fila(idioma="fr")]), [], "otro idioma: vale")
        self.assertEqual(self.validar([self.fila(), self.fila(alcance="significados")]), [], "otro alcance: vale")
