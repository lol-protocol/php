"""Lo que está escrito a mano en dos sitios (README y código, las dos paletas oscuras, los datos de la vista y su script) coincide."""
import json
import re
import unittest

from listado.comun import filas_csv
from listado.niveles import PREFIJO_IP, tope_il
from pruebas.ayudas import RUTAS, por_clave

RAIZ = RUTAS.paises.parent
# Cómo se llama cada tramo de alfabetización, por el IL máximo que permite (tabla del README).
ALFABETIZACION = {5: "casi universal", 4: "alta", 3: "media", 2: "baja", 1: "muy baja"}
# «`UMBRALES_NIVEL` de `listado/niveles.py`»: una constante y el archivo que la define.
CONSTANTE_CITADA = re.compile(r"`([A-Z][A-Z_]+)`\s+(?:de|en)\s+`([\w/]+\.py)`")


def _de_la_plantilla(nombre):
    return (RUTAS.plantilla_vista.parent / nombre).read_text(encoding="utf-8")


def _luminancia(color):
    canales = [int(color[i:i + 2], 16) / 255 for i in (1, 3, 5)]
    return sum(peso * (c / 12.92 if c <= 0.04045 else ((c + 0.055) / 1.055) ** 2.4)
               for peso, c in zip((0.2126, 0.7152, 0.0722), canales))


def contraste(uno, otro):
    """El contraste de WCAG entre dos colores «#rrggbb», de 1 a 21."""
    clara, oscura = sorted((_luminancia(uno), _luminancia(otro)), reverse=True)
    return (clara + 0.05) / (oscura + 0.05)


class Documentos(unittest.TestCase):
    def test_las_constantes_que_cita_el_readme_estan_en_el_archivo_que_dice(self):
        citas = CONSTANTE_CITADA.findall((RAIZ / "README.md").read_text(encoding="utf-8"))
        self.assertGreaterEqual(len(citas), 5)
        for constante, archivo in citas:
            self.assertRegex((RAIZ / archivo).read_text(encoding="utf-8"), rf"(?m)^{constante} = ", archivo)

    def test_las_dos_paletas_oscuras_son_iguales(self):
        css = _de_la_plantilla("estilos.css")
        segun_sistema, elegida = (re.search(re.escape(selector) + r" \{(.*?)\}", css, re.S).group(1).split()
                                  for selector in (':root:not([data-theme="light"])', ':root[data-theme="dark"]'))
        self.assertEqual(segun_sistema, elegida)

    def test_el_texto_de_la_vista_tiene_contraste_suficiente(self):
        css = _de_la_plantilla("estilos.css")
        paletas = [dict(re.findall(r"--([\w-]+): (#\w{6});", bloque)) for bloque in re.findall(r"\{([^{}]*--bg:[^{}]*)\}", css)]
        self.assertEqual(len(paletas), 3)
        for paleta in paletas:
            for texto in ("tinta", "tinta-2", "tenue"):
                for fondo in ("bg", "superficie"):
                    self.assertGreaterEqual(contraste(paleta[texto], paleta[fondo]), 4.5, (texto, fondo, paleta["bg"]))

    def test_las_cifras_de_los_comentarios_son_las_de_las_columnas(self):
        paises = por_clave(RUTAS.paises)
        reglas = [  # patrón, columna, si el número citado corresponde al dato
            (r"CPI (\d+)", "corrupcion_cpi", lambda citado, dato: citado == dato),
            (r"(\d+) % de la población emigrada", "emigrantes_pct", lambda citado, dato: citado == round(dato)),
        ]
        for patron, columna, corresponde in reglas:
            citas = [(f, int(m.group(1))) for f in paises.values() if (m := re.search(patron, f["comentarios"]))]
            self.assertTrue(citas, patron)
            for f, citado in citas:
                self.assertTrue(corresponde(citado, float(f[columna])), (f["pais"], patron, citado, f[columna]))

    def test_los_comentarios_empiezan_en_mayuscula(self):
        textos = [f["comentarios"] for f in filas_csv(RUTAS.paises)]
        textos += [PREFIJO_IP.sub("", f["comentarios_pos"]) for f in filas_csv(RUTAS.paises_pos)]
        self.assertEqual([t for t in textos if t[:1].islower()], [])

    def test_la_alfabetizacion_de_los_comentarios_es_la_de_su_columna(self):
        paises = por_clave(RUTAS.paises)
        nombres = "|".join(sorted(ALFABETIZACION.values(), key=len, reverse=True))
        citas = 0
        for f in filas_csv(RUTAS.paises_pos):
            cita = re.search(rf"[Aa]lfabetización ({nombres})\b", f["comentarios_pos"])
            if cita:
                citas += 1
                dato = paises[f["codigo"]]["alfabetizacion_adultos"]
                self.assertTrue(dato, f"{f['codigo']}: cita una alfabetización sin dato")
                self.assertEqual(cita.group(1), ALFABETIZACION[tope_il(float(dato))], (f["codigo"], dato))
        self.assertGreater(citas, 0)

    def test_la_vista_no_carga_datos_que_su_script_no_lee(self):
        script = "\n".join(p.read_text(encoding="utf-8") for p in RUTAS.plantilla_vista.parent.glob("*.js"))
        datos = re.search(r"const DATOS = (\[.*\]);\n", RUTAS.vista.read_text(encoding="utf-8")).group(1)
        for clave in json.loads(datos)[0]:
            self.assertRegex(script, rf'\bd\.{clave}\b|\["{clave}",', clave)

    def test_git_no_cambia_los_finales_de_linea_en_windows(self):
        # Con core.autocrlf, sin esto --comprobar falla en una copia recién descargada.
        self.assertIn("* -text", (RAIZ / ".gitattributes").read_text(encoding="utf-8").splitlines())
