"""Los textos de las dos tablas en Markdown: título, nota de origen y encabezados."""
from listado.tablas.formato import tabla_md


def tabla_genealogia(anios, filas):
    return tabla_md(
        "Listado de países: genealogía",
        "Generado por `generar_tabla.py` desde `paises.csv`. No editar a mano. Población "
        f"{anios['poblacion_millones']} de Our World in Data; PIB nominal del Banco Mundial; PIB PPA "
        f"(Banco Mundial), IDH {anios['idh']} (PNUD), libertad (Freedom House {anios['libertad_fh']}), "
        f"democracia (EIU {anios['democracia_eiu']}) vía Gapminder y corrupción (Transparencia "
        f"Internacional {anios['corrupcion_cpi']}) vía Our World in Data. El año de cada dato está en `datos_detalle.csv`. "
        "Ver `README.md`, «Estado de los datos».",
        ["País", "Tipo", "Región", f"Población {anios['poblacion_millones']} (M)", "Nacidos en la historia (M)",
         f"IDH {anios['idh']}", f"PIB pc nominal {anios['pib_per_capita_usd']} (USD)",
         f"PIB pc PPA {anios['pib_per_capita_ppa_usd']} ($ int. 2021)",
         "Internet (% pob.)", "Emigrantes (% pob.)", "Libertad (Freedom House)",
         "Democracia (EIU, 0–100)", "Corrupción (CPI, 100 = limpio)", "Genealogía (IG)",
         "Operabilidad (IO)", "Prioridad", "Excluido", "Comentarios"],
        filas)


def tabla_pos(filas):
    return tabla_md(
        "Listado de países: etiquetador POS",
        "Generado por `generar_tabla.py` desde `paises.csv` y `paises_pos.csv`. No editar a mano. "
        "Alfabetización de la UNESCO e internet del Banco Mundial, vía Gapminder (último dato de cada "
        "país). IP sale de las palabras anotadas de cada lengua (Universal Dependencies y MasakhaPOS); "
        "el texto web, de Common Crawl. IL es juicio propio con topes por alfabetización. Ver "
        "`README.md`, «Etiquetador POS».",
        ["País", "Idiomas (local primero)", "Tipo", "Alfabetización adultos (%)", "Internet (% pob.)",
         "Lectura (IL)", "IP (mejor lengua)", "IP local", "Palabras anotadas (lengua local)",
         "Texto web (% páginas, lengua local)", "Prioridad (IL × IP local)", "Excluido", "Comentarios"],
        filas)
