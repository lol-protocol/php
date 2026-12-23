"""Las correcciones aplicadas y los revisores en desacuerdo."""
from .apoyo import *  # noqa: F401,F403


def setUpModule():
    preparar()


class RevisionConflictos(PruebaDeRevision):
    def test_un_corregido_con_el_dato_igual_no_esta_aplicado(self):
        filas = [self.fila(veredicto="corregido")]
        atencion, validados, _ = revision.situacion(filas, huellas_reales())
        self.assertEqual(atencion["sin_cambio"], filas)
        self.assertEqual(validados, {("es", "nombres"): {"aliceblue"}}, "un corregido cuenta como validado, aunque avise")
        self.assertIn("### Filas `corregido` con el dato sin cambios", revision.informe(filas, universo_revisable(), gt.IDIOMAS, huellas_reales()))

    def test_un_corregido_con_el_dato_distinto_esta_bien(self):
        atencion, validados, con_dudas = revision.situacion([self.fila(veredicto="corregido", huella="0123abcd")], huellas_reales())
        self.assertEqual(atencion, {"caducada": [], "ya_cambio": [], "sin_cambio": [], "conflicto": [], "huerfana": []})
        self.assertEqual((validados, con_dudas), ({("es", "nombres"): {"aliceblue"}}, {}))

    def test_revisores_en_desacuerdo(self):
        filas = [self.fila(), self.fila(revisor="Luis", veredicto="corregir", nota="mejor otro")]
        atencion, validados, con_dudas = revision.situacion(filas, huellas_reales())
        self.assertEqual(atencion["conflicto"], filas)
        self.assertEqual((validados, con_dudas), ({}, {("es", "nombres"): {"aliceblue"}}), "con desacuerdo, el elemento no está validado")
        texto = revision.informe(filas, universo_revisable(), gt.IDIOMAS, huellas_reales())
        self.assertIn("### Revisores en desacuerdo", texto)
        self.assertIn("| `es` | `nombres` | `aliceblue` | `correcto` | Ana | 2026-10-23 |", texto)
        self.assertIn("| `es` | `nombres` | `aliceblue` | `corregir` | Luis | 2026-10-23 |", texto)

    def test_dos_correcto_no_son_un_conflicto_ni_un_correcto_y_un_dato_de_otro_elemento(self):
        for filas in ([self.fila(), self.fila(revisor="Luis")],
                      [self.fila(), self.fila(revisor="Luis", elemento="red", veredicto="corregir", nota="x")]):
            self.assertEqual(revision.situacion(filas, huellas_reales())[0]["conflicto"], [])

    def test_un_correcto_y_un_corregir_ya_caducado_no_son_conflicto(self):
        filas = [self.fila(), self.fila(revisor="Luis", veredicto="corregir", nota="x", huella="0123abcd")]
        self.assertEqual(revision.situacion(filas, huellas_reales())[0]["conflicto"], [], "el corregir es de un dato que ya no existe")
