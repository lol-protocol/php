"""El informe revisiones.md y el estado de revisión de cada idioma."""
from collections import Counter
from comun import (
    CALIDADES, CAUSAS_DELICADAS, CONFIANZAS, DATOS, ESTADOS, GRUPOS_CAUSA, HERENCIAS, IDIOMAS, INICIOS, POR_IDIOMA, RAIZ,
    RE_FECHA, RESULTADOS_REVISION, cie10_compacto, escritura_coherente, huella,
    RE_CIE10, RE_ID, RE_MONDO, RE_PAIS, REGIONES, SEXOS, leer_csv,
)


def estado_de_revision(datos):
    """{idioma: contadores} y las listas de «atención» de la revisión del glosario.

    Un término está *revisado* si alguien dijo «correcto» o «corregido» con la huella actual del término; *abierto* si
    alguien dijo «corregir» o «dudoso» con la huella actual; *caducado* si su revisión es de un dato que cambió, y *en
    desacuerdo* si una persona dijo «correcto» y otra «corregir» o «dudoso». Una revisión de un término que ya no
    existe es *huérfana*."""
    actuales = {(f["idioma"], f["termino"].casefold(), f["causa_id"]): huella(f["termino"], f["idioma"], f["causa_id"], f["confianza"])
                for f in datos["causas_historicas"]}
    por_termino = {}
    huerfanas = []
    for r in datos["revisiones"]:
        clave = (r["idioma"], r["termino"].casefold(), r["causa_id"])
        if clave not in actuales:
            huerfanas.append(r)
        else:
            por_termino.setdefault(clave, []).append(r)
    contadores = {idioma: Counter() for idioma in IDIOMAS}
    caducadas, desacuerdos, abiertas = [], [], []
    for clave, actual in actuales.items():
        c = contadores[clave[0]]
        c["total"] += 1
        vigentes = [r for r in por_termino.get(clave, []) if r["huella"] == actual]
        vencidas = [r for r in por_termino.get(clave, []) if r["huella"] != actual]
        buenas = [r for r in vigentes if r["resultado"] in ("correcto", "corregido")]
        dudas = [r for r in vigentes if r["resultado"] in ("corregir", "dudoso")]
        if buenas and dudas:
            desacuerdos.append(clave)
        if buenas and not dudas:
            c["revisado"] += 1
        elif dudas:
            c["abierto"] += 1
            abiertas.extend(dudas)
        elif vencidas:
            c["caducado"] += 1
            caducadas.extend(vencidas)
    return contadores, abiertas, caducadas, desacuerdos, huerfanas


def informe_revisiones(datos):
    """revisiones.md: cuánto del glosario ha revisado una persona, por idioma, y qué requiere atención."""
    contadores, abiertas, caducadas, desacuerdos, huerfanas = estado_de_revision(datos)
    total = sum(c["total"] for c in contadores.values())
    revisados = sum(c["revisado"] for c in contadores.values())
    lineas = [
        "# Revisión del glosario",
        "",
        "<!-- Generado por generar_tabla.py: no lo edites a mano. -->",
        "",
        "Los términos del glosario los escribió un asistente de IA y **ninguna persona los ha revisado** salvo lo que diga"
        " este informe. **No se prevé una revisión por hablantes nativos** (decisión de la persona a cargo, 18 de noviembre"
        " de 2026): el glosario se queda como borrador. `datos/revisiones.csv` es el registro por si alguna vez alguien"
        " quiere revisarlo; cómo hacerlo está en el [README](README.md) («Revisión del glosario»).",
        "",
        f"**{revisados} de {total} términos revisados** ({100 * revisados // total if total else 0} %).",
        "",
        "| Idioma | Términos | Revisados | Con dudas abiertas | Caducados | Sin revisar |",
        "|---|---|---|---|---|---|",
    ]
    for codigo, (nombre, _, _) in IDIOMAS.items():
        c = contadores[codigo]
        sin = c["total"] - c["revisado"] - c["abierto"] - c["caducado"]
        lineas.append(f"| {nombre} (`{codigo}`) | {c['total']} | {c['revisado']} | {c['abierto']} | {c['caducado']} | {sin} |")
    atencion = []
    for r in abiertas[:40]:
        atencion.append(f"- **{r['resultado']}**: «{r['termino']}» ({r['idioma']}, {r['causa_id']}), {r['revisor']}, {r['fecha']}: {r['nota']}")
    for r in caducadas[:40]:
        atencion.append(f"- **caducada**: «{r['termino']}» ({r['idioma']}, {r['causa_id']}) cambió después de la revisión de {r['revisor']} ({r['fecha']}).")
    for idioma, termino, causa in desacuerdos[:40]:
        atencion.append(f"- **desacuerdo**: «{termino}» ({idioma}, {causa}): una persona dijo «correcto» y otra «corregir» o «dudoso».")
    for r in huerfanas[:40]:
        atencion.append(f"- **huérfana**: «{r['termino']}» ({r['idioma']}, {r['causa_id']}) ya no está en el glosario; quita la fila o corrígela.")
    lineas += ["", "## Atención", ""] + (atencion or ["Nada por ahora."])
    return "\n".join(lineas) + "\n"


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
