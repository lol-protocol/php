"""Funciones de texto del glosario: comparar términos, resumir códigos CIE-10, huella de un término y escritura de un idioma.

Solo biblioteca estándar y sin depender de comun.py. `normalizar` y `huella` tienen su copia en js/mortalidad/texto.js (y `normalizar`, en php/src/Catalogos.php); `cie10_compacto`, en js/vista/causas.js.
"""
import unicodedata


# Escritura en que se escribe cada idioma del glosario: prefijos del nombre Unicode de sus letras. Una comprobación
# mecánica (no sustituye a una persona que hable el idioma): un término ruso escrito con letras latinas, o uno
# japonés en cirílico, es un error de etiquetado.
ESCRITURAS = {
    **{c: ("LATIN",) for c in ("spa", "eng", "por", "fra", "ita", "deu", "lat", "nld", "swe", "dan", "pol", "ces", "tur")},
    "rus": ("CYRILLIC",), "ukr": ("CYRILLIC",), "ell": ("GREEK",), "ara": ("ARABIC",), "heb": ("HEBREW",),
    "zho": ("CJK",), "jpn": ("CJK", "HIRAGANA", "KATAKANA"),
}
_SIGNOS_PERMITIDOS = " -'’.·"


def escritura_coherente(termino, idioma):
    """True si todas las letras de `termino` son de la escritura de `idioma` (los espacios, guiones y apóstrofos valen)."""
    escrituras = ESCRITURAS[idioma]
    for caracter in termino:
        if caracter in _SIGNOS_PERMITIDOS or unicodedata.category(caracter).startswith("M"):
            continue
        if not unicodedata.name(caracter, "").startswith(escrituras):
            return False
    return True


def normalizar(texto):
    """Forma para comparar términos: sin tildes ni diacríticos, en minúsculas y con espacios simples.

    Iguala «Schlagfluß» con «Schlagfluss» (casefold convierte la ß en ss), «apoplejía» con «apoplejia» y el
    árabe con y sin vocales cortas.
    """
    s = unicodedata.normalize("NFD", texto.casefold())
    s = "".join(c for c in s if unicodedata.category(c) != "Mn")
    return " ".join(unicodedata.normalize("NFC", s).split())


def cie10_compacto(codigos):
    """Los códigos CIE-10 como texto para leer: las series de 4 o más consecutivos («A15, A16, A17, A18, A19») se
    acortan a «A15–A19»; los códigos con punto y los sueltos quedan como están. La misma función, en la vista, está
    en js/vista/causas.js."""
    salida, i = [], 0
    while i < len(codigos):
        j = i
        while (j + 1 < len(codigos) and "." not in codigos[j] and "." not in codigos[j + 1]
               and codigos[j + 1][0] == codigos[j][0] and int(codigos[j + 1][1:]) == int(codigos[j][1:]) + 1):
            j += 1
        if j - i + 1 >= 4:
            salida.append(f"{codigos[i]}–{codigos[j]}")
        else:
            salida.extend(codigos[i:j + 1])
        i = j + 1
    return ", ".join(salida)


def huella(termino, idioma, causa_id, confianza):
    """Huella de un término del glosario (FNV-1a de 32 bits, en hexadecimal): cambia si cambia el término, su
    idioma, su causa o su confianza. Sirve para que una revisión caduque cuando el dato cambia; no es criptográfica.
    La misma función está en js/mortalidad/texto.js (la vista genera las filas de revisiones.csv con ella)."""
    h = 0x811C9DC5
    for byte in f"{termino}|{idioma}|{causa_id}|{confianza}".encode("utf-8"):
        h = ((h ^ byte) * 0x01000193) & 0xFFFFFFFF
    return f"{h:08x}"
