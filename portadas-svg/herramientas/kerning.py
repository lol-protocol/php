#!/usr/bin/env python3
"""Calcula el kerning (el ajuste entre pares de letras) de las fuentes del proyecto y lo guarda en datos/tablas/kerning.json.gz.

Es una herramienta de desarrollo: el generador en PHP solo lee el resultado. Para cada cara (familia, estilo y peso)
compone con HarfBuzz cada par de caracteres de la misma escritura y guarda, en milésimas de em, lo que el par se aleja
de la suma de los avances sueltos. Solo se guardan los pares que se ajustan al menos MINIMO milésimas. Las escrituras son: latina (con ASCII,
latín extendido y vietnamita), griega y cirílica; cada una se mezcla con la puntuación y las cifras de ASCII, pero
no con las otras (un par latín-griego nunca se junta en una palabra).

Hace falta la fuente completa, no los trozos de `fuentes/woff2/` (un trozo no trae sus pares con las letras de los otros).
Se usan las instancias estáticas de Google Fonts, de un paquete de npm de versión fija:

    pip install -r herramientas/requirements.txt
    npm pack @expo-google-fonts/inter@0.4.2 @expo-google-fonts/source-serif-4@0.4.2
    # cada .tgz se extrae en una carpeta con su nombre: for f in *.tgz; do d=${f%.tgz}; mkdir $d; tar xzf $f -C $d; done
    python3 herramientas/kerning.py carpeta/con/los/dos/paquetes             # escribe datos/tablas/kerning.json.gz
    python3 herramientas/kerning.py carpeta/con/los/dos/paquetes --comprobar  # falla si no está al día

Solo se calculan las letras que las fuentes del proyecto tienen (datos/tablas/anchos.json). Las ligaduras (fi, fl) se dejan
fuera a propósito: con `letter-spacing` los navegadores las desactivan, y el generador mide letra a letra.
"""

import gzip
import json
import sys
from pathlib import Path

from pares_de_kerning import comprimir, escritura, pares
from comun import RAIZ, TABLAS, UNIDADES, anchos
from fontTools.ttLib import TTFont

# familia -> estilo -> peso -> (paquete, archivo) dentro de la carpeta de los paquetes de npm
ORIGEN = {
    "serif": {
        "normal": {400: ("expo-google-fonts-source-serif-4-0.4.2", "400Regular/SourceSerif4_400Regular.ttf")},
        "italic": {400: ("expo-google-fonts-source-serif-4-0.4.2", "400Regular_Italic/SourceSerif4_400Regular_Italic.ttf")},
    },
    "sans": {
        "normal": {
            400: ("expo-google-fonts-inter-0.4.2", "400Regular/Inter_400Regular.ttf"),
            700: ("expo-google-fonts-inter-0.4.2", "700Bold/Inter_700Bold.ttf"),
        },
    },
}


def codigos_del_proyecto(familia: str, estilo: str, peso: int) -> list[int]:
    """Las letras que tiene la cara en datos/tablas/anchos.json, sin espacios ni controles."""
    datos = anchos()
    cara = datos["caras"][familia][estilo][str(peso)]["anchos"]
    return sorted(c for c in map(int, cara) if c > 0x20 and not chr(c).isspace())


def calcular(origen: Path) -> dict:
    caras: dict = {}
    for familia, estilos in ORIGEN.items():
        for estilo, pesos in estilos.items():
            for peso, (paquete, archivo) in pesos.items():
                ruta = origen / paquete / "package" / archivo
                if not ruta.is_file():
                    raise SystemExit(f"falta {ruta}: ver el modo de uso al principio de este archivo")
                codigos = codigos_del_proyecto(familia, estilo, peso)
                caras.setdefault(familia, {}).setdefault(estilo, {})[str(peso)] = comprimir(pares(ruta, codigos), [c for c in codigos if c in TTFont(ruta).getBestCmap()])
    return {"unidades": UNIDADES, "caras": caras}


def main(argumentos: list[str]) -> int:
    carpetas = [a for a in argumentos if not a.startswith("--")]
    if len(carpetas) != 1:
        print(__doc__, file=sys.stderr)
        return 2
    datos = calcular(Path(carpetas[0]))
    texto = (json.dumps(datos, ensure_ascii=False, separators=(",", ":"), sort_keys=True) + "\n").encode("utf-8")
    destino = TABLAS / "kerning.json.gz"
    comprimido = gzip.compress(texto, compresslevel=9, mtime=0)
    if "--comprobar" in argumentos:
        if not destino.is_file() or gzip.decompress(destino.read_bytes()) != texto:
            print("datos/tablas/kerning.json.gz no está al día: python3 herramientas/kerning.py carpeta", file=sys.stderr)
            return 1
        return 0
    destino.write_bytes(comprimido)
    total = sum(len(p["pares"]) for e in datos["caras"].values() for s in e.values() for p in s.values())
    print(f"{destino.relative_to(RAIZ)}: {total} pares, {len(comprimido)} bytes")
    return 0


if __name__ == "__main__":
    sys.exit(main(sys.argv[1:]))
