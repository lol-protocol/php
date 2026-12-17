"""Validación de los alias de hex y de las colisiones de nombres entre idiomas."""
import cobertura
from constantes import *  # noqa: F401,F403


def alias_de(anotada):
    """Para cada color CSS, los otros que tienen su mismo hex: [(nombre, tipo)].

    El tipo es 'ortografia' si solo cambia gray por grey (la especificación CSS define las dos
    grafías) y 'mismo_color' si son nombres distintos del mismo color (aqua y cyan, fuchsia y magenta).
    """
    por_hex = {}
    for f in anotada:
        por_hex.setdefault(f["hex"], []).append(f["nombre_ingles"])
    alias = {f["nombre_ingles"]: [] for f in anotada}
    for nombres in por_hex.values():
        for a in nombres:
            for b in nombres:
                if a != b:
                    tipo = "ortografia" if a.replace("grey", "gray") == b.replace("grey", "gray") else "mismo_color"
                    alias[a].append((b, tipo))
    return alias


def validar_colisiones(revisadas, anotada, errores, idiomas=IDIOMAS):
    """Un idioma que llama igual a dos colores de distinto hex tiene que estar en colisiones-revisadas.csv, y esa lista no puede
    guardar casos que ya no existen: así una colisión nueva (o una corregida) no pasa sin que alguien la vea."""
    actuales = {(codigo, nombre.casefold(), "|".join(colores))
                for codigo, casos in cobertura.colisiones_nombres(idiomas, anotada).items() for nombre, colores in casos
                if nombre.strip()}  # un nombre vacío ya lo marca validar_anotada
    listadas = {(f["idioma"], f["nombre"].casefold(), f["colores"]) for f in revisadas}
    if len(listadas) != len(revisadas):
        errores.append("colisiones-revisadas.csv: hay filas repetidas")
    for codigo, nombre, colores in sorted(actuales - listadas):
        errores.append(f"colisión nueva sin revisar: en {codigo}, «{nombre}» nombra a {colores.replace('|', ', ')} (añádela a colisiones-revisadas.csv si es correcta)")
    for codigo, nombre, colores in sorted(listadas - actuales):
        errores.append(f"colisiones-revisadas.csv: ya no existe el caso {codigo} «{nombre}» ({colores.replace('|', ', ')}); quítalo")


def validar_alias(anotada, traducidos, errores, alias=None):
    """Dos colores con el mismo hex (aqua y cyan, gray y grey) dicen lo mismo: los dos significados, en español y en cada idioma."""
    significados = {(f["idioma"], f["nombre_ingles"]): (f["significado_psicologico"], f["significado_mistico"]) for f in traducidos}
    for nombre, otros in (alias_de(anotada) if alias is None else alias).items():
        for otro, _ in otros:
            if nombre >= otro:  # cada par una vez
                continue
            propio = next(f for f in anotada if f["nombre_ingles"] == nombre)
            ajeno = next(f for f in anotada if f["nombre_ingles"] == otro)
            if (propio["significado_psicologico"], propio["significado_mistico"]) != (ajeno["significado_psicologico"], ajeno["significado_mistico"]):
                errores.append(f"colores.csv: {nombre} y {otro} tienen el mismo hex y deben tener los mismos significados en español")
            distintos = sorted(i for (i, n), par in significados.items() if n == nombre and par != significados.get((i, otro)))
            if distintos:
                errores.append(f"significados-idiomas.csv: {nombre} y {otro} tienen el mismo hex y deben tener los mismos significados; difieren en {', '.join(distintos)}")


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
