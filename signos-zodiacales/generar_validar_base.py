"""Validaciones comunes."""
import datetime
import re
from generar_constantes import IDIOMAS


def _fecha_valida(par):
    """Si [mes, día] es un día que existe (se prueba en 2024, bisiesto, para admitir el 29/02)."""
    try:
        mes, dia = par
        datetime.date(2024, mes, dia)
        return True
    except (TypeError, ValueError):
        return False


def _fecha_iso_valida(texto):
    if not isinstance(texto, str) or not re.fullmatch(r"\d{4}-\d{2}-\d{2}", texto):
        return False
    try:
        datetime.date.fromisoformat(texto)
    except ValueError:
        return False
    return True


def validar_changelog(texto, version):
    """Problemas de CHANGELOG.md respecto de la versión de los datos (lista vacía si está bien)."""
    entradas = re.findall(r"^## \[(\d+\.\d+\.\d+)\] - (\d{4}-\d{2}-\d{2})$", texto, re.MULTILINE)
    if not entradas:
        return ["CHANGELOG.md: no tiene ninguna entrada «## [X.Y.Z] - AAAA-MM-DD»"]
    errores = []
    if entradas[0][0] != version:
        errores.append(f"CHANGELOG.md: la entrada más reciente es {entradas[0][0]} y datos/signos.json dice {version}")
    versiones = [tuple(map(int, v.split("."))) for v, _ in entradas]
    if versiones != sorted(versiones, reverse=True) or len(set(versiones)) != len(versiones):
        errores.append("CHANGELOG.md: las versiones tienen que ir de la más nueva a la más vieja, sin repetir")
    for _, fecha in entradas:
        if not _fecha_iso_valida(fecha):
            errores.append(f"CHANGELOG.md: la fecha {fecha} no existe")
    return errores


def _errores_de_traducciones(donde, por_idioma, permite_espacios=False):
    """Problemas de un texto traducido: tiene que estar en los 30 idiomas, sin textos vacíos (ni con espacios de más)."""
    errores = []
    if set(por_idioma) != set(IDIOMAS):
        errores.append(f"{donde}: no tiene exactamente los {len(IDIOMAS)} idiomas")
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


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
