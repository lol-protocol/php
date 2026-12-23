"""Lo que comparten los scripts de mortalidad-historica: constantes, lectura de CSV y unos ayudantes pequeños.
(El texto —normalizar, huella, CIE-10, escrituras— está en textos.py.)

Solo biblioteca estándar. Los CSV se leen con newline="" para conservarlos tal cual.
"""
import csv
import re
from pathlib import Path

RAIZ = Path(__file__).resolve().parent
DATOS = RAIZ / "datos"
POR_IDIOMA = RAIZ / "por-idioma"

# Los 20 idiomas del glosario de causas históricas, con su código ISO 639-3, su nombre en español, su
# nombre en el propio idioma y si se escribe de derecha a izquierda. Para cambiar la lista, se edita
# solo esto: el validador, las páginas de por-idioma/ y las pruebas la leen de aquí.
IDIOMAS = {
    "spa": ("español", "español", False),
    "eng": ("inglés", "English", False),
    "por": ("portugués", "português", False),
    "fra": ("francés", "français", False),
    "ita": ("italiano", "italiano", False),
    "deu": ("alemán", "Deutsch", False),
    "lat": ("latín", "lingua latina", False),
    "nld": ("neerlandés", "Nederlands", False),
    "swe": ("sueco", "svenska", False),
    "dan": ("danés", "dansk", False),
    "pol": ("polaco", "polski", False),
    "rus": ("ruso", "русский", False),
    "ukr": ("ucraniano", "українська", False),
    "ces": ("checo", "čeština", False),
    "ell": ("griego", "Ελληνικά", False),
    "tur": ("turco", "Türkçe", False),
    "ara": ("árabe", "العربية", True),
    "heb": ("hebreo", "עברית", True),
    "zho": ("chino", "中文", False),
    "jpn": ("japonés", "日本語", False),
}

# Las mismas cinco regiones que Listado-paises/paises.csv (columna region). No se leen de ahí a propósito:
# este proyecto no depende de otra carpeta. Los códigos de país son los ISO alfa-2 de esa misma tabla.
REGIONES = ("África", "América", "Asia", "Europa", "Oceanía")

CONFIANZAS = ("alta", "media", "baja")
ESTADOS = ("borrador", "verificado")
GRUPOS_CAUSA = (
    "infecciosa", "cardiovascular", "respiratoria", "digestiva", "perinatal_infantil", "neurologica",
    "cancer", "externa", "materna", "desnutricion", "mental", "otra", "mal_definida",
)
HERENCIAS = (
    "autosómica recesiva", "autosómica dominante", "recesiva ligada al X", "dominante ligada al X",
    "mitocondrial", "multifactorial",
)
INICIOS = ("infancia", "adultez", "variable")
# Causas que `vista.html` y las páginas de `por-idioma/` muestran detrás de un aviso (suicidio, enfermedad mental,
# sífilis, lepra, parto). Es solo presentación: los datos y las consultas no cambian. Ver PRIVACIDAD.md, §3.7.
CAUSAS_DELICADAS = ("suicidio", "locura", "sifilis", "lepra", "muerte_de_parto", "fiebre_puerperal")
SEXOS = ("M", "F", "T")
CALIDADES = ("A", "B", "C")  # A: registro civil completo; B: reconstrucción parcial; C: estimación

RE_ID = re.compile(r"^[a-z0-9_]+$")
RE_CIE10 = re.compile(r"^[A-Z][0-9]{2}(\.[0-9])?$")
RE_PAIS = re.compile(r"^[A-Z]{2}$")
RE_MONDO = re.compile(r"^MONDO:[0-9]{7}$")
RE_OMIM = re.compile(r"^[0-9]{6}$")


RESULTADOS_REVISION = ("correcto", "corregir", "dudoso", "corregido")
RE_FECHA = re.compile(r"^[0-9]{4}-[0-9]{2}-[0-9]{2}$")


def leer_csv(ruta):
    """(columnas, filas como dict) de un CSV."""
    with Path(ruta).open(encoding="utf-8", newline="") as f:
        lector = csv.DictReader(f)
        return lector.fieldnames, list(lector)


def filas_csv(nombre):
    """Las filas de datos/<nombre>.csv, como dict."""
    return leer_csv(DATOS / f"{nombre}.csv")[1]


# Primera línea de todo Markdown que escribe generar_tabla.py.
ENCABEZADO_GENERADO = "<!-- Generado por generar_tabla.py: no lo edites a mano. -->"


def comprobar_sexo(sexo):
    """Lanza ValueError si `sexo` no es uno de SEXOS (M, F, T)."""
    if sexo not in SEXOS:
        raise ValueError(f"sexo «{sexo}»: debe ser uno de {', '.join(SEXOS)}")


def exportados(espacio, modulo):
    """Lo que un módulo exporta con ``from modulo import *``: sus constantes y lo que define él mismo.

    Cada módulo de consultas termina con ``__all__ = exportados(globals(), __name__)``, y la fachada ``consultas``
    suma esas listas.
    """
    return [n for n, v in list(espacio.items())
            if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == modulo)]
