"""Las columnas de cada CSV y las reglas de sus valores (escalas, rangos, umbrales de exclusión)."""
from listado.sugerencias.modelos import PUNTAJE_LIBERTAD

COLUMNAS_PRIORIZACION = [
    "codigo", "pais", "tipo", "region",
    "indice_genealogia", "indice_operabilidad", "prioridad_genealogia", "excluido_genealogia",
    "motivo_exclusion_genealogia",
    "indice_lectura", "indice_pos_local", "prioridad_pos", "excluido_pos", "motivo_exclusion_pos",
]

COLUMNAS_PAISES = [
    "codigo", "pais", "tipo", "region", "poblacion_millones",
    "poblacion_historica_acumulada", "idh", "pib_per_capita_usd", "pib_per_capita_ppa_usd",
    "alfabetizacion_adultos", "usuarios_internet", "emigrantes_pct", "libertad_fh", "democracia_eiu",
    "corrupcion_cpi", "indice_genealogia", "indice_operabilidad", "comentarios",
]

COLUMNAS_POS = ["codigo", "idioma_principal", "indice_lectura", "indice_pos", "indice_pos_local",
                "comentarios_pos"]

COLUMNAS_NIVELES = ["lengua", "codigos", "palabras_anotadas", "treebanks_ud", "paginas_web_pct", "nivel"]

TIPOS = ("estado", "territorio", "entidad disputada")

# Columnas numéricas de paises.csv, con la clave corta que usa el JavaScript de la vista.
NUMERICAS_PAISES = {
    "poblacion_millones": "pob", "poblacion_historica_acumulada": "nac", "idh": "idh", "pib_per_capita_usd": "pib",
    "pib_per_capita_ppa_usd": "ppa", "alfabetizacion_adultos": "alf", "usuarios_internet": "net",
    "emigrantes_pct": "emi", "democracia_eiu": "eiu", "corrupcion_cpi": "cpi"}

ESCALA = {"1", "2", "3", "4", "5"}  # los valores de los índices IG, IO, IL, IP e IP local

REGIONES = {"África", "América", "Asia", "Europa", "Oceanía"}
LIBERTADES = {"", *PUNTAJE_LIBERTAD}  # vacía si no hay dato

RANGOS = {"idh": (0, 1), "alfabetizacion_adultos": (0, 100), "usuarios_internet": (0, 100),
          "emigrantes_pct": (0, 100), "democracia_eiu": (0, 100), "corrupcion_cpi": (0, 100)}

ESCALAS_PAISES = ["indice_genealogia", "indice_operabilidad"]

ESCALAS_POS = ["indice_lectura", "indice_pos", "indice_pos_local"]

UMBRAL_GENEALOGIA = 1  # IO <= 1: inviable para operar

UMBRAL_POS = 1  # IP local <= 1: la lengua local no tiene recursos; excluye solo si además IO <= 1
