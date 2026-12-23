"""Lo que está escrito a mano en dos sitios (README y código, las dos paletas oscuras, los datos de la vista y su script) coincide."""
import json
import re
import unittest

from pruebas.ayudas import RUTAS

RAIZ = RUTAS.paises.parent
# «`UMBRALES_NIVEL` de `listado/niveles.py`»: una constante y el archivo que la define.
CONSTANTE_CITADA = re.compile(r"`([A-Z][A-Z_]+)`\s+(?:de|en)\s+`([\w/]+\.py)`")


class Documentos(unittest.TestCase):
    def test_las_constantes_que_cita_el_readme_estan_en_el_archivo_que_dice(self):
        citas = CONSTANTE_CITADA.findall((RAIZ / "README.md").read_text(encoding="utf-8"))
        self.assertGreaterEqual(len(citas), 5)
        for constante, archivo in citas:
            self.assertRegex((RAIZ / archivo).read_text(encoding="utf-8"), rf"(?m)^{constante} = ", archivo)

    def test_las_dos_paletas_oscuras_son_iguales(self):
        css = (RUTAS.plantilla_vista.parent / "estilos.css").read_text(encoding="utf-8")
        segun_sistema, elegida = (re.search(re.escape(selector) + r" \{(.*?)\}", css, re.S).group(1).split()
                                  for selector in (':root:not([data-theme="light"])', ':root[data-theme="dark"]'))
        self.assertEqual(segun_sistema, elegida)

    def test_la_vista_no_carga_datos_que_su_script_no_lee(self):
        script = (RUTAS.plantilla_vista.parent / "comportamiento.js").read_text(encoding="utf-8")
        datos = re.search(r"const DATOS = (\[.*\]);\n", RUTAS.vista.read_text(encoding="utf-8")).group(1)
        for clave in json.loads(datos)[0]:
            self.assertRegex(script, rf'\bd\.{clave}\b|\["{clave}",', clave)

    def test_git_no_cambia_los_finales_de_linea_en_windows(self):
        # Con core.autocrlf, sin esto --comprobar falla en una copia recién descargada.
        self.assertIn("* -text", (RAIZ / ".gitattributes").read_text(encoding="utf-8").splitlines())
