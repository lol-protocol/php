#!/usr/bin/env python3
"""Entrena el modelo de español (modelo/spa.json.gz) con la parte de entrenamiento de UD_Spanish-AnCora.

Uso (desde esta carpeta, con el corpus bajado por descargar_corpus.py):

    python3 entrenar.py --corpus /tmp/ancora
    python3 entrenar.py --corpus /tmp/ancora --comprobar   # falla si el modelo guardado no es el que sale

Usa solo la parte `train`; `dev` sirve para ver cómo va cada vuelta y `test` queda para
evaluar.py. El resultado es determinista (barajado con semilla fija y gzip sin fecha):
con el mismo corpus y el mismo código, el archivo sale idéntico byte a byte. Tarda unos
minutos en Python puro.

Además del perceptrón, el modelo guarda lo que el tokenizador aprende del corpus: cómo
parte las formas con pronombres pegados que aparecen en él («hacerlo» → «hacer» + «lo») y
la lista de infinitivos y gerundios, para partir por regla las que no aparecen.

El perceptrón usa los rasgos ampliados (ver etiquetador/perceptron.py) y suma a sus clases
las formas de segunda persona que AnCora casi no trae (ver etiquetador/segunda_persona.py):
así acierta más en novela, poesía y diálogo sin bajar en prensa (evaluacion-literario.md).

Solo biblioteca estándar.
"""
import argparse
import gzip
import io
import json
import sys
from collections import Counter, defaultdict
from pathlib import Path

from descargar_corpus import COMMIT, VERSION, comprobar as comprobar_corpus, sha256
from etiquetador.conllu import leer
from etiquetador.etiquetador import MODELO
from etiquetador.perceptron import RASGOS_AMPLIADOS, Perceptron
from etiquetador.segunda_persona import generar as formas_segunda_persona

VUELTAS = 6
SEMILLA = 1
TERMINACIONES_VERBO = ("ar", "er", "ir", "ír", "ndo")


def datos_tokenizador(oraciones):
    """(contracciones, verbos) aprendidos del corpus.

    Una forma entra en las contracciones solo si el corpus la parte en más de la mitad de
    sus apariciones: «del» sí, «da» no (AnCora la parte en «da Silva», en portugués, pero
    casi siempre es el verbo «dar»).
    """
    partes_por_forma = defaultdict(Counter)
    entera = Counter()
    verbos = set()
    for o in oraciones:
        for superficie, formas, _ in o["tokens"]:
            if len(formas) > 1:
                partes_por_forma[superficie.lower()][tuple(f.lower() for f in formas)] += 1
            else:
                entera[superficie.lower()] += 1
        for forma, upos in o["palabras"]:
            minus = forma.lower()
            if upos in ("VERB", "AUX") and minus.endswith(TERMINACIONES_VERBO) and minus.isalpha():
                verbos.add(minus)
    contracciones = {
        forma: list(c.most_common(1)[0][0])
        for forma, c in sorted(partes_por_forma.items())
        if sum(c.values()) > entera[forma]
    }
    return contracciones, sorted(verbos)


def precision(modelo, oraciones):
    bien = total = 0
    for o in oraciones:
        palabras = [p for p, _ in o["palabras"]]
        for (_, verdad), (adivinada, _) in zip(o["palabras"], modelo.etiquetar(palabras)):
            bien += verdad == adivinada
            total += 1
    return bien / total


def entrenar(corpus, informar=print):
    corpus = Path(corpus)
    errores = comprobar_corpus(corpus)
    if errores:
        sys.exit("El corpus no es el fijado en fuentes.sha256:\n" + "\n".join(errores))
    train = leer(corpus / "es_ancora-ud-train.conllu")
    informar(f"train: {len(train)} oraciones, {sum(len(o['palabras']) for o in train)} palabras")
    oraciones = [([p for p, _ in o["palabras"]], [e for _, e in o["palabras"]]) for o in train]
    modelo = Perceptron(RASGOS_AMPLIADOS)
    modelo.entrenar(
        oraciones,
        vueltas=VUELTAS,
        semilla=SEMILLA,
        clases_extra=formas_segunda_persona(oraciones),
        al_terminar_vuelta=lambda v, acierto: informar(f"vuelta {v}/{VUELTAS}: {acierto:.2%} en train (sin promediar)"),
    )
    dev = leer(corpus / "es_ancora-ud-dev.conllu")
    informar(f"dev: {precision(modelo, dev):.2%} de palabras con la UPOS correcta")
    contracciones, verbos = datos_tokenizador(train)
    return {
        "metadatos": {
            "idioma": "spa",
            "corpus": "UD_Spanish-AnCora",
            "version_corpus": VERSION,
            "commit_corpus": COMMIT,
            "sha256_train": sha256(corpus / "es_ancora-ud-train.conllu"),
            "licencia_corpus": "CC BY 4.0",
            "metodo": "perceptrón promediado",
            "vueltas": VUELTAS,
            "semilla": SEMILLA,
        },
        "contracciones": contracciones,
        "verbos": verbos,
        "perceptron": modelo.a_dict(),
    }


def serializar(datos):
    """Bytes del modelo: JSON ordenado y gzip sin fecha, para que salga igual cada vez."""
    texto = json.dumps(datos, ensure_ascii=False, separators=(",", ":"), sort_keys=True)
    salida = io.BytesIO()
    with gzip.GzipFile(filename="", mode="wb", fileobj=salida, mtime=0, compresslevel=9) as f:
        f.write(texto.encode("utf-8"))
    return salida.getvalue()


def main(argv=None):
    ap = argparse.ArgumentParser(description=__doc__.split("\n")[0])
    ap.add_argument("--corpus", required=True, help="carpeta con los .conllu de descargar_corpus.py")
    ap.add_argument("--salida", default=str(MODELO), help="dónde escribir el modelo")
    ap.add_argument("--comprobar", action="store_true", help="no escribe: falla si el modelo guardado difiere")
    args = ap.parse_args(argv)
    contenido = serializar(entrenar(args.corpus))
    salida = Path(args.salida)
    if args.comprobar:
        if not salida.is_file() or salida.read_bytes() != contenido:
            print(f"ERROR: {salida} no es el que sale de entrenar con este corpus y este código.", file=sys.stderr)
            return 1
        print(f"{salida} al día.")
        return 0
    salida.parent.mkdir(parents=True, exist_ok=True)
    salida.write_bytes(contenido)
    print(f"Escrito {salida} ({len(contenido) / 1e6:.1f} MB).")
    return 0


if __name__ == "__main__":
    sys.exit(main())
