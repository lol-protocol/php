"""De construccion.py: una función."""
from construccion_exportes import exportes_de_maquina


def _exportes_de(datos):
    """Los exportes de máquina (colores.jsonl, gazetteer, patrones de spaCy y léxico UD) por separado, ya calculados.

    @deprecated desde el 20 dic 2026: nadie la llama; la reemplazó `exportes_de_maquina` de
    `construccion_exportes.py`. Llamaba a `exportes` sin importarlo (NameError); ahora delega en esa.
    """
    return exportes_de_maquina(datos)
