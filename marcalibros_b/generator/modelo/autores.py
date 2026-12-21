"""Reconocer a un autor del catálogo entre los autores de un libro de Gutenberg (nombre y años de vida)."""
import re
import unicodedata


PALABRAS_VACIAS = {"de", "del", "la", "los", "las", "el", "y", "e", "van", "von", "da", "di", "le", "les", "l", "d", "du", "des",
                   "un", "une", "et", "the", "of", "a", "an", "or", "and", "der", "die", "das"}


def palabras_del_nombre(nombre):
    """Palabras significativas, sin tildes ni mayúsculas. «Apellido, Nombre» queda igual que «Nombre Apellido»."""
    t = unicodedata.normalize("NFKD", nombre.lower())
    t = "".join(c for c in t if not unicodedata.combining(c))
    return [w for w in re.findall(r"[a-z]+", t) if w not in PALABRAS_VACIAS]


def mismo_token(a, b):
    return a == b or (min(len(a), len(b)) >= 4 and (a.startswith(b) or b.startswith(a)))  # Homer / Homero


def anios_de_vida(epoca):
    """(nacimiento, muerte) como enteros, con años a. C. negativos; None si no se puede leer."""
    if not epoca or "tradición" in str(epoca):
        return None
    ac = "a. C." in str(epoca)
    nums = [int(n) for n in re.findall(r"\d{1,4}", str(epoca))]
    if len(nums) != 2:
        return None
    a, b = nums
    if ac:
        return (-a, -b if "d. C." not in str(epoca) else b)
    return (a, b)


def reconoce_autor(nombre_cat, epoca_cat, nombre_libro, nac=None, mue=None):
    """¿El autor de un libro (nombre y años como los da Gutendex) es este autor del catálogo?
    Exige que cada palabra del nombre más corto aparezca en el otro (con grafías cercanas) y, si hay años
    a ambos lados, que coincidan con un año de margen. Sin años, un nombre de una sola palabra no basta."""
    a, b = palabras_del_nombre(nombre_cat), palabras_del_nombre(nombre_libro)
    if not a or not b:
        return False
    corto, largo = (a, b) if len(a) <= len(b) else (b, a)
    comunes = sum(1 for t in corto if any(mismo_token(t, u) for u in largo))
    if comunes < len(corto):
        return False
    anios = anios_de_vida(epoca_cat)
    if anios and nac is not None and mue is not None:
        return abs(anios[0] - nac) <= 1 and abs(anios[1] - mue) <= 1
    return comunes >= 2


def parecido_con_referencias(referencias, titulo):
    """¿Alguna referencia (título en español u original) está contenida, casi entera, en el título del libro?"""
    for ref in referencias:
        r = palabras_del_nombre(ref)
        if not r:
            continue
        comunes = sum(1 for t in r if any(mismo_token(t, u) for u in titulo))
        if comunes >= min(2, len(r)) and comunes / len(r) >= 0.6:
            return True
    return False
