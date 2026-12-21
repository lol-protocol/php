"""Las tablas de las páginas: la del README, los matices culturales, las referencias y el léxico."""
from constantes import (
    AMBITOS, BASE_MISTICO, BASE_PSICOLOGICO, CONCEPTOS, ORIGEN_IA, RASGOS_FLEXION, TIPOS_REFERENCIA, VERIFICACION,
)
from validadores import hex_de_concepto, ids_de


def etiqueta_base(base, referencias, etiquetas, prefijo):
    """Base de un significado con sus referencias enlazadas a referencias.md."""
    texto = etiquetas[base]
    enlaces = ", ".join(f"[{i}]({prefijo}referencias.md#{i})" for i in ids_de(referencias))
    return f"{texto} ({enlaces})" if enlaces else texto


def tabla_readme(filas, evidencia):
    lineas = [
        "| Inglés | Español | Hex | Significado psicológico | Significado místico | Base psicológica | Base mística |",
        "|---|---|---|---|---|---|---|",
    ]
    for f in filas:
        e = evidencia[f["nombre_ingles"]]
        lineas.append(
            f"| `{f['nombre_ingles']}` | {f['nombre_es']} | `{f['hex']}` "
            f"| {f['significado_psicologico']} | {f['significado_mistico']} "
            f"| {etiqueta_base(e['base_psicologico'], e['referencias_psicologico'], BASE_PSICOLOGICO, 'generado/')} "
            f"| {etiqueta_base(e['base_mistico'], e['referencias_mistico'], BASE_MISTICO, 'generado/')} |"
        )
    return "\n".join(lineas)


def tabla_culturales(codigo, culturales, prefijo="../"):
    """Matices culturales de los ámbitos asociados a un idioma (texto en español)."""
    propios = [f for f in culturales if codigo in AMBITOS[f["ambito"]][1]]
    if not propios:
        return "No hay matices culturales registrados para este idioma. La cobertura es parcial: ver el README."
    ambitos = [AMBITOS[a][0] for a in AMBITOS if codigo in AMBITOS[a][1] and any(f["ambito"] == a for f in propios)]
    lineas = [
        f"Ámbitos asociados a este idioma: {', '.join(ambitos)}. Un idioma no equivale a una cultura, y dentro de cada ámbito "
        "hay variación entre regiones, épocas y generaciones. Los matices están en español y la cobertura es parcial.",
        "",
        "| Color | Ámbito | Matiz | Solidez | Fuentes |",
        "|---|---|---|---|---|",
    ]
    for f in propios:
        enlaces = ", ".join(f"[{i}]({prefijo}referencias.md#{i})" for i in ids_de(f["referencias"]))
        lineas.append(f"| `{f['color']}` | {AMBITOS[f['ambito']][0]} | {f['matiz']} | {f['solidez']} | {enlaces} |")
    return "\n".join(lineas)


def referencias_md(refs):
    partes = [
        "# Referencias",
        "",
        "Generado por `generar-tabla.py` a partir de `referencias.csv`. No editar a mano.",
        "",
        "Fuentes de `evidencia.csv` y `significados-culturales.csv`. La columna *Verificación* dice cuánto se pudo comprobar de cada una:",
        "",
        *[f"- **{nivel}**: {texto}." for nivel, texto in VERIFICACION.items()],
        "",
        "Que una obra figure aquí no significa que respalde cada frase de los significados: indica dónde buscar.",
        "",
    ]
    for r in refs:
        enlace = f" <{r['url']}>" if r["url"] else ""
        partes += [
            f"<a id=\"{r['id']}\"></a>",
            f"**{r['id']}** ({TIPOS_REFERENCIA[r['tipo']]}). {r['cita']}{enlace} Verificación: {r['verificacion']}.",
            "",
        ]
    return "\n".join(partes)


def tabla_lexico(codigo, lexico, anotada, completa):
    """Tabla del léxico básico de un idioma: forma base, flexiones, sinónimos y variantes por concepto."""
    por_concepto = {}
    for f in lexico:
        if f["idioma"] == codigo:
            por_concepto.setdefault(f["concepto"], []).append(f)
    lineas = ["| Concepto | Hex | Forma base | Flexiones | Sinónimos | Variantes |", "|---|---|---|---|---|---|"]
    for concepto in CONCEPTOS:
        filas = por_concepto.get(concepto)
        if not filas:
            continue
        lema = next(f["forma"] + (" (propuesta de IA sin revisar)" if f["rasgos"] == ORIGEN_IA else "")
                    for f in filas if f["tipo"] == "lema")
        flexiones = ", ".join(f"{f['forma']} ({RASGOS_FLEXION[f['rasgos']]})" for f in filas if f["tipo"] == "flexion")

        def con_etiqueta(f):
            return f"{f['forma']} ({f['rasgos']})" if f["rasgos"] else f["forma"]

        sinonimos = ", ".join(con_etiqueta(f) for f in filas if f["tipo"] == "sinonimo")
        variantes = ", ".join(con_etiqueta(f) for f in filas if f["tipo"] == "variante")
        hex_ref = hex_de_concepto(concepto, anotada, completa)
        lineas.append(f"| `{concepto}` | `{hex_ref}` | {lema} | {flexiones} | {sinonimos} | {variantes} |")
    return "\n".join(lineas)


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
