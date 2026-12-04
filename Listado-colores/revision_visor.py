"""El visor HTML para revisar en el navegador. @deprecated desde el 2026-11-12 (la revisión por hablantes nativos no se mantiene; ver revision.py)."""
import json
from revision_datos import ALCANCES, MARCA_DATOS, VEREDICTOS, huellas
from md import codigos_de


def datos_visor(d):
    """Lo que necesita el visor, como un diccionario que se escribe como JSON dentro del HTML."""
    codigos = codigos_de(d["idiomas"])
    lexico, categorias = {}, {}
    for f in d["lexico"]:
        propios = lexico.setdefault(f["idioma"], {}).setdefault(
            f["concepto"], {"hex": d["hex_concepto"][f["concepto"]], "formas": []})
        propios["formas"].append([f["forma"], f["tipo"], f["rasgos"]])
    for f in d["categorias"]:
        categorias.setdefault(f["idioma"], {}).setdefault(f["concepto"], []).append(
            [f["forma"], f["categoria"], f["ocurrencia"], f["ejemplo"]])
    todas = huellas(d)
    colores = {}
    for f in d["anotada"]:
        n = f["nombre_ingles"]
        colores[n] = {
            "hex": f["hex"],
            "nombres": {c: (f["forma_natural_en"] if c == "en" else f[f"nombre_{c}"]) for c in codigos},
            "significados": {c: ([f["significado_psicologico"], f["significado_mistico"]] if c == "es"
                                 else list(d["significados"][(c, n)])) for c in codigos},
        }
    return {
        "idiomas": [list(par) for par in d["idiomas"]],
        "alcances": list(ALCANCES),
        "veredictos": list(VEREDICTOS),
        "colores": colores,
        "huellas": {idioma: {a: h for (i, a), h in todas.items() if i == idioma} for idioma in codigos},
        "lexico": lexico,
        "categorias": categorias,
    }


def visor_html(d, plantilla):
    """El texto de visor-plantilla.html con los datos dentro. Con `</` escapado para que un dato no cierre el <script>."""
    if plantilla.count(MARCA_DATOS) != 1:
        raise ValueError(f"visor-plantilla.html debe contener exactamente una vez {MARCA_DATOS}")
    texto = json.dumps(datos_visor(d), ensure_ascii=False, separators=(",", ":")).replace("</", "<\\/")
    return plantilla.replace(MARCA_DATOS, texto)


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
