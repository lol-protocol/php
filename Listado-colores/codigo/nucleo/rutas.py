"""Dónde está cada archivo de Listado-colores: los CSV que se editan, lo que se genera y los documentos.

`generar-tabla.py` las publica como constantes de módulo (ANOTADA, README…), porque las pruebas las cambian ahí para
correr el programa contra una carpeta temporal.
"""


def rutas_de(carpeta):
    """Todas las rutas del proyecto como {NOMBRE: Path}, a partir de la carpeta de `generar-tabla.py`."""
    datos = carpeta / "datos"  # los CSV que se editan a mano
    generado = carpeta / "generado"  # informes y páginas Markdown (los exportes de máquina van en exportes/)
    return {
        "CARPETA": carpeta, "DATOS": datos, "GENERADO": generado,
        "ANOTADA": datos / "colores.csv", "COMPLETA": datos / "nombres-completos.csv",
        "SIGNIFICADOS": datos / "significados-idiomas.csv", "LEXICO": datos / "lexico-basico.csv",
        "COLISIONES_REVISADAS": datos / "colisiones-revisadas.csv", "REFERENCIAS": datos / "referencias.csv",
        "EVIDENCIA": datos / "evidencia.csv", "CULTURALES": datos / "significados-culturales.csv",
        "CATEGORIAS": datos / "categorias.csv", "REVISIONES": datos / "revisiones.csv",
        "CATEGORIAS_MD": generado / "categorias.md", "COBERTURA": generado / "cobertura.md",
        "REVISIONES_MD": generado / "revisiones.md", "REFS_MD": generado / "referencias.md",
        "AMBIGUEDAD": generado / "ambiguedad.md", "AUDITORIA": generado / "auditoria-nombres.md",
        "INDICE": generado / "colores-por-idioma.md", "DIR_IDIOMAS": generado / "por-idioma",
        "VISOR_PLANTILLA": carpeta / "plantillas" / "visor-plantilla.html", "CHANGELOG": carpeta / "CHANGELOG.md",
        "DIR_EXPORTES": carpeta / "exportes", "README": carpeta / "README.md",
    }
