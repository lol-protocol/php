"""Validación de los textos traducidos y de los glosarios de rasgos y cualidades."""
import re
from generar_constantes import IDIOMAS
from generar_exportar import publicos


def _errores_de_idiomas(donde, por_idioma):
    """Que un bloque tenga una entrada por cada uno de los 30 idiomas, y ninguna más."""
    return [] if set(por_idioma) == set(IDIOMAS) else [f"{donde}: no tiene exactamente los {len(IDIOMAS)} idiomas"]


def _errores_de_traducciones(donde, por_idioma, permite_espacios=False):
    """Problemas de un texto traducido: tiene que estar en los 30 idiomas, sin textos vacíos (ni con espacios de más)."""
    errores = _errores_de_idiomas(donde, por_idioma)
    for codigo, texto in por_idioma.items():
        if not isinstance(texto, str) or not texto.strip() or (texto != texto.strip() and not permite_espacios):
            errores.append(f"{donde}/{codigo}: texto vacío o con espacios de más")
    return errores


def _errores_de_terminos(donde, terminos, esperados):
    """Problemas de un bloque de términos traducidos: las claves que tiene que haber, cada una en los 30 idiomas.

    El separador de las listas sí puede llevar un espacio al final («, »).
    """
    errores = []
    if set(terminos) != set(esperados):
        errores.append(f"{donde}: faltan o sobran {sorted(set(esperados) ^ set(terminos))}")
    for clave, por_idioma in terminos.items():
        errores += _errores_de_traducciones(f"{donde}/{clave}", por_idioma, permite_espacios=(clave == "separador"))
    return errores


def _errores_de_glosario(donde, glosario):
    """Problemas de un glosario de conceptos: claves en minúsculas y cada una traducida a los 30 idiomas."""
    errores = []
    for clave, por_idioma in glosario.items():
        if not re.fullmatch(r"[a-z_]+", clave):
            errores.append(f"{donde}/{clave}: la clave son minúsculas y guiones bajos")
        errores += _errores_de_traducciones(f"{donde}/{clave}", por_idioma)
    return errores


def _errores_de_sobrantes(donde, glosario, usadas, por_que):
    """Las claves de un glosario que ninguna entrada usa."""
    return [f"{donde}/{clave}: {por_que}" for clave in sorted(set(glosario) - usadas)]


def _errores_de_palabras_repetidas(donde, claves, glosario):
    """Idiomas en los que dos claves de una misma ficha se traducen igual (la ficha diría la palabra dos veces)."""
    errores = []
    for codigo in IDIOMAS:
        vistas = {}
        for clave in claves:
            texto = glosario.get(clave, {}).get(codigo, "").strip().lower()
            if texto and texto in vistas:
                errores.append(f"{donde}: {vistas[texto]!r} y {clave!r} se dicen igual en {codigo} ({texto!r})")
            vistas.setdefault(texto, clave)
    return errores


def _errores_de_ficha(donde, claves, glosario, plural, singular, ausente):
    """Problemas de la lista de conceptos de una ficha (de 1 a 5, sin repetir, todos en el glosario, ninguno que se diga igual)."""
    errores = []
    if not 1 <= len(claves) <= 5 or len(set(claves)) != len(claves):
        errores.append(f"{donde}: de 1 a 5 {plural}, sin repetir")
    for clave in claves:
        if clave not in glosario:
            errores.append(f"{donde}: {singular} {clave!r} no está en {ausente}")
    return errores + _errores_de_palabras_repetidas(donde, claves, glosario)


__all__ = publicos(globals())
