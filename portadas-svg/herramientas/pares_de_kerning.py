"""Los pares de letras con kerning de una fuente y cómo se comprimen: lo que `kerning.py` guarda."""

import unicodedata
from pathlib import Path

import uharfbuzz as hb
from fontTools.ttLib import TTFont

from comun import UNIDADES

# Los ajustes menores que esto (en milésimas de em: a 20 mm de letra, 0,1 mm) no se ven y harían el archivo enorme.
MINIMO = 5


def comprimir(completo: dict[str, int], codigos: list[int]) -> dict:
    """Quita lo que se deduce de la letra base: «á» se ajusta igual que «a» con todas las demás letras.

    Devuelve {"primero": {"á": "a", …}, "segundo": {…}, "pares": {…}}: `primero` vale para la letra que va antes en
    el par y `segundo` para la que va después; cada una solo lista las letras que se ajustan idéntico a su base. En
    `pares` quedan solo los pares entre letras que no se sustituyen. El ajuste de «ab» es
    pares[primero.get(a, a) + segundo.get(b, b)].
    """
    letras = [chr(c) for c in codigos]
    presentes = set(letras)
    primero: dict[str, str] = {}
    segundo: dict[str, str] = {}
    for letra in letras:
        descompuesta = unicodedata.normalize("NFD", letra)
        base = descompuesta[0]
        if len(descompuesta) == 1 or base not in presentes or base == letra:
            continue
        if all(completo.get(letra + x, 0) == completo.get(base + x, 0) for x in letras):
            primero[letra] = base
        if all(completo.get(x + letra, 0) == completo.get(x + base, 0) for x in letras):
            segundo[letra] = base
    pares = {par: ajuste for par, ajuste in completo.items() if par[0] not in primero and par[1] not in segundo}
    return {"primero": dict(sorted(primero.items())), "segundo": dict(sorted(segundo.items())), "pares": dict(sorted(pares.items()))}


def pares(ruta: Path, codigos: list[int]) -> dict[str, int]:
    letra, ttf = abrir(ruta)
    por_em = ttf["head"].unitsPerEm
    cmap = ttf.getBestCmap()
    hmtx = ttf["hmtx"]
    presentes = [c for c in codigos if c in cmap]
    grupos = {c: escritura(c) for c in presentes}
    resultado: dict[str, int] = {}
    for a in presentes:
        for b in presentes:
            # Una palabra no mezcla escrituras; la puntuación y las cifras se llevan con todas.
            if "comun" not in (grupos[a], grupos[b]) and grupos[a] != grupos[b]:
                continue
            texto = hb.Buffer()
            texto.add_str(chr(a) + chr(b))
            texto.guess_segment_properties()
            hb.shape(letra, texto, {"kern": True, "liga": False, "clig": False, "calt": False})
            if len(texto.glyph_positions) != 2:  # una ligadura o una composición: no es un par
                continue
            ajuste = round((texto.glyph_positions[0].x_advance - hmtx[cmap[a]][0]) * UNIDADES / por_em)
            if abs(ajuste) >= MINIMO:
                resultado[chr(a) + chr(b)] = ajuste
    return resultado


def escritura(codigo: int) -> str:
    """«latina», «griega», «cirilica» o «comun» (ASCII que no es letra: cifras y signos)."""
    letra = chr(codigo)
    if codigo < 0x80 and not letra.isalpha():
        return "comun"
    nombre = unicodedata.name(letra, "")
    for inicio, clave in (("LATIN", "latina"), ("GREEK", "griega"), ("CYRILLIC", "cirilica")):
        if nombre.startswith(inicio):
            return clave
    return "comun"


def abrir(ruta: Path) -> tuple[hb.Font, TTFont]:
    """La fuente como fuente de HarfBuzz y como TTFont, para sus avances."""
    ttf = TTFont(ruta, recalcTimestamp=False)
    return hb.Font(hb.Face(hb.Blob(ruta.read_bytes()))), ttf
