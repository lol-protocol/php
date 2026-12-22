"""El validador de datos/ con datos inventados: revisiones."""
from .apoyo import *  # noqa: F401,F403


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
