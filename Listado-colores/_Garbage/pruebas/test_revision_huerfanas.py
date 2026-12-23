"""Las revisiones huérfanas y el informe de revisiones."""
from .apoyo import *  # noqa: F401,F403


def setUpModule():
    preparar()


class RevisionHuerfanas(PruebaDeRevision):
    def test_un_elemento_que_ya_no_existe_no_es_un_error_sino_una_revision_huerfana(self):
        # Se renombró o se quitó: romper la generación obligaría a borrar historia. Sale en revisiones.md.
        huerfanas = [self.fila(elemento="nocolor", huella="0123abcd"),
                     self.fila(alcance="lexico", elemento="aliceblue", huella="0123abcd"),  # un color CSS que no es del léxico
                     self.fila(alcance="categorias", idioma="fr", elemento="white", huella="0123abcd")]  # fr no tiene categorías
        self.assertEqual(self.validar(huerfanas), [])
        atencion, validados, con_dudas = revision.situacion(huerfanas, huellas_reales())
        self.assertEqual(atencion["huerfana"], huerfanas)
        self.assertEqual((validados, con_dudas), ({}, {}), "una revisión huérfana no cuenta como revisada")

    def test_el_informe_lista_las_huerfanas_sin_romperse_por_el_orden(self):
        filas = [self.fila(elemento="zzz", huella="0123abcd"), self.fila(elemento="aaa", huella="0123abcd", revisor="Luis"),
                 self.fila(elemento="red", veredicto="dudoso", nota="x"), self.fila(alcance="categorias", idioma="fr", elemento="white", huella="0123abcd")]
        texto = revision.informe(filas, universo_revisable(), gt.IDIOMAS, huellas_reales())
        seccion = texto.split("### Revisiones de elementos que ya no existen")[1]
        self.assertLess(seccion.index("`aaa`"), seccion.index("`zzz`"), "al final de su lista, por nombre")
        self.assertIn("`fr` | `categorias` | `white`", seccion)
        self.assertIn("Estado: 0 de ", texto, "las huérfanas no cuentan")
        self.assertIn("y 1 con dudas o correcciones pendientes", texto, "solo cuenta la dudosa de `red`, que existe")

    def test_las_huerfanas_no_cuentan_en_conflictos_ni_en_caducadas(self):
        atencion, _, _ = revision.situacion([self.fila(elemento="nocolor", huella="0123abcd"),
                                          self.fila(elemento="nocolor", revisor="Luis", veredicto="corregir", nota="x", huella="0123abcd")],
                                         huellas_reales())
        self.assertEqual((len(atencion["huerfana"]), atencion["conflicto"], atencion["caducada"]), (2, [], []))

    def test_el_informe_sin_filas(self):
        texto = revision.informe([], universo_revisable(), gt.IDIOMAS, huellas_reales())
        total = sum(len(v) for v in universo_revisable().values())
        self.assertIn(f"**Estado: ningún elemento revisado todavía (0 de {total}).**", texto)
        self.assertIn("| Español (`es`) | 0 de 148 | 0 de 148 | 0 de 38 | 0 de 32 |", texto)
        self.assertIn("| Francés (`fr`) | 0 de 148 | 0 de 148 | 0 de 38 | — |", texto)
        self.assertIn("| `correcto` | 0 |", texto)
        self.assertIn("No hay correcciones propuestas ni dudas por atender.", texto)

    def test_el_informe_con_filas(self):
        filas = [self.fila(), self.fila(revisor="Luis"),  # dos revisores del mismo elemento cuentan un elemento
                 self.fila(elemento="red", veredicto="corregir", nota="mejor | «rojo»", revisor="Zoe"),
                 self.fila(idioma="en", alcance="categorias", elemento="lilac", veredicto="dudoso", nota="¿verbo?", revisor="Ana"),
                 self.fila(elemento="aqua", veredicto="corregido", revisor="Ana")]
        texto = revision.informe(filas, universo_revisable(), gt.IDIOMAS, huellas_reales())
        total = sum(len(v) for v in universo_revisable().values())
        self.assertIn(f"**Estado: 2 de {total} elementos validados y 2 con dudas o correcciones pendientes.**", texto)
        self.assertIn("| Español (`es`) | 2 de 148 (+1 con dudas) | 0 de 148 | 0 de 38 | 0 de 32 |", texto)
        self.assertIn("| Inglés (`en`) | 0 de 148 | 0 de 148 | 0 de 38 | 0 de 61 (+1 con dudas) |", texto)
        for veredicto, cuenta in (("correcto", 2), ("corregir", 1), ("corregido", 1), ("dudoso", 1)):
            self.assertIn(f"| `{veredicto}` | {cuenta} |", texto)
        self.assertNotIn("No hay correcciones propuestas", texto)
        pendientes = texto.split("## Pendientes")[1].split("## Atención")[0]
        self.assertIn("| `en` | `categorias` | `lilac` | `dudoso` | ¿verbo? | Ana | 2026-10-23 |", pendientes)
        self.assertIn("| `es` | `nombres` | `red` | `corregir` | mejor &#124; «rojo» | Zoe | 2026-10-23 |", pendientes)
        self.assertLess(pendientes.index("`lilac`"), pendientes.index("`red`"), "ordenados por idioma (en antes que es)")
        self.assertNotIn("aqua", pendientes, "lo corregido ya no está pendiente")

    def test_sin_nada_que_atender_el_informe_lo_dice(self):
        texto = revision.informe([self.fila()], universo_revisable(), gt.IDIOMAS, huellas_reales())
        self.assertIn("Nada que atender: ninguna revisión caducada, sin aplicar ni en conflicto.", texto)
