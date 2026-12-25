"""Galería."""
import json
from generar_constantes import DERECHA_A_IZQUIERDA, GRUPOS, IDIOMAS, TERMINOS_DE_INTERFAZ
from generar_exportar import publicos
from generar_galeria_plantilla import _PLANTILLA_GALERIA
from generar_svg import archivo_svg


def galeria_de(datos):
    """Página HTML autocontenida para ver las ilustraciones con su nombre en cada idioma."""
    signos = []
    for s in datos["signos"]:
        signos.append({
            "id": s["id"],
            "tipo": s["tipo"],
            "simbolo": s.get("simbolo", ""),
            "archivos": {c: archivo_svg(s, c) for c in s.get("variantes", {})},
            "nombres": s["nombres"],
            "descripciones": s["descripciones"],
        })
    contenido = {
        "idiomas": list(IDIOMAS.items()),
        "rtl": sorted(DERECHA_A_IZQUIERDA),
        "grupos": list(GRUPOS.items()),
        "ui": {c: {t: datos["terminos"][t][c] for t in sorted(TERMINOS_DE_INTERFAZ)} for c in IDIOMAS},
        "signos": signos,
    }
    # «</» no puede aparecer dentro de <script>: cerraría el bloque antes de tiempo.
    json_seguro = json.dumps(contenido, ensure_ascii=False, separators=(",", ":")).replace("</", "<\\/")
    return _PLANTILLA_GALERIA.replace("__DATOS__", json_seguro)


__all__ = publicos(globals())
