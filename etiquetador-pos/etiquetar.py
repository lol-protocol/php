#!/usr/bin/env python3
"""Etiqueta texto: cada palabra con su categoría UPOS (en español, salvo que se pida otro idioma).

Uso (desde esta carpeta):

    python3 etiquetar.py "Del cielo azul cayó una rosa."
    python3 etiquetar.py --idioma eng "The sky turned pink."   # spa, eng, fra, por o deu (ver idiomas.md)
    echo "Me gusta el rosa." | python3 etiquetar.py
    python3 etiquetar.py --formato json "texto"      # tokens con posición y palabras
    python3 etiquetar.py --formato conllu < texto.txt
    python3 etiquetar.py --sin-lexico "texto"        # sin el léxico de colores

El formato por omisión es una tabla: una palabra por línea con su categoría y de dónde
salió la etiqueta (modelo, diccionario o lexico-colores), y una línea en blanco entre
oraciones.

Solo biblioteca estándar.
"""
import argparse
import json
import sys

from etiquetador.etiquetador import Etiquetador, a_conllu, a_json
from etiquetador.idiomas import IDIOMAS, PREDETERMINADO


def main(argv=None):
    ap = argparse.ArgumentParser(description=__doc__.split("\n")[0])
    ap.add_argument("texto", nargs="*", help="texto a etiquetar (si falta, se lee de la entrada estándar)")
    ap.add_argument("--formato", choices=("tabla", "json", "conllu"), default="tabla")
    ap.add_argument("--sin-lexico", action="store_true", help="no usa el léxico de colores")
    ap.add_argument("--idioma", default=PREDETERMINADO, choices=sorted(IDIOMAS),
                    help="código ISO 639-3 del texto (spa por omisión)")
    args = ap.parse_args(argv)
    texto = " ".join(args.texto) if args.texto else sys.stdin.read()
    et = Etiquetador.cargar(usar_lexico=not args.sin_lexico, idioma=args.idioma)
    oraciones = et.oraciones(texto)
    if args.formato == "json":
        print(json.dumps(a_json(oraciones), ensure_ascii=False, indent=1))
    elif args.formato == "conllu":
        sys.stdout.write(a_conllu(oraciones, texto))
    else:
        bloques = []
        for oracion in oraciones:
            bloques.append("\n".join(f"{p.forma}\t{p.upos}\t{p.origen}" for t in oracion for p in t.palabras))
        print("\n\n".join(bloques))
    return 0


if __name__ == "__main__":
    sys.exit(main())
