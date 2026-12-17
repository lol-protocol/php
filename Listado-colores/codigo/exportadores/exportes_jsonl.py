"""Exporte de colores como JSON Lines: una línea por color CSS con todo lo que se sabe de él."""
import json
from md import codigos_de


def _json(objeto):
    return json.dumps(objeto, ensure_ascii=False, separators=(",", ":"))


def _rgb(color):
    return [int(color[i:i + 2], 16) for i in (1, 3, 5)]


def colores_jsonl(d):
    """Una línea JSON por color CSS, con todo lo que se sabe de él en los 30 idiomas."""
    codigos = codigos_de(d["idiomas"])
    gramaticales = {}
    for f in d["categorias"]:
        gramaticales.setdefault(f["concepto"], {}).setdefault(f["idioma"], []).append(
            {"forma": f["forma"], "categoria": f["categoria"], "ocurrencia": f["ocurrencia"], "ejemplo": f["ejemplo"]})
    lexico_por_concepto = {}
    for f in d["lexico"]:
        lexico_por_concepto.setdefault(f["concepto"], {}).setdefault(f["idioma"], []).append(
            {"forma": f["forma"], "tipo": f["tipo"], "rasgos": f["rasgos"]})
    culturales = {}
    for f in d["culturales"]:
        culturales.setdefault(f["color"], []).append(
            {"ambito": f["ambito"], "matiz": f["matiz"], "solidez": f["solidez"],
             "referencias": [i for i in f["referencias"].split(";") if i]})
    # Los alias (mismo hex: gray y grey) comparten las categorías de sus palabras.
    for nombre, otros in d["alias"].items():
        for otro, _ in otros:
            for idioma, lista in gramaticales.get(otro, {}).items():
                gramaticales.setdefault(nombre, {}).setdefault(idioma, lista)
    lineas = []
    for f in d["anotada"]:
        nombre = f["nombre_ingles"]
        e = d["evidencia"][nombre]
        natural = f["forma_natural_en"]
        objeto = {
            "id": nombre,
            "hex": f["hex"],
            "rgb": _rgb(f["hex"]),
            "forma_natural_en": natural,
            "forma_con_guion_en": natural.replace(" ", "-"),
            "alias": [{"id": otro, "tipo": tipo} for otro, tipo in d["alias"][nombre]],
            "nombres": {c: (natural if c == "en" else f[f"nombre_{c}"]) for c in codigos},
            "significados": {
                c: {"psicologico": f["significado_psicologico"], "mistico": f["significado_mistico"]} if c == "es"
                else dict(zip(("psicologico", "mistico"), d["significados"][(c, nombre)]))
                for c in codigos
            },
            "evidencia": {
                "psicologico": {"base": e["base_psicologico"],
                                "referencias": [i for i in e["referencias_psicologico"].split(";") if i]},
                "mistico": {"base": e["base_mistico"],
                            "referencias": [i for i in e["referencias_mistico"].split(";") if i]},
            },
            "culturales": culturales.get(nombre, []),
            "lexico": lexico_por_concepto.get(nombre, {}),
            "categorias": gramaticales.get(nombre, {}),
        }
        lineas.append(_json(objeto))
    return "\n".join(lineas) + "\n"


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
