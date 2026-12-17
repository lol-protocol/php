#!/usr/bin/env python3
"""Mide cuánto acierta el etiquetador contra la parte de prueba del corpus de un idioma y escribe su informe.

Uso (desde esta carpeta, con el corpus bajado por descargar_corpus.py):

    python3 evaluar.py --corpus /tmp/ancora                  # imprime el informe (español)
    python3 evaluar.py --corpus /tmp/ancora --escribir       # lo guarda en evaluacion.md
    python3 evaluar.py --idioma eng --corpus /tmp/ewt --escribir   # otro idioma: evaluacion-eng.md
    python3 evaluar.py --corpus /tmp/ancora --comprobar      # falla si evaluacion.md no está al día
    python3 evaluar.py --corpus /tmp/ancora --minimo 95      # falla si la precisión baja de 95 %

Mide dos cosas:

1. **Etiquetas, con las palabras del corpus.** Porcentaje de palabras con la UPOS correcta
   cuando el etiquetador recibe las palabras ya partidas como en el corpus. Es la medida
   habitual («UPOS accuracy») y la que se compara con otros etiquetadores. Se da también
   para las palabras que no aparecen en el entrenamiento y por categoría.
2. **De punta a punta, desde el texto.** El etiquetador recibe la línea `# text` de cada
   oración, tokeniza y etiqueta; se cuentan las palabras que coinciden en posición y forma
   (tokenización) y además en etiqueta (UPOS), como F1 entre lo esperado y lo obtenido.

Solo biblioteca estándar.
"""
import argparse
import sys
from collections import Counter
from pathlib import Path

from descargar_corpus import comprobar as comprobar_corpus
from etiquetador.conllu import leer
from etiquetador.etiquetador import UPOS, Etiquetador
from etiquetador.idiomas import IDIOMAS, idioma as buscar_idioma
from etiquetador.perceptron import normalizar

CARPETA = Path(__file__).resolve().parent
INFORME = CARPETA / "evaluacion.md"


def _miles(n):
    return f"{n:,}".replace(",", ".")


def _pct(a, b):
    return 100.0 * a / b if b else 0.0


def palabras_de_referencia(oracion):
    """Palabras de la oración con su posición en `# text`: (inicio, fin, k, forma, upos).

    Las palabras de un token partido («del» → «de», «el») comparten inicio y fin y se
    distinguen por k. None si los tokens no se encuentran en el texto.
    """
    texto = oracion["texto"]
    salida, pos, i = [], 0, 0
    palabras = oracion["palabras"]
    for superficie, formas, _ in oracion["tokens"]:
        inicio = texto.find(superficie, pos)
        if inicio < 0:
            return None
        fin = inicio + len(superficie)
        for k, forma in enumerate(formas):
            salida.append((inicio, fin, k, forma.lower(), palabras[i][1]))
            i += 1
        pos = fin
    return salida


def palabras_obtenidas(etiquetador, texto):
    salida = []
    for t in etiquetador.etiquetar(texto):
        for k, p in enumerate(t.palabras):
            salida.append((t.inicio, t.fin, k, p.forma.lower(), p.upos))
    return salida


def f1(acertadas, esperadas, obtenidas):
    precision = _pct(acertadas, obtenidas)
    cobertura = _pct(acertadas, esperadas)
    return precision, cobertura, (2 * precision * cobertura / (precision + cobertura) if acertadas else 0.0)


def evaluar(corpus, etiquetador, etiquetador_sin_lexico, idioma=None):
    idioma = idioma or IDIOMAS["spa"]
    corpus = Path(corpus)
    vocabulario = {normalizar(p) for o in leer(corpus / idioma.archivo("train")) for p, _ in o["palabras"]}
    test = leer(corpus / idioma.archivo("test"))
    r = Counter()
    por_etiqueta = {e: Counter() for e in UPOS}
    confusiones = Counter()
    for o in test:
        formas = [p for p, _ in o["palabras"]]
        con = etiquetador.etiquetar_palabras(formas)
        sin = etiquetador_sin_lexico.etiquetar_palabras(formas)
        for (forma, verdad), (adivinada, origen), (adivinada_sin, _) in zip(o["palabras"], con, sin):
            r["palabras"] += 1
            r["bien"] += verdad == adivinada
            r["bien_sin_lexico"] += verdad == adivinada_sin
            if normalizar(forma) not in vocabulario:
                r["desconocidas"] += 1
                r["bien_desconocidas"] += verdad == adivinada
            if origen == "lexico-colores":
                r["en_lexico"] += 1
                r["bien_en_lexico"] += verdad == adivinada
                r["bien_en_lexico_sin"] += verdad == adivinada_sin
            por_etiqueta.setdefault(verdad, Counter())["esperadas"] += 1
            por_etiqueta.setdefault(adivinada, Counter())["obtenidas"] += 1
            if verdad == adivinada:
                por_etiqueta[verdad]["bien"] += 1
            else:
                confusiones[(verdad, adivinada)] += 1
        # de punta a punta
        referencia = palabras_de_referencia(o) if o["texto"] else None
        if referencia is None:
            r["sin_texto"] += 1
            continue
        obtenidas = palabras_obtenidas(etiquetador, o["texto"])
        ref_tok = Counter(x[:4] for x in referencia)
        obt_tok = Counter(x[:4] for x in obtenidas)
        r["e2e_esperadas"] += len(referencia)
        r["e2e_obtenidas"] += len(obtenidas)
        r["e2e_tok"] += sum((ref_tok & obt_tok).values())
        r["e2e_upos"] += sum((Counter(referencia) & Counter(obtenidas)).values())
    r["oraciones"] = len(test)
    return r, por_etiqueta, confusiones


def informe(r, por_etiqueta, confusiones, metadatos, idioma=None):
    idioma = idioma or IDIOMAS["spa"]
    l = []
    l.append(f"# Evaluación del etiquetador ({idioma.nombre})")
    l.append("")
    l.append(
        f"> Generado por `evaluar.py` contra la parte de prueba de {idioma.corpus} {idioma.version} "
        f"({_miles(r['oraciones'])} oraciones, {_miles(r['palabras'])} palabras), que el modelo no vio al entrenar. "
        "No editar a mano."
    )
    l.append("")
    l.append("| Medida | Resultado |")
    l.append("|---|---|")
    if idioma.lexico:
        l.append(f"| Palabras con la UPOS correcta (con el léxico de colores) | **{_pct(r['bien'], r['palabras']):.2f} %** |")
        l.append(f"| Lo mismo, sin el léxico de colores | {_pct(r['bien_sin_lexico'], r['palabras']):.2f} % |")
    else:
        l.append(f"| Palabras con la UPOS correcta | **{_pct(r['bien'], r['palabras']):.2f} %** |")
    l.append(
        f"| Palabras que no aparecen en el entrenamiento ({_pct(r['desconocidas'], r['palabras']):.1f} % del total) "
        f"| {_pct(r['bien_desconocidas'], r['desconocidas']):.2f} % |"
    )
    if idioma.lexico:
        l.append(
            f"| Palabras del léxico de colores ({r['en_lexico']}): con el léxico / sin él "
            f"| {_pct(r['bien_en_lexico'], r['en_lexico']):.2f} % / {_pct(r['bien_en_lexico_sin'], r['en_lexico']):.2f} % |"
        )
    _, _, f_tok = f1(r["e2e_tok"], r["e2e_esperadas"], r["e2e_obtenidas"])
    _, _, f_upos = f1(r["e2e_upos"], r["e2e_esperadas"], r["e2e_obtenidas"])
    l.append(f"| De punta a punta desde el texto: palabras bien partidas (F1) | {f_tok:.2f} % |")
    l.append(f"| De punta a punta desde el texto: bien partidas y con la UPOS correcta (F1) | {f_upos:.2f} % |")
    l.append("")
    l.append("## Por categoría")
    l.append("")
    l.append("Precisión: de las palabras a las que el etiquetador puso la categoría, cuántas la tenían. Cobertura: de las que la tenían, cuántas recibió.")
    l.append("")
    l.append("| UPOS | En el corpus | Precisión | Cobertura |")
    l.append("|---|---|---|---|")
    for e in UPOS:
        c = por_etiqueta.get(e, Counter())
        if not c["esperadas"] and not c["obtenidas"]:
            l.append(f"| {e} | 0 | — | — |")
            continue
        l.append(f"| {e} | {c['esperadas']} | {_pct(c['bien'], c['obtenidas']):.1f} % | {_pct(c['bien'], c['esperadas']):.1f} % |")
    l.append("")
    l.append("## Confusiones más frecuentes")
    l.append("")
    l.append("| Debía ser | Salió | Veces |")
    l.append("|---|---|---|")
    for (verdad, adivinada), n in sorted(confusiones.items(), key=lambda x: (-x[1], x[0]))[:10]:
        l.append(f"| {verdad} | {adivinada} | {n} |")
    l.append("")
    l.append(f"Modelo: {metadatos.get('metodo', '?')}, {metadatos.get('vueltas', '?')} vueltas, "
             f"entrenado con {metadatos.get('corpus', '?')} {metadatos.get('version_corpus', '?')} (train).")
    l.append("")
    return "\n".join(l)


def main(argv=None):
    ap = argparse.ArgumentParser(description=__doc__.split("\n")[0])
    ap.add_argument("--corpus", required=True, help="carpeta con los .conllu de descargar_corpus.py")
    ap.add_argument("--idioma", default="spa", choices=sorted(IDIOMAS), help="código ISO 639-3 (spa por omisión)")
    ap.add_argument("--escribir", action="store_true", help="guarda el informe (evaluacion.md, o evaluacion-<idioma>.md)")
    ap.add_argument("--comprobar", action="store_true", help="falla si el informe guardado no coincide")
    ap.add_argument("--minimo", type=float, help="falla si el porcentaje de UPOS correctas baja de este valor")
    args = ap.parse_args(argv)
    idioma = buscar_idioma(args.idioma)
    errores = comprobar_corpus(args.corpus, archivos=idioma.archivos)
    if errores:
        sys.exit("El corpus no es el fijado en fuentes.sha256:\n" + "\n".join(errores))
    et = Etiquetador.cargar(idioma=idioma.codigo)
    r, por_etiqueta, confusiones = evaluar(args.corpus, et, Etiquetador.cargar(usar_lexico=False, idioma=idioma.codigo), idioma)
    texto = informe(r, por_etiqueta, confusiones, et.metadatos, idioma)
    ruta = CARPETA / idioma.informe
    codigo = 0
    if args.escribir:
        ruta.write_text(texto, encoding="utf-8")
        print(f"Escrito {ruta.name}.")
    elif args.comprobar:
        if not ruta.is_file() or ruta.read_text(encoding="utf-8") != texto:
            print(f"ERROR: {ruta.name} no está al día; corre python3 evaluar.py --idioma {idioma.codigo} --corpus … --escribir", file=sys.stderr)
            codigo = 1
        else:
            print(f"{ruta.name} al día.")
    else:
        print(texto)
    acierto = _pct(r["bien"], r["palabras"])
    if args.minimo is not None and acierto < args.minimo:
        print(f"ERROR: {acierto:.2f} % de UPOS correctas, menos que el mínimo de {args.minimo} %.", file=sys.stderr)
        codigo = 1
    return codigo


if __name__ == "__main__":
    sys.exit(main())
