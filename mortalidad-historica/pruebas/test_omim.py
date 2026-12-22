"""Los códigos OMIM de las enfermedades hereditarias."""
from .apoyo import *  # noqa: F401,F403


class OmimTest(unittest.TestCase):
    OBO = ("format-version: 1.2\n\n"
           "[Term]\nid: MONDO:0009061\nname: cystic fibrosis\nxref: OMIM:219700\nxref: Orphanet:586\n\n"
           "[Term]\nid: MONDO:0000001\nname: viejo\nis_obsolete: true\nxref: OMIM:111111\n\n"
           "[Term]\nid: MONDO:0009861\nname: phenylketonuria\nxref: OMIM:261600\n")

    def con_obo(self):
        d = tempfile.TemporaryDirectory()
        self.addCleanup(d.cleanup)
        ruta = Path(d.name) / "m.obo"
        ruta.write_text(self.OBO, encoding="utf-8")
        return ruta

    def test_lee_los_xref_de_omim(self):
        mondo = preparar_historicos.omim_de_mondo(self.con_obo())
        self.assertEqual(mondo["MONDO:0009061"], (["219700"], False))
        self.assertEqual(mondo["MONDO:0000001"], (["111111"], True))

    def test_un_omim_que_es_xref_de_su_mondo_pasa(self):
        preparar_historicos.comprobar_omim(self.con_obo(), [{"id": "fq", "omim": "219700", "mondo": "MONDO:0009061"}, {"id": "sin", "omim": "", "mondo": ""}])

    def test_un_omim_que_no_es_xref_de_su_mondo_falla(self):
        for fila in ({"id": "x", "omim": "305900", "mondo": "MONDO:0009061"},      # otro código
                     {"id": "x", "omim": "219700", "mondo": "MONDO:9999999"},      # término que no existe
                     {"id": "x", "omim": "111111", "mondo": "MONDO:0000001"}):     # término obsoleto
            with self.assertRaises(SystemExit):
                preparar_historicos.comprobar_omim(self.con_obo(), [fila])

    def test_todo_omim_de_los_datos_trae_su_mondo(self):
        for f in comun.filas_csv("hereditarias"):
            if f["omim"]:
                self.assertRegex(f["mondo"], r"^MONDO:\d{7}$", f["id"])
