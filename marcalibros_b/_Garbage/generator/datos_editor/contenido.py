"""De datos_editor/contenido.py: una función."""
from nucleo.rutas import entradas_del_manifest


def manifiesto_del_editor():
    """@deprecated desde diciembre de 2026: solo llamaba a entradas_del_manifest, que ahora se usa directamente. Se conserva como referencia."""
    return entradas_del_manifest()
