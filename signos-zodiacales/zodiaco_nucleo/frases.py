"""Los rasgos dichos en un idioma, en una frase."""
from .datos import cargar_arboles, cargar_espiritus
from .validacion import _exigir_idioma


def _frase_de(entradas, campo, clave, idioma, glosarios, terminos, que):
    """La frase de rasgos de la entrada de `entradas` cuyo `campo` vale `clave`, en un idioma; `que` nombra lo buscado en el error."""
    _exigir_idioma(idioma, terminos["separador"])
    for e in entradas:
        if e[campo] == clave:
            return _frase(e["rasgos" if "rasgos" in e else "cualidades"], idioma, glosarios, terminos["separador"])
    raise ValueError(f"{que}: no hay ninguno con la clave {clave!r}")


def _glosarios():
    """Los glosarios donde se buscan los rasgos, en orden: los de los árboles y luego las cualidades de los 72."""
    return [cargar_arboles()["rasgos"], cargar_espiritus()["cualidades"]]


def _frase(claves, idioma, glosarios, separador):
    """Las claves de un glosario dichas en un idioma y unidas con su separador, con la primera letra en mayúscula."""
    textos = []
    for c in claves:
        glosario = next((g for g in glosarios if c in g), None)
        if glosario is None:
            raise KeyError(f"la clave {c!r} no está en ningún glosario")
        textos.append(glosario[c][idioma])
    return mayuscula_inicial(separador[idioma].join(textos), idioma)


def mayuscula_inicial(texto, idioma):
    """El texto con la primera letra en mayúscula; en turco, la i pasa a İ. Un texto vacío queda vacío."""
    primera = "İ" if idioma == "tr" and texto[:1] == "i" else texto[:1].upper()
    return primera + texto[1:]
