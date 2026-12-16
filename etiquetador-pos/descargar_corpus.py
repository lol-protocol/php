#!/usr/bin/env python3
"""Baja el corpus de entrenamiento y prueba (UD_Spanish-AnCora, fijado por versión) y comprueba su SHA-256.

Uso (desde esta carpeta):

    python3 descargar_corpus.py --destino /tmp/ancora
    python3 descargar_corpus.py --destino /tmp/ancora --escribir-manifiesto   # solo al cambiar de versión

El corpus no se guarda en el repositorio: pesa 53 MB. Se baja con git (github.com) en la
etiqueta VERSION y cada archivo se compara con fuentes.sha256; si alguno no coincide, el
script sale con 1. Licencia del corpus: CC BY 4.0 (ver README.md, «Corpus y licencia»).

Solo biblioteca estándar y git.
"""
import argparse
import hashlib
import subprocess
import sys
from pathlib import Path

REPOSITORIO = "https://github.com/UniversalDependencies/UD_Spanish-AnCora"
VERSION = "r2.19"
COMMIT = "bdb41b5f95db8e0a64217fcb8d15cd3ad38c34db"
ARCHIVOS = ("es_ancora-ud-train.conllu", "es_ancora-ud-dev.conllu", "es_ancora-ud-test.conllu")
MANIFIESTO = Path(__file__).resolve().parent / "fuentes.sha256"


def sha256(ruta):
    h = hashlib.sha256()
    with Path(ruta).open("rb") as f:
        for bloque in iter(lambda: f.read(1 << 20), b""):
            h.update(bloque)
    return h.hexdigest()


def esperados(manifiesto=MANIFIESTO):
    salida = {}
    for linea in Path(manifiesto).read_text(encoding="utf-8").splitlines():
        if linea.strip() and not linea.startswith("#"):
            suma, nombre = linea.split()
            salida[nombre] = suma
    return salida


def comprobar(destino, manifiesto=MANIFIESTO):
    """Lista de errores (vacía si los tres archivos están y coinciden)."""
    errores = []
    for nombre, suma in esperados(manifiesto).items():
        ruta = Path(destino) / nombre
        if not ruta.is_file():
            errores.append(f"falta {ruta}")
        elif sha256(ruta) != suma:
            errores.append(f"{nombre}: el SHA-256 no coincide con fuentes.sha256")
    return errores


def bajar(destino):
    destino = Path(destino)
    if (destino / ARCHIVOS[0]).is_file():
        return
    destino.parent.mkdir(parents=True, exist_ok=True)
    subprocess.run(
        ["git", "clone", "--quiet", "--depth", "1", "--branch", VERSION, REPOSITORIO, str(destino)],
        check=True,
    )
    commit = subprocess.run(
        ["git", "-C", str(destino), "rev-parse", "HEAD"], check=True, capture_output=True, text=True
    ).stdout.strip()
    if commit != COMMIT:
        sys.exit(f"La etiqueta {VERSION} apunta a {commit}, no a {COMMIT}: revisa la versión antes de seguir.")


def main(argv=None):
    ap = argparse.ArgumentParser(description=__doc__.split("\n")[0])
    ap.add_argument("--destino", required=True, help="carpeta donde queda el corpus")
    ap.add_argument("--escribir-manifiesto", action="store_true", help="reescribe fuentes.sha256 con lo bajado")
    args = ap.parse_args(argv)
    bajar(args.destino)
    if args.escribir_manifiesto:
        cabecera = [l for l in MANIFIESTO.read_text(encoding="utf-8").splitlines() if l.startswith("#")]
        cuerpo = [f"{sha256(Path(args.destino) / n)}  {n}" for n in sorted(ARCHIVOS)]
        MANIFIESTO.write_text("\n".join(cabecera + cuerpo) + "\n", encoding="utf-8")
        print(f"fuentes.sha256 reescrito con {VERSION}")
        return 0
    errores = comprobar(args.destino)
    for e in errores:
        print("ERROR:", e, file=sys.stderr)
    if not errores:
        print(f"Corpus {VERSION} en {args.destino}: los {len(ARCHIVOS)} archivos coinciden con fuentes.sha256.")
    return 1 if errores else 0


if __name__ == "__main__":
    sys.exit(main())
