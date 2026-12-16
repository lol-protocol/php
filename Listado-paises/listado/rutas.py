"""Dónde está cada archivo del proyecto, en un solo lugar.

    raíz        los que leen otros proyectos (paises.csv, codigos_iso.csv, priorizacion.csv), el README
                y la vista
    datos/estaticos    lo que se decide a mano o casi nunca cambia (lenguas, recursos del POS, SHA-256)
    datos/generados    lo que escriben los scripts y se rehace (series, natalidad, mapa, detalle)
    plantillas  la plantilla de la vista web
    informes    las tablas y resúmenes en Markdown
    exportes    el JSON y el SQL para otros proyectos

Rutas(raiz) apunta a otra carpeta con la misma estructura: las pruebas lo usan con una temporal.
"""
from pathlib import Path

CARPETA_PROYECTO = Path(__file__).resolve().parent.parent


class Rutas:
    def __init__(self, raiz=CARPETA_PROYECTO):
        self.raiz = raiz = Path(raiz)
        estaticos, generados = raiz / "datos" / "estaticos", raiz / "datos" / "generados"
        informes, exportes = raiz / "informes", raiz / "exportes"
        # En la raíz: los leen otros proyectos.
        self.paises = raiz / "paises.csv"
        self.codigos_iso = raiz / "codigos_iso.csv"
        self.priorizacion = raiz / "priorizacion.csv"
        self.vista = raiz / "vista.html"
        self.readme = raiz / "README.md"
        # Estáticos.
        self.paises_pos = estaticos / "paises_pos.csv"
        self.niveles_lenguas = estaticos / "niveles_lenguas.csv"
        self.fuentes_sha256 = estaticos / "fuentes.sha256"
        # Generados.
        self.poblacion_larga = generados / "poblacion_larga.csv"
        self.natalidad = generados / "natalidad.csv"
        self.ajuste_america = generados / "ajuste_america.csv"
        self.datos_detalle = generados / "datos_detalle.csv"
        self.banda_nacidos = generados / "poblacion_historica_detalle.csv"
        self.mapa = generados / "mapa_paises.csv"
        # Plantilla, informes y exportes.
        self.plantilla_vista = raiz / "plantillas" / "vista_plantilla.html"
        self.tabla_genealogia = informes / "tabla_genealogia.md"
        self.tabla_pos = informes / "tabla_pos.md"
        self.escenarios = informes / "escenarios.md"
        self.sugerencias = informes / "sugerencias_indices.md"
        self.exporte_json = exportes / "paises.json"
        self.exporte_sql = exportes / "paises.sql"

    def crear_carpetas(self):
        """Crea las carpetas de los archivos que se escriben (las pruebas parten de una vacía)."""
        for ruta in vars(self).values():
            if ruta != self.raiz and ruta.suffix:
                ruta.parent.mkdir(parents=True, exist_ok=True)


RUTAS = Rutas()
