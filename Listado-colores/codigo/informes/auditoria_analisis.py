"""Análisis de nombres-completos.csv: comprobaciones de nombres sospechosos (codificación rota, signos raros…)."""
import re
import unicodedata
from normalizacion import normalizar
from md import exportables


# Cuántos ejemplos se muestran por comprobación, y cuántos casos de las listas largas.
EJEMPLOS = 5


MAXIMO_LISTA = 25


APOSTROFO_TIPOGRAFICO = chr(0x2019)


# Lo que suele salir de leer UTF-8 como Latin-1 (Ã©, â€™, Â…) o de un carácter que no se pudo leer (U+FFFD).
RE_MOJIBAKE = re.compile("Ã[\x80-\xbf]|â€|Â[\x80-\xbf ]|ï¿½|" + chr(0xFFFD))


def _clave(nombre):
    return (nombre.casefold(), nombre)


def _alguno(nombre, categoria):
    """¿Hay algún carácter de la categoría Unicode `categoria` (Cc, Cf o Zs), sin contar el espacio normal?"""
    if nombre.isprintable():  # ninguno de esas categorías, salvo el espacio normal: así son casi todos los nombres
        return False
    return any(unicodedata.category(c) == categoria and c != " " for c in nombre)


# (clave, título, predicado). Los primeros DEFECTOS buscan defectos: lo normal es que no haya ninguno. Los demás describen la lista.
COMPROBACIONES = [
    ("control", "caracteres de control", lambda n: _alguno(n, "Cc")),
    ("formato", "caracteres invisibles o de formato", lambda n: _alguno(n, "Cf")),
    ("espacios", "espacios que no son el espacio normal", lambda n: _alguno(n, "Zs")),
    ("espacios_dobles", "espacios dobles o en los extremos", lambda n: "  " in n or n != n.strip()),
    ("no_nfc", "forma Unicode distinta de NFC", lambda n: unicodedata.normalize("NFC", n) != n),
    ("mojibake", "posible mojibake (UTF-8 leído como otra codificación)", lambda n: RE_MOJIBAKE.search(n) is not None),
    ("inicia_minuscula", "empiezan por minúscula", lambda n: n[:1].islower()),
    ("apostrofo_ascii", "apóstrofo ASCII (U+0027), distinto del tipográfico de la lista", lambda n: "'" in n),
    ("todo_mayusculas", "todo en mayúsculas", lambda n: n.isupper()),
    ("inicia_digito", "empiezan por un dígito", lambda n: n[:1].isdigit()),
    ("frase", "cuatro palabras o más", lambda n: len(n.split()) >= 4),
    ("letras_no_ascii", "con letras que no son ASCII (acentos, macrones…)", lambda n: not n.isascii() and any(c.isalpha() and not c.isascii() for c in n)),
    ("apostrofo_tipografico", "con apóstrofo tipográfico (U+2019)", lambda n: APOSTROFO_TIPOGRAFICO in n),
    ("guion", "con guion (U+002D)", lambda n: "-" in n),
]


DEFECTOS = 8


def analizar(completa):
    """Los hallazgos sobre las filas de nombres-completos.csv ({nombre_ingles, hex, curada}).

    Devuelve un diccionario con: `total`, `curadas` (conjunto de nombres curados), `comprobaciones` ({clave: [nombres]}),
    `duplicados` (grupos de nombres que solo se distinguen al normalizarlos, como inglés), `hex_repetidos` ([(hex, [nombres])]),
    `signos` ({carácter: [nombres]} de los que no son letras ni espacio; los dígitos juntos bajo "0-9") y `mas_largos`.
    """
    nombres = [f["nombre_ingles"] for f in completa]
    comprobaciones = {clave: sorted((n for n in nombres if predicado(n)), key=_clave) for clave, _titulo, predicado in COMPROBACIONES}
    por_forma, por_hex, signos = {}, {}, {}
    for f in completa:
        por_forma.setdefault(normalizar(f["nombre_ingles"], "en"), []).append(f["nombre_ingles"])
        por_hex.setdefault(f["hex"], []).append(f["nombre_ingles"])
    for n in nombres:
        for c in set(n):
            if c != " " and not c.isalpha():
                signos.setdefault("0-9" if unicodedata.category(c) == "Nd" else c, set()).add(n)
    return {
        "total": len(nombres),
        "curadas": {f["nombre_ingles"] for f in completa if f["curada"] == "x"},
        "comprobaciones": comprobaciones,
        "duplicados": [sorted(v, key=_clave) for _forma, v in sorted(por_forma.items()) if len(v) > 1],
        "hex_repetidos": [(h, sorted(v, key=_clave)) for h, v in sorted(por_hex.items()) if len(v) > 1],
        "signos": {c: sorted(v, key=_clave) for c, v in signos.items()},
        "mas_largos": sorted(nombres, key=lambda n: (-len(n), _clave(n)))[:EJEMPLOS],
    }


__all__ = exportables(globals(), __name__)  # lo definido aquí, no lo importado
