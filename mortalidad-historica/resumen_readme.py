"""El bloque «Resumen» del README: las cifras que cambian con los datos."""
from collections import Counter
from comun import IDIOMAS
from revisiones_md import estado_de_revision


INICIO_RESUMEN = "<!-- resumen: lo escribe generar_tabla.py; no editar a mano -->"


FIN_RESUMEN = "<!-- fin del resumen -->"


def _rango(filas):
    """« (1629-1902).» de unas filas con `anio`, o «.» si no hay ninguna."""
    return f" ({filas[0]['anio']}-{filas[-1]['anio']})." if filas else "."


def resumen(datos):
    hist = datos["causas_historicas"]
    por_conf = Counter(fila["confianza"] for fila in hist)
    estados = Counter(fila["estado"] for tabla in ("causas_historicas", "epidemias", "hereditarias", "hitos_registro",
                                                 "londres_muertes", "inglaterra_tasas", "esperanza_vida") for fila in datos[tabla])
    sin_terminos = sorted(set(IDIOMAS) - {fila["idioma"] for fila in hist})
    usadas = {fila["causa_id"] for fila in hist}
    sin_uso = sorted(c["id"] for c in datos["causas_modernas"] if c["id"] not in usadas)
    ev = datos["esperanza_vida"]
    return "\n".join([
        INICIO_RESUMEN,
        f"- **Causas modernas:** {len(datos['causas_modernas'])}; **términos históricos:** {len(hist)} en "
        f"{len({fila['idioma'] for fila in hist})} de {len(IDIOMAS)} idiomas "
        f"(confianza alta: {por_conf['alta']}, media: {por_conf['media']}, baja: {por_conf['baja']}).",
        f"- **Términos revisados por una persona:** {sum(c['revisado'] for c in estado_de_revision(datos)[0].values())} de {len(hist)} (no se prevé revisión).",
        f"- **Idiomas sin términos:** {', '.join(sin_terminos) if sin_terminos else 'ninguno'}.",
        f"- **Causas modernas sin ningún término histórico:** {', '.join(sin_uso) if sin_uso else 'ninguna'}.",
        f"- **Epidemias:** {len(datos['epidemias'])} ({sum(fila['estado'] == 'verificado' for fila in datos['epidemias'])} verificadas). "
        f"**Enfermedades hereditarias:** {len(datos['hereditarias'])}. "
        f"**Hitos de registro civil:** {len(datos['hitos_registro'])}. "
        f"**Países:** {len(datos['paises'])}.",
        f"- **Muertes en Londres:** {len(datos['londres_muertes'])} años"
        + _rango(datos["londres_muertes"]),
        f"- **Tasas de Inglaterra y Gales:** {len(datos['inglaterra_tasas'])} registros"
        + _rango(datos["inglaterra_tasas"]),
        f"- **Esperanza de vida:** {len(ev)} filas"
        + (f" ({len({fila['codigo'] for fila in ev})} países o regiones)." if ev else " (todavía sin datos)."),
        f"- **Filas verificadas contra su fuente:** {estados['verificado']} de {sum(estados.values())}.",
        FIN_RESUMEN,
    ])


def con_resumen(readme, datos):
    """El README con el bloque «Resumen» regenerado; falla si no están las dos marcas."""
    if INICIO_RESUMEN not in readme or FIN_RESUMEN not in readme:
        raise SystemExit("README.md no tiene las marcas del bloque «Resumen»")
    antes, resto = readme.split(INICIO_RESUMEN, 1)
    _, despues = resto.split(FIN_RESUMEN, 1)
    return antes + resumen(datos) + despues
