#!/usr/bin/env python3
"""Entrena el modelo de un idioma (modelo/<código>.json.gz) con la parte de entrenamiento de su corpus.

Uso (desde esta carpeta, con el corpus bajado por descargar_corpus.py):

    python3 entrenar.py --corpus /tmp/ancora                 # español: modelo/spa.json.gz
    python3 entrenar.py --idioma eng --corpus /tmp/ewt       # otro idioma (ver idiomas.md)
    python3 entrenar.py --corpus /tmp/ancora --comprobar   # falla si el modelo guardado no es el que sale

Usa solo la parte `train`; `dev` sirve para ver cómo va cada vuelta y `test` queda para
evaluar.py. El resultado es determinista (barajado con semilla fija y gzip sin fecha):
con el mismo corpus y el mismo código, el archivo sale idéntico byte a byte. Tarda unos
minutos en Python puro.

Además del perceptrón, el modelo guarda lo que el tokenizador aprende del corpus: cómo
parte las formas con pronombres pegados que aparecen en él («hacerlo» → «hacer» + «lo») y
la lista de infinitivos y gerundios, para partir por regla las que no aparecen.

En los demás idiomas guarda las contracciones que el corpus parte en la mayoría de los
casos («du» → «de» + «le», «zum» → «zu» + «dem») y las abreviaturas que el corpus escribe
con punto («Mr.», «etc.»). La lista de verbos es solo del español.

En todos los idiomas, el perceptrón usa los rasgos ampliados (ver etiquetador/perceptron.py) y
suma a sus clases las formas de segunda persona que la prensa casi no trae (ver
etiquetador/segunda_persona.py): así acierta más en novela, poesía y diálogo sin bajar en
prensa (evaluacion-literario*.md). En portugués entrena además con la parte train de
UD_Portuguese-Alienista (una novela), pasada a las convenciones de Bosque (ver
etiquetador/porttinari.py); los treebanks extra se bajan con el corpus (descargar_corpus.py).

Solo biblioteca estándar.
"""
import argparse
import gzip
import io
import json
import sys
from collections import Counter, defaultdict
from pathlib import Path

from descargar_corpus import carpeta_extra, comprobar_idioma, sha256
from etiquetador.conllu import leer
from etiquetador.etiquetador import ruta_modelo_de
from etiquetador.idiomas import IDIOMAS, idioma as buscar_idioma
from etiquetador.perceptron import RASGOS_AMPLIADOS, Perceptron
from etiquetador import porttinari
from etiquetador.segunda_persona import generar as formas_segunda_persona, generar_otro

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


def datos_tokenizador_otro_idioma(oraciones):
    """(contracciones, abreviaturas) aprendidas del corpus, para los idiomas que no son el español.

    Una forma entra en las contracciones solo si el corpus la parte en más de la mitad de
    sus apariciones: «du» sí, «des» no (casi siempre es un artículo y no «de» + «les»).
    """
    partida = defaultdict(Counter)
    entera = Counter()
    abreviaturas = set()
    for o in oraciones:
        for superficie, formas, _ in o["tokens"]:
            minus = superficie.lower()
            if len(formas) > 1:
                partida[minus][tuple(f.lower() for f in formas)] += 1
            else:
                entera[minus] += 1
                if len(minus) > 1 and minus.endswith(".") and minus[:-1].replace(".", "").isalpha():
                    abreviaturas.add(minus)
    contracciones = {}
    for forma, partes in sorted(partida.items()):
        if sum(partes.values()) > entera[forma]:
            contracciones[forma] = list(partes.most_common(1)[0][0])
    return contracciones, sorted(abreviaturas)


def precision(modelo, oraciones):
    bien = total = 0
    for o in oraciones:
        palabras = [p for p, _ in o["palabras"]]
        for (_, verdad), (adivinada, _) in zip(o["palabras"], modelo.etiquetar(palabras)):
            bien += verdad == adivinada
            total += 1
    return bien / total


def entrenar(corpus, informar=print, idioma=None):
    idioma = idioma or IDIOMAS["spa"]
    corpus = Path(corpus)
    errores = comprobar_idioma(corpus, idioma)
    if errores:
        sys.exit("El corpus no es el fijado en fuentes.sha256:\n" + "\n".join(errores))
    train = leer(corpus / idioma.archivo("train"))
    informar(f"train: {len(train)} oraciones, {sum(len(o['palabras']) for o in train)} palabras")
    oraciones = [([p for p, _ in o["palabras"]], [e for _, e in o["palabras"]]) for o in train]
    espanol = idioma.codigo == "spa"
    extra = [t for t in idioma.extra if t.entrenar]
    for t in extra:
        ruta = carpeta_extra(corpus, t) / t.archivo("train")
        if t.convenciones == "porttinari":
            nuevas = porttinari.a_bosque(ruta)
        else:
            nuevas = [([p for p, _ in o["palabras"]], [e for _, e in o["palabras"]]) for o in leer(ruta)]
        informar(f"train extra {t.corpus}: {len(nuevas)} oraciones, {sum(len(p) for p, _ in nuevas)} palabras")
        oraciones += nuevas
    # las formas de segunda persona salen del corpus principal (el extra, si lo hay, ya es literario)
    principal = oraciones[:len(train)]
    modelo = Perceptron(RASGOS_AMPLIADOS)
    modelo.entrenar(
        oraciones,
        vueltas=VUELTAS,
        semilla=SEMILLA,
        clases_extra=formas_segunda_persona(principal) if espanol else generar_otro(idioma.codigo, principal),
        al_terminar_vuelta=lambda v, acierto: informar(f"vuelta {v}/{VUELTAS}: {acierto:.2%} en train (sin promediar)"),
    )
    dev = leer(corpus / idioma.archivo("dev"))
    informar(f"dev: {precision(modelo, dev):.2%} de palabras con la UPOS correcta")
    datos = {
        "metadatos": {
            "idioma": idioma.codigo,
            "corpus": idioma.corpus,
            "version_corpus": idioma.version,
            "commit_corpus": idioma.commit,
            "sha256_train": sha256(corpus / idioma.archivo("train")),
            **({"train_extra": [
                {"corpus": t.corpus, "version": t.version, "commit": t.commit, "licencia": t.licencia,
                 "sha256_train": sha256(carpeta_extra(corpus, t) / t.archivo("train"))} for t in extra
            ]} if extra else {}),
            "licencia_corpus": idioma.licencia,
            "metodo": "perceptrón promediado",
            "vueltas": VUELTAS,
            "semilla": SEMILLA,
        },
        "perceptron": modelo.a_dict(),
    }
    if idioma.codigo == "spa":
        datos["contracciones"], datos["verbos"] = datos_tokenizador(train)
    else:
        datos["contracciones"], datos["abreviaturas"] = datos_tokenizador_otro_idioma(train)
        datos["verbos"] = []
        datos["metadatos"]["atribucion"] = "; ".join([idioma.cita] + [t.cita for t in extra])
    return datos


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
    ap.add_argument("--idioma", default="spa", choices=sorted(IDIOMAS), help="código ISO 639-3 (spa por omisión)")
    ap.add_argument("--salida", help="dónde escribir el modelo (por omisión, modelo/<idioma>.json.gz)")
    ap.add_argument("--comprobar", action="store_true", help="no escribe: falla si el modelo guardado difiere")
    args = ap.parse_args(argv)
    contenido = serializar(entrenar(args.corpus, idioma=buscar_idioma(args.idioma)))
    salida = Path(args.salida) if args.salida else ruta_modelo_de(args.idioma)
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
