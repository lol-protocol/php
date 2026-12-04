"""El bloque «Resumen» del README: las cifras que cambian con los datos."""
from collections import Counter
from comun import (
    CALIDADES, CAUSAS_DELICADAS, CONFIANZAS, DATOS, ESTADOS, GRUPOS_CAUSA, HERENCIAS, IDIOMAS, INICIOS, POR_IDIOMA, RAIZ,
    RE_FECHA, RESULTADOS_REVISION, cie10_compacto, escritura_coherente, huella,
    RE_CIE10, RE_ID, RE_MONDO, RE_PAIS, REGIONES, SEXOS, leer_csv,
)
from revisiones_md import estado_de_revision


INICIO_RESUMEN = "<!-- resumen: lo escribe generar_tabla.py; no editar a mano -->"


FIN_RESUMEN = "<!-- fin del resumen -->"


def resumen(datos):
    hist = datos["causas_historicas"]
    por_conf = Counter(f["confianza"] for f in hist)
    estados = Counter(f["estado"] for tabla in ("causas_historicas", "epidemias", "hereditarias", "hitos_registro",
                                                 "londres_muertes", "inglaterra_tasas", "esperanza_vida") for f in datos[tabla])
    sin_terminos = sorted(set(IDIOMAS) - {f["idioma"] for f in hist})
    usadas = {f["causa_id"] for f in hist}
    sin_uso = sorted(c["id"] for c in datos["causas_modernas"] if c["id"] not in usadas)
    ev = datos["esperanza_vida"]
    return "\n".join([
        INICIO_RESUMEN,
        f"- **Causas modernas:** {len(datos['causas_modernas'])}; **términos históricos:** {len(hist)} en "
        f"{len({f['idioma'] for f in hist})} de {len(IDIOMAS)} idiomas "
        f"(confianza alta: {por_conf['alta']}, media: {por_conf['media']}, baja: {por_conf['baja']}).",
        f"- **Términos revisados por una persona:** {sum(c['revisado'] for c in estado_de_revision(datos)[0].values())} de {len(hist)} (no se prevé revisión).",
        f"- **Idiomas sin términos:** {', '.join(sin_terminos) if sin_terminos else 'ninguno'}.",
        f"- **Causas modernas sin ningún término histórico:** {', '.join(sin_uso) if sin_uso else 'ninguna'}.",
        f"- **Epidemias:** {len(datos['epidemias'])} ({sum(f['estado'] == 'verificado' for f in datos['epidemias'])} verificadas). "
        f"**Enfermedades hereditarias:** {len(datos['hereditarias'])}. "
        f"**Hitos de registro civil:** {len(datos['hitos_registro'])}. "
        f"**Países:** {len(datos['paises'])}.",
        f"- **Muertes en Londres:** {len(datos['londres_muertes'])} años"
        + (f" ({datos['londres_muertes'][0]['anio']}-{datos['londres_muertes'][-1]['anio']})." if datos["londres_muertes"] else "."),
        f"- **Tasas de Inglaterra y Gales:** {len(datos['inglaterra_tasas'])} registros"
        + (f" ({datos['inglaterra_tasas'][0]['anio']}-{datos['inglaterra_tasas'][-1]['anio']})." if datos["inglaterra_tasas"] else "."),
        f"- **Esperanza de vida:** {len(ev)} filas"
        + (f" ({len({f['codigo'] for f in ev})} países o regiones)." if ev else " (todavía sin datos)."),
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


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
