#!/usr/bin/env python3
"""Baja el corpus de entrenamiento y prueba de un idioma (fijado por versión) y comprueba su SHA-256.

Uso (desde esta carpeta):

    python3 descargar_corpus.py --destino /tmp/ancora                      # español (UD_Spanish-AnCora)
    python3 descargar_corpus.py --idioma eng --destino /tmp/ewt            # otro idioma (ver idiomas.md)
    python3 descargar_corpus.py --destino /tmp/ancora --escribir-manifiesto   # solo al cambiar de versión

El corpus no se guarda en el repositorio: el de español pesa 53 MB. Se baja con git
(github.com) en la versión fijada en etiquetador/idiomas.py y cada archivo se compara con
fuentes.sha256; si alguno no coincide, el script sale con 1. Si el idioma trae otros treebanks
(`extra` en idiomas.py: los de ficción de inglés y portugués), cada uno queda en una subcarpeta
con su nombre (`<destino>/UD_Portuguese-Alienista/`) y se comprueba igual. Licencia de cada corpus: en
idiomas.md (la del español, CC BY 4.0, también en README.md, «Corpus y licencia»).

Solo biblioteca estándar y git.
"""
import argparse
import hashlib
import subprocess
import sys
from pathlib import Path

from etiquetador.idiomas import IDIOMAS, idioma as buscar_idioma
from etiquetador.linea_de_comandos import agregar_idioma

# Los del español, que es el idioma por omisión.
REPOSITORIO = IDIOMAS["spa"].repositorio
VERSION = IDIOMAS["spa"].version
COMMIT = IDIOMAS["spa"].commit
ARCHIVOS = IDIOMAS["spa"].archivos
MANIFIESTO = Path(__file__).resolve().parent / "fuentes.sha256"


def sha256(ruta):
    h = hashlib.sha256()
    with Path(ruta).open("rb") as f:
        for bloque in iter(lambda: f.read(1 << 20), b""):
            h.update(bloque)
    return h.hexdigest()


def esperados(manifiesto=MANIFIESTO, archivos=ARCHIVOS):
    """Dict archivo -> SHA-256 de los `archivos` (por omisión, los del español) que lista el manifiesto.

    Con archivos=None, todos los del manifiesto.
    """
    salida = {}
    for linea in Path(manifiesto).read_text(encoding="utf-8").splitlines():
        if linea.strip() and not linea.startswith("#"):
            suma, nombre = linea.split()
            if archivos is None or nombre in archivos:
                salida[nombre] = suma
    return salida


def comprobar(destino, manifiesto=MANIFIESTO, archivos=ARCHIVOS):
    """Lista de errores (vacía si los tres archivos del idioma están y coinciden)."""
    errores = []
    lista = esperados(manifiesto, archivos)
    for nombre in archivos or ():
        if nombre not in lista:
            errores.append(f"{nombre}: no está en fuentes.sha256")
    for nombre, suma in lista.items():
        ruta = Path(destino) / nombre
        if not ruta.is_file():
            errores.append(f"falta {ruta}")
        elif sha256(ruta) != suma:
            errores.append(f"{nombre}: el SHA-256 no coincide con fuentes.sha256")
    return errores


def carpeta_extra(destino, treebank):
    """Dónde queda un treebank extra de un idioma dentro de la carpeta del corpus."""
    return Path(destino) / treebank.corpus


def _fuentes(destino, idioma):
    """[(fuente, carpeta)]: el corpus principal del idioma y cada treebank extra, con dónde queda."""
    return [(idioma, Path(destino))] + [(t, carpeta_extra(destino, t)) for t in idioma.extra]


def _clonar(destino, fuente):
    """Clona `fuente` (Idioma o Treebank) en `destino`, en su versión, y comprueba el commit."""
    destino = Path(destino)
    if (destino / fuente.archivos[0]).is_file():
        return
    destino.parent.mkdir(parents=True, exist_ok=True)
    subprocess.run(
        ["git", "clone", "--quiet", "--depth", "1", "--branch", fuente.version, fuente.repositorio, str(destino)],
        check=True,
    )
    commit = subprocess.run(
        ["git", "-C", str(destino), "rev-parse", "HEAD"], check=True, capture_output=True, text=True
    ).stdout.strip()
    if commit != fuente.commit:
        sys.exit(f"{fuente.corpus}: la etiqueta {fuente.version} apunta a {commit}, no a {fuente.commit}: "
                 "revisa la versión antes de seguir.")


def bajar(destino, idioma=None):
    idioma = idioma or IDIOMAS["spa"]
    for fuente, carpeta in _fuentes(destino, idioma):
        _clonar(carpeta, fuente)


def comprobar_idioma(destino, idioma, manifiesto=MANIFIESTO):
    """Errores del corpus principal del idioma y de sus treebanks extra (vacía si todo coincide)."""
    return [e for fuente, carpeta in _fuentes(destino, idioma) for e in comprobar(carpeta, manifiesto, fuente.archivos)]


def exigir_corpus(destino, idioma):
    """Termina el script si el corpus del idioma, o alguno de sus treebanks extra, no es el fijado."""
    errores = comprobar_idioma(destino, idioma)
    if errores:
        sys.exit("El corpus no es el fijado en fuentes.sha256:\n" + "\n".join(errores))


def escribir_manifiesto(destino, idioma, manifiesto=MANIFIESTO):
    """Reescribe en el manifiesto las líneas del idioma (comentario y sumas); deja las de los demás."""
    lineas = Path(manifiesto).read_text(encoding="utf-8").splitlines() if Path(manifiesto).is_file() else []
    # cada idioma es un bloque: su comentario («# UD_…») y sus sumas; el comentario general va arriba
    general, bloques, actual = [], {}, None
    for linea in lineas:
        if linea.startswith("# UD_"):
            actual = linea[2:].split(",")[0]
            bloques[actual] = [linea]
        elif actual is None:
            general.append(linea)
        elif linea.strip():
            bloques[actual].append(linea)
    for fuente, carpeta in _fuentes(destino, idioma):
        bloques[fuente.corpus] = [
            f"# {fuente.corpus}, versión {fuente.version} (commit {fuente.commit}), {fuente.licencia}."
        ] + [f"{sha256(carpeta / n)}  {n}" for n in sorted(fuente.archivos)]
    orden = [c for i in IDIOMAS.values() for c in [i.corpus] + [t.corpus for t in i.extra] if c in bloques]
    salida = general + [l for corpus in orden for l in bloques[corpus]]
    Path(manifiesto).write_text("\n".join(salida) + "\n", encoding="utf-8")


def main(argv=None):
    ap = argparse.ArgumentParser(description=__doc__.split("\n")[0])
    ap.add_argument("--destino", required=True, help="carpeta donde queda el corpus")
    agregar_idioma(ap)
    ap.add_argument("--escribir-manifiesto", action="store_true", help="reescribe en fuentes.sha256 las líneas del idioma")
    args = ap.parse_args(argv)
    idioma = buscar_idioma(args.idioma)
    bajar(args.destino, idioma)
    if args.escribir_manifiesto:
        escribir_manifiesto(args.destino, idioma)
        print(f"fuentes.sha256: {idioma.corpus} {idioma.version} reescrito")
        return 0
    errores = comprobar_idioma(args.destino, idioma)
    for e in errores:
        print("ERROR:", e, file=sys.stderr)
    if not errores:
        print(f"Corpus {idioma.corpus} {idioma.version} en {args.destino}: los {len(idioma.archivos)} archivos coinciden con fuentes.sha256.")
        for t in idioma.extra:
            print(f"  y {t.corpus} {t.version} en {carpeta_extra(args.destino, t)}: {len(t.archivos)} archivo(s), también.")
    return 1 if errores else 0


if __name__ == "__main__":
    sys.exit(main())
