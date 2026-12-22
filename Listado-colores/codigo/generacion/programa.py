"""El programa de generar-tabla.py: lee y valida los CSV, y los regenera o comprueba que los generados están al día."""
import sys
import exportes
import revision
from cercania import calcular_cercanias
from constantes import IDIOMAS
from construccion import archivos_generados, construir_datos, patron_del_readme, resumen_de
from escritura import comprobar_o_escribir
from lectura import leer_todos
from peticiones import construir_a_peticion
from validar_todo import salir_si_hay_errores, validar_todo


def _fallos_de_sqlite(datos):
    """Los fallos de la base SQLite contra los CSV, ya como mensaje para stderr (vacío si coincide)."""
    fallos = exportes.comprobar_sqlite(datos)
    return "La base SQLite no coincide con los CSV: " + "; ".join(fallos) if fallos else ""


def _avisar_de_revisiones(leidos, huellas):
    """Solo avisa: una revisión huérfana no rompe la generación, pero tampoco debe pasar callada."""
    aviso = revision.aviso(revision.situacion(leidos["revisiones"], huellas)[0])
    if aviso:
        print(aviso, file=sys.stderr)


def _sobrantes(rutas, generados):
    """Los archivos de las carpetas generadas por idioma y de exportes que ya no corresponden a nada."""
    carpetas = (rutas["DIR_IDIOMAS"], rutas["DIR_EXPORTES"])
    return sorted(p for c in carpetas if c.exists() for p in c.rglob("*") if p.is_file() and p not in generados)


def _construir(rutas):
    """Lee y valida todo. Devuelve (leidos, datos, alias, revisable, version, texto del README)."""
    leidos = leer_todos(rutas)
    changelog = rutas["CHANGELOG"]
    errores, alias, revisable, version = validar_todo(leidos, changelog.read_text(encoding="utf-8") if changelog.exists() else None)
    salir_si_hay_errores(errores)
    texto_readme = rutas["README"].read_text(encoding="utf-8")
    patron_del_readme(texto_readme)  # sale con error si faltan los marcadores, también antes de las opciones a petición
    cercanias = calcular_cercanias(leidos["completa"], leidos["anotada"])
    datos = construir_datos(*(leidos[c] for c in ("anotada", "completa", "traducidos", "lexico", "referencias", "evidencia",
                                                  "culturales", "gramaticales")), alias, cercanias)
    return leidos, datos, alias, revisable, version, texto_readme


def ejecutar(rutas, argv):
    """Corre el programa con las `rutas` (nombre -> Path) y los `argv` dados. Devuelve el código de salida."""
    leidos, datos, alias, revisable, version, texto_readme = _construir(rutas)
    codigo = construir_a_peticion(datos, rutas["VISOR_PLANTILLA"])
    if codigo is not None:
        return codigo
    huellas = revision.huellas(datos)
    generados = archivos_generados(rutas, leidos, datos, revisable, huellas, version, texto_readme)
    resumen, comprobar = resumen_de(leidos), "--comprobar" in argv
    if comprobar and (fallo := _fallos_de_sqlite(datos)):
        print(fallo, file=sys.stderr)
        return 1
    _avisar_de_revisiones(leidos, huellas)
    desfasados = comprobar_o_escribir(rutas["CARPETA"], generados.items(), comprobar, _sobrantes(rutas, generados))
    if not comprobar:
        print(f"Generados README.md, nombres-completos.csv, colores-por-idioma.md y {len(IDIOMAS)} páginas en por-idioma/: {resumen}.")
    elif desfasados:
        print(f"No coinciden con los CSV: {', '.join(desfasados)}. Ejecuta python3 generar-tabla.py", file=sys.stderr)
        return 1
    else:
        print(f"OK: {resumen}; archivos generados al día.")
    return 0
