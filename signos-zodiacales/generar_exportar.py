"""Qué reexporta cada módulo generar_*.py cuando la fachada hace `import *`."""


def publicos(espacio):
    """Los nombres sin guion bajo definidos en el módulo cuyo `globals()` es `espacio`, más sus constantes; no lo importado."""
    return [n for n, v in espacio.items()
            if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == espacio["__name__"])]
