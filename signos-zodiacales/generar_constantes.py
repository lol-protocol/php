"""Constantes de validación y de las fichas."""
import zodiaco


IDIOMAS = {
    "es": "Español", "en": "English", "pt": "Português", "fr": "Français",
    "it": "Italiano", "de": "Deutsch", "nl": "Nederlands", "sv": "Svenska",
    "pl": "Polski", "ru": "Русский", "uk": "Українська", "tr": "Türkçe",
    "el": "Ελληνικά", "ar": "العربية", "he": "עברית", "hi": "हिन्दी",
    "zh": "中文", "ja": "日本語", "ko": "한국어", "vi": "Tiếng Việt",
    "th": "ไทย", "id": "Bahasa Indonesia", "fa": "فارسی", "ur": "اردو",
    "bn": "বাংলা", "ro": "Română", "cs": "Čeština", "fi": "Suomi",
    "sw": "Kiswahili", "da": "Dansk",
}


# Idiomas donde se usa el zodiaco sideral (astrología védica): su ficha muestra las dos fechas,
# con el nombre local de cada sistema (sāyana = tropical, nirayana = sideral).
SISTEMAS_LOCALES = {
    "hi": {"tropical": "सायन", "sideral": "निरयण"},
    "bn": {"tropical": "সায়ন", "sideral": "নিরয়ণ"},
}


# Cada tipo de signo y la clave de "terminos" con el título de su sección, traducido.
GRUPOS = {"occidental": "zodiaco_occidental", "chino": "horoscopo_chino"}


# Textos de la galería y de las fichas, también en "terminos".
TERMINOS_DE_INTERFAZ = {"titulo", "zodiaco_occidental", "horoscopo_chino", "idioma", "ilustracion",
                        "con_fondo", "sin_fondo", "decanatos"}


# Idiomas que se escriben de derecha a izquierda: su ficha va dentro de <div dir="rtl">.
DERECHA_A_IZQUIERDA = {"ar", "he", "fa", "ur"}


ELEMENTOS_OCCIDENTALES = {"fuego", "tierra", "aire", "agua"}


ELEMENTOS_CHINOS = {"madera", "fuego", "tierra", "metal", "agua"}


MODALIDADES = {"cardinal", "fijo", "mutable"}


POLARIDADES = {"yang", "yin"}


ESTADOS_DE_REVISION = ("sin_revisar", "revisado")


# Años de cada animal que muestra la ficha. zodiaco.animal_chino() sirve para cualquier año.
ANIOS_FICHA = (1924, 2043)


TERMINOS_DE_ESPIRITUS = ({f"coro_{c}" for c in zodiaco.CHOROS} | {f"rango_{r}" for r in zodiaco.RANGOS}
                         | {"col_nombre", "col_coro", "col_rango", "col_legiones", "col_tramo", "col_cualidades",
                            "separador", "angeles_titulo", "demonios_titulo", "angeles_nota", "demonios_nota"})


TERMINOS_DE_ARBOLES = {"celta_titulo", "horoscopo_titulo", "nakshatra_titulo", "celta_nota", "horoscopo_nota",
                       "nakshatra_nota", "dia_nota", "variable_nota", "col_arbol", "col_ogham", "col_fechas",
                       "col_rasgos", "col_nakshatra", "col_cientifico", "separador"}


TERMINOS_DE_NUMEROLOGIA = {"titulo", "nota", "col_numero", "col_rasgos", "separador"}


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
