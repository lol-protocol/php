"""Las tablas de las páginas: la del README, los matices culturales, las referencias y el léxico."""
from constantes import (
    AMBITOS, BASE_MISTICO, BASE_PSICOLOGICO, CONCEPTOS, ORIGEN_IA, RASGOS_FLEXION, TIPOS_REFERENCIA, VERIFICACION,
)
from validadores import hex_de_concepto, ids_de
from md import exportables, tabla_md


def etiqueta_base(base, referencias, etiquetas, prefijo):
    """Base de un significado con sus referencias enlazadas a referencias.md."""
    texto = etiquetas[base]
    enlaces = ", ".join(f"[{i}]({prefijo}referencias.md#{i})" for i in ids_de(referencias))
    return f"{texto} ({enlaces})" if enlaces else texto


def bases_de(e, prefijo):
    """Las dos celdas de base (psicológica y mística) de un color, con sus referencias enlazadas."""
    return [etiqueta_base(e["base_psicologico"], e["referencias_psicologico"], BASE_PSICOLOGICO, prefijo),
            etiqueta_base(e["base_mistico"], e["referencias_mistico"], BASE_MISTICO, prefijo)]


def tabla_readme(filas, evidencia):
    cabecera = ["Inglés", "Español", "Hex", "Significado psicológico", "Significado místico", "Base psicológica", "Base mística"]
    filas_md = [[f"`{f['nombre_ingles']}`", f["nombre_es"], f"`{f['hex']}`", f["significado_psicologico"], f["significado_mistico"],
                 *bases_de(evidencia[f["nombre_ingles"]], "generado/")] for f in filas]
    return "\n".join(tabla_md(cabecera, filas_md))


def tabla_culturales(codigo, culturales, prefijo="../"):
    """Matices culturales de los ámbitos asociados a un idioma (texto en español)."""
    propios = [f for f in culturales if codigo in AMBITOS[f["ambito"]][1]]
    if not propios:
        return "No hay matices culturales registrados para este idioma. La cobertura es parcial: ver el README."
    ambitos = [AMBITOS[a][0] for a in AMBITOS if codigo in AMBITOS[a][1] and any(f["ambito"] == a for f in propios)]
    filas = [[f"`{f['color']}`", AMBITOS[f["ambito"]][0], f["matiz"], f["solidez"],
              ", ".join(f"[{i}]({prefijo}referencias.md#{i})" for i in ids_de(f["referencias"]))] for f in propios]
    return "\n".join([
        f"Ámbitos asociados a este idioma: {', '.join(ambitos)}. Un idioma no equivale a una cultura, y dentro de cada ámbito "
        "hay variación entre regiones, épocas y generaciones. Los matices están en español y la cobertura es parcial.",
        "", *tabla_md(["Color", "Ámbito", "Matiz", "Solidez", "Fuentes"], filas)])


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
    lineas = []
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
        lineas.append([f"`{concepto}`", f"`{hex_ref}`", lema, flexiones, sinonimos, variantes])
    return "\n".join(tabla_md(["Concepto", "Hex", "Forma base", "Flexiones", "Sinónimos", "Variantes"], lineas))


__all__ = exportables(globals(), __name__)  # lo definido aquí, no lo importado
