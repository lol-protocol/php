"""El proyecto reducido de las pruebas: copia de los CSV, rutas apuntando a una carpeta temporal y correr main() ahí."""
from .carga import *  # noqa: F401,F403

# Lo que se copia al proyecto reducido, como rutas dentro de la carpeta del proyecto (nombres-completos.csv va aparte, reducido).
ARCHIVOS_DE_ENTRADA = [Path("datos") / n for n in ("colores.csv", "significados-idiomas.csv", "lexico-basico.csv", "evidencia.csv",
                                                  "significados-culturales.csv", "categorias.csv", "referencias.csv",
                                                  "revisiones.csv", "colisiones-revisadas.csv")] + [
    Path("plantillas") / "visor-plantilla.html", Path("CHANGELOG.md"), Path("README.md")]
# Las rutas de generar-tabla.py tal como son al cargarlo (antes de que una prueba las cambie).
RUTAS_REALES = {n: v for n, v in vars(gt).items() if n.isupper() and isinstance(v, Path)}
# Dónde vive cada archivo dentro de la carpeta del proyecto (la primera parte de su ruta).
UBICACIONES = {**{n: "datos" for n in ("colores.csv", "significados-idiomas.csv", "significados-culturales.csv", "lexico-basico.csv",
                                       "evidencia.csv", "categorias.csv", "referencias.csv", "revisiones.csv",
                                       "colisiones-revisadas.csv", "nombres-completos.csv")},
               **{n: "generado" for n in ("ambiguedad.md", "auditoria-nombres.md", "categorias.md", "cobertura.md", "referencias.md",
                                          "revisiones.md", "colores-por-idioma.md", "por-idioma")},
               "visor-plantilla.html": "plantillas"}


def ubicar(ruta):
    """La ruta de un archivo (str o Path, como `por-idioma/ja.md`) dentro de la carpeta del proyecto, con su carpeta de arriba."""
    ruta = Path(ruta)
    return Path(UBICACIONES[ruta.parts[0]]) / ruta if ruta.parts[0] in UBICACIONES else ruta


BASE = {}  # la carpeta temporal con el proyecto reducido ya generado



def preparar_base():
    """Además de los CSV, genera una sola vez el proyecto reducido en una carpeta temporal (la usan las pruebas de main())."""
    preparar()
    if BASE:
        return
    BASE["temporal"] = tempfile.TemporaryDirectory()
    atexit.register(BASE["temporal"].cleanup)
    BASE["carpeta"] = Path(BASE["temporal"].name)
    preparar_proyecto_reducido(BASE["carpeta"])
    codigo, salida, error = ejecutar(BASE["carpeta"])
    if codigo != 0:
        raise RuntimeError(f"no se pudo generar el proyecto reducido: {salida}{error}")


def preparar_proyecto_reducido(carpeta):
    """Copia los CSV y el README, con nombres-completos.csv reducido a los conceptos del léxico y una de cada 150 filas."""
    for ruta in ARCHIVOS_DE_ENTRADA:
        (carpeta / ruta).parent.mkdir(parents=True, exist_ok=True)
        shutil.copy(AQUI / ruta, carpeta / ruta)
    conceptos = set(gt.CONCEPTOS)
    elegidas = [f for n, f in enumerate(REAL["completa"]) if f["nombre_ingles"].lower() in conceptos or n % 150 == 0]
    escribir_csv(carpeta / "datos" / "nombres-completos.csv", gt.COLUMNAS_FUENTE_COMPLETA, elegidas)


def rutas_para(carpeta):
    """Las rutas de archivos de generar-tabla.py, apuntando a `carpeta` (la misma estructura que el proyecto real)."""
    return {nombre: carpeta / ruta.relative_to(AQUI) for nombre, ruta in RUTAS_REALES.items()}


def ejecutar(carpeta, *argumentos):
    """Corre main() de generar-tabla.py contra `carpeta`. Devuelve (código de salida, stdout, stderr)."""
    rutas = rutas_para(carpeta)
    salida, error = io.StringIO(), io.StringIO()
    with mock.patch.multiple(gt, **rutas), mock.patch.object(sys, "argv", ["generar-tabla.py", *argumentos]), \
            contextlib.redirect_stdout(salida), contextlib.redirect_stderr(error):
        try:
            codigo = gt.main()
        except SystemExit as salida_anticipada:  # sys.exit("texto") sale con 1 y escribe el texto en stderr
            if isinstance(salida_anticipada.code, str):
                print(salida_anticipada.code, file=error)
                codigo = 1
            else:
                codigo = salida_anticipada.code
    return codigo, salida.getvalue(), error.getvalue()
