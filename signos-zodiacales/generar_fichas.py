"""Fichas por idioma."""
import zodiaco
from generar_constantes import DERECHA_A_IZQUIERDA, GRUPOS, IDIOMAS
from generar_exportar import publicos
from generar_fichas_base import anios, decanatos, rasgos, texto_de_revision
from generar_fichas_secciones import seccion_de_arboles, seccion_de_espiritus, seccion_de_numerologia


def ficha_de(datos, codigo):
    terminos = datos["terminos"]
    lineas = [
        f"# {IDIOMAS[codigo]} (`{codigo}`)",
        "",
        "> Generado por `generar.py` desde `datos/signos.json`. No editar a mano.",
        "",
        f"> {texto_de_revision(datos['revision'][codigo])}",
        "",
    ]
    rtl = codigo in DERECHA_A_IZQUIERDA
    if rtl:
        # La línea en blanco después del <div> hace que GitHub siga leyendo Markdown adentro.
        lineas += [f'<div dir="rtl" lang="{codigo}">', ""]
    for tipo, clave in GRUPOS.items():
        lineas += [f"## {terminos[clave][codigo]}", ""]
        for s in zodiaco._signos_de(tipo, datos):
            if tipo == "occidental":
                simbolo, fechas = f"{s['simbolo']} ", decanatos(s, datos, codigo)
            else:
                simbolo, fechas = "", anios(s, datos, codigo)
            lineas += [f"### {simbolo}{s['nombres'][codigo]}", "", f"*{rasgos(s, terminos, codigo)}*", "", fechas, ""]
            lineas += [s["descripciones"][codigo], "", s["descripciones_largas"][codigo], ""]
    lineas += seccion_de_espiritus(codigo)
    lineas += seccion_de_arboles(codigo)
    lineas += seccion_de_numerologia(codigo)
    if rtl:
        lineas += ["</div>", ""]
    return "\n".join(lineas)


def indice_de(datos):
    lineas = [
        "# Fichas por idioma",
        "",
        "> Generado por `generar.py` desde `datos/signos.json`. No editar a mano.",
        "",
        f"Versión de los datos: {datos['version']}. La columna «Revisión» sale de `revision` en `datos/signos.json`.",
        "",
        "| Idioma | Código | Ficha | Revisión |",
        "| --- | --- | --- | --- |",
    ]
    for codigo, nombre in IDIOMAS.items():
        estado = datos["revision"][codigo]
        revision = f"Revisada por {estado['por']} ({estado['fecha']})" if estado["estado"] == "revisado" else "Sin revisar"
        lineas.append(f"| {nombre} | `{codigo}` | [{codigo}.md]({codigo}.md) | {revision} |")
    lineas.append("")
    return "\n".join(lineas)


__all__ = publicos(globals())
