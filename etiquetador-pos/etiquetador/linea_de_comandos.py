"""Lo que comparten los scripts de línea de comandos: `--idioma`, y guardar o comprobar un informe."""
import sys

from .idiomas import IDIOMAS, PREDETERMINADO


def agregar_idioma(ap):
    ap.add_argument("--idioma", default=PREDETERMINADO, choices=sorted(IDIOMAS),
                    help=f"código ISO 639-3 ({PREDETERMINADO} por omisión)")


def agregar_informe(ap):
    """`--escribir` y `--comprobar`: o uno o el otro. Sin ninguno, el informe se imprime."""
    grupo = ap.add_mutually_exclusive_group()
    grupo.add_argument("--escribir", action="store_true", help="guarda el informe")
    grupo.add_argument("--comprobar", action="store_true", help="falla si el informe guardado no está al día")


def entregar_informe(ruta, texto, args, orden):
    """Guarda, comprueba o imprime el informe según `args`; devuelve el código de salida.

    `orden` es la que lo pone al día, para el mensaje de error.
    """
    if args.escribir:
        ruta.write_text(texto, encoding="utf-8")
        print(f"Escrito {ruta.name}.")
    elif args.comprobar:
        if not ruta.is_file() or ruta.read_text(encoding="utf-8") != texto:
            print(f"ERROR: {ruta.name} no está al día; corre {orden}", file=sys.stderr)
            return 1
        print(f"{ruta.name} al día.")
    else:
        print(texto, end="")
    return 0
