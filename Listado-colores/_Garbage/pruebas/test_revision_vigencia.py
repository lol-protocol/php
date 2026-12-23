"""Cuándo una revisión vigente cuenta, caduca o pide atención."""
from .apoyo import *  # noqa: F401,F403


def setUpModule():
    preparar()


class RevisionVigencia(PruebaDeRevision):
    def test_una_duda_no_infla_la_cobertura(self):
        # Un `dudoso` o un `corregir` dicen que algo puede estar mal: no suman como elemento validado.
        for veredicto in ("dudoso", "corregir"):
            _, validados, con_dudas = revision.situacion([self.fila(veredicto=veredicto, nota="x")], huellas_reales())
            self.assertEqual((validados, con_dudas), ({}, {("es", "nombres"): {"aliceblue"}}), veredicto)

    def test_un_elemento_con_correcto_y_dudoso_vigentes_no_esta_validado(self):
        _, validados, con_dudas = revision.situacion([self.fila(), self.fila(revisor="Luis", veredicto="dudoso", nota="x")], huellas_reales())
        self.assertEqual((validados, con_dudas), ({}, {("es", "nombres"): {"aliceblue"}}))

    def test_el_aviso_cuenta_cada_tipo_y_calla_si_no_hay_nada(self):
        vacio = {"caducada": [], "ya_cambio": [], "sin_cambio": [], "conflicto": [], "huerfana": []}
        self.assertEqual(revision.aviso(vacio), "")
        self.assertEqual(revision.aviso({**vacio, "huerfana": [1, 2], "caducada": [3]}),
                         "Revisiones que atender (1 caducada(s), 2 huérfana(s)): ver revisiones.md.")

    def test_quitar_la_marca_de_ia_de_un_lema_no_caduca_su_revision(self):
        # Flujo documentado: un revisor confirma un lema propuesto por IA y quien mantiene quita `origen=ia`. La revisión debe seguir vigente.
        con_marca = datos_reales()
        sin_marca = datos_reales()
        i = primera(sin_marca["lexico"], idioma="sw", concepto="olive", tipo="lema")
        self.assertEqual(sin_marca["lexico"][i]["rasgos"], "origen=ia")
        sin_marca["lexico"][i]["rasgos"] = ""
        self.assertEqual(revision.huellas(con_marca)[("sw", "lexico")]["olive"], revision.huellas(sin_marca)[("sw", "lexico")]["olive"])
        # ...pero cambiar la palabra sí la caduca.
        sin_marca["lexico"][i]["forma"] = "otra"
        self.assertNotEqual(revision.huellas(con_marca)[("sw", "lexico")]["olive"], revision.huellas(sin_marca)[("sw", "lexico")]["olive"])

    def test_un_correcto_cuyo_dato_cambio_caduca_y_no_cuenta(self):
        filas = [self.fila(huella="0123abcd")]
        atencion, validados, con_dudas = revision.situacion(filas, huellas_reales())
        self.assertEqual(atencion["caducada"], filas)
        self.assertEqual((validados, con_dudas), ({}, {}))
        texto = revision.informe(filas, universo_revisable(), gt.IDIOMAS, huellas_reales())
        self.assertIn("ningún elemento revisado todavía", texto)
        self.assertIn("### Revisiones `correcto` caducadas", texto)
        self.assertIn("| `es` | `nombres` | `aliceblue` | `correcto` | Ana | 2026-10-23 |", texto)

    def test_un_correcto_vigente_cuenta_y_no_pide_atencion(self):
        atencion, validados, con_dudas = revision.situacion([self.fila()], huellas_reales())
        self.assertEqual(atencion, {"caducada": [], "ya_cambio": [], "sin_cambio": [], "conflicto": [], "huerfana": []})
        self.assertEqual((validados, con_dudas), ({("es", "nombres"): {"aliceblue"}}, {}))

    def test_un_corregir_cuyo_dato_cambio_pide_marcarlo_corregido(self):
        filas = [self.fila(veredicto="corregir", nota="mejor otro", huella="0123abcd")]
        atencion, validados, con_dudas = revision.situacion(filas, huellas_reales())
        self.assertEqual(atencion["ya_cambio"], filas)
        self.assertEqual((validados, con_dudas), ({}, {("es", "nombres"): {"aliceblue"}}), "una corrección pendiente no es una revisión aprobada")
        self.assertIn("### Correcciones o dudas cuyo dato ya cambió", revision.informe(filas, universo_revisable(), gt.IDIOMAS, huellas_reales()))

    def test_un_dudoso_cuyo_dato_cambio_tambien(self):
        atencion, _, _ = revision.situacion([self.fila(veredicto="dudoso", nota="x", huella="0123abcd")], huellas_reales())
        self.assertEqual(len(atencion["ya_cambio"]), 1)

    def test_un_corregir_vigente_no_pide_atencion_de_cambio(self):
        atencion, _, _ = revision.situacion([self.fila(veredicto="corregir", nota="x")], huellas_reales())
        self.assertEqual(atencion["ya_cambio"], [])
