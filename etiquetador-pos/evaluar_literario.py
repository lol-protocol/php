#!/usr/bin/env python3
"""Mide el etiquetador en texto literario (y, en español, en segunda persona) y escribe su informe.

Uso (desde esta carpeta):

    python3 evaluar_literario.py                 # español: imprime el informe
    python3 evaluar_literario.py --escribir      # lo guarda en evaluacion-literario.md
    python3 evaluar_literario.py --comprobar     # falla si evaluacion-literario.md no está al día
    python3 evaluar_literario.py --minimo 95     # falla si la parte de prueba baja de 95 %
    python3 evaluar_literario.py --idioma fra --escribir            # francés o alemán: oro/<idioma>-literario.conllu
    python3 evaluar_literario.py --idioma eng --corpus /tmp/ewt --escribir   # inglés o portugués: treebanks de ficción de UD

Mide el porcentaje de palabras con la UPOS correcta cuando el etiquetador recibe las
palabras ya partidas como en el texto anotado. En español, francés y alemán ese texto está en
oro/ (ver oro/LEEME.md) y no hace falta bajar nada. En inglés y portugués son treebanks de
ficción de Universal Dependencies (`extra` en etiquetador/idiomas.py), que baja
descargar_corpus.py junto con el corpus del idioma; `--corpus` es la misma carpeta. Escribe
evaluacion-literario.md (español) o evaluacion-literario-<idioma>.md.

Las pruebas (pruebas/test_literario.py) corren el español, el francés y el alemán con
--comprobar y los mínimos de abajo; el workflow, además, el inglés y el portugués.

Solo biblioteca estándar.
"""
import argparse
import sys
from collections import Counter, defaultdict
from pathlib import Path

from descargar_corpus import carpeta_extra, comprobar
from etiquetador import porttinari
from etiquetador.conllu import leer
from etiquetador.etiquetador import Etiquetador
from etiquetador.idiomas import IDIOMAS, idioma as buscar_idioma
from etiquetador.markdown import porcentaje, tabla, tabla_confusiones, tabla_fuentes

CARPETA = Path(__file__).resolve().parent
ORO = CARPETA / "oro"
INFORME = CARPETA / "evaluacion-literario.md"
CONJUNTOS = (("literario", "Texto literario"), ("segunda", "Segunda persona"))
MINIMOS = {"literario": 95.0, "segunda": 93.0}   # parte de prueba, en %
# los demás idiomas: mínimo de la parte de prueba de cada conjunto, en %
MINIMOS_OTROS = {"eng": 95.5, "fra": 95.0, "por": 92.0, "deu": 93.0}


def informe_ruta(codigo):
    return INFORME if codigo == "spa" else CARPETA / f"evaluacion-literario-{codigo}.md"


def leer_oro(ruta):
    """Oraciones de oro/: dicts con id, parte, fuente, palabras [(forma, upos)]."""
    oraciones, actual = [], None
    for linea in Path(ruta).read_text(encoding="utf-8").splitlines():
        if linea.startswith("# sent_id = "):
            actual = {"id": linea[12:], "parte": "", "fuente": "", "palabras": []}
            oraciones.append(actual)
        elif linea.startswith("# parte = "):
            actual["parte"] = linea[10:]
        elif linea.startswith("# fuente = "):
            actual["fuente"] = linea[11:]
        elif linea and not linea.startswith("#"):
            col = linea.split("\t")
            actual["palabras"].append((col[1], col[3]))
    return oraciones


def medir(etiquetador, oraciones):
    """{"partes": {parte: (bien, total)}, "fuentes": {...}, "confusiones": Counter}"""
    partes, fuentes = defaultdict(lambda: [0, 0]), defaultdict(lambda: [0, 0])
    confusiones = Counter()
    for o in oraciones:
        formas = [f for f, _ in o["palabras"]]
        for (_, verdad), (salio, _) in zip(o["palabras"], etiquetador.etiquetar_palabras(formas)):
            for cuenta in (partes[o["parte"]], partes["todo"], fuentes[o["fuente"]]):
                cuenta[0] += verdad == salio
                cuenta[1] += 1
            if verdad != salio and o["parte"] == "prueba":
                confusiones[(verdad, salio)] += 1
    return {"partes": dict(partes), "fuentes": dict(fuentes), "confusiones": confusiones}


def _tabla_por_fuente(resultado):
    """Las líneas de la tabla de palabras y aciertos de cada fuente (prueba y ajuste juntas).

    @deprecated desde el 23 dic 2026: nadie la llama; la reemplaza `tabla_fuentes` de `etiquetador/markdown.py`, que
    comparten los dos informes de evaluación. Se conserva como referencia.
    """
    lineas = ["| Fuente | Palabras | Correctas |", "|---|---|---|"]
    for fuente, (bien, total) in sorted(resultado["fuentes"].items()):
        lineas.append(f"| {fuente} | {total} | {porcentaje(bien, total):.1f} % |")
    return lineas


def _tabla_confusiones(resultado):
    """Las líneas de la tabla de las 8 confusiones más frecuentes de la parte de prueba.

    @deprecated desde el 23 dic 2026: nadie la llama; la reemplaza `tabla_confusiones` de `etiquetador/markdown.py`, que
    comparten los dos informes de evaluación. Se conserva como referencia.
    """
    lineas = ["| Debía ser | Salió | Veces |", "|---|---|---|"]
    for (verdad, salio), veces in sorted(resultado["confusiones"].items(), key=lambda x: (-x[1], x[0]))[:8]:
        lineas.append(f"| {verdad} | {salio} | {veces} |")
    return lineas


def informe(resultados):
    lineas = [
        "# Evaluación del etiquetador en texto literario y en segunda persona",
        "",
        "> Generado por `evaluar_literario.py` con las oraciones anotadas a mano de `oro/` "
        "(ver `oro/LEEME.md`). No editar a mano.",
        "",
        "Palabras con la UPOS correcta, con las palabras ya partidas como en `oro/`. La parte de "
        "**prueba** es la que vale: la de **ajuste** se usó para decidir los cambios del etiquetador.",
        "",
    ]
    conjuntos = []
    for nombre, titulo in CONJUNTOS:
        p = resultados[nombre]["partes"]
        celdas = [f"{porcentaje(*p[k]):.2f} % ({p[k][1]} palabras)" for k in ("prueba", "ajuste", "todo")]
        celdas[0] = f"**{celdas[0].split(' (')[0]}** ({p['prueba'][1]} palabras)"
        conjuntos.append((f"{titulo} (`oro/{nombre}.conllu`)", *celdas))
    lineas += tabla(["Conjunto", "Prueba", "Ajuste", "Todo"], conjuntos)
    for nombre, titulo in CONJUNTOS:
        r = resultados[nombre]
        lineas += ["", f"## {titulo}: por fuente (prueba y ajuste juntas)", "", *tabla_fuentes(r["fuentes"]),
                   "", "Confusiones más frecuentes en la parte de prueba:", "", *tabla_confusiones(r["confusiones"], 8)]
    return "\n".join(lineas) + "\n"


def conjuntos_otro(idioma, corpus=None):
    """[(nombre, título, oraciones, nota)] de un idioma que no es el español.

    Cada oración es un dict como los de `leer_oro`; las de UD van enteras a la parte de prueba,
    salvo en El principito inglés, donde 2 de cada 5 son de ajuste (ver evaluacion-literario-eng.md).
    """
    if not idioma.extra:
        nombre = f"{idioma.codigo}-literario"
        return [(nombre, "Texto literario", leer_oro(ORO / f"{nombre}.conllu"), "")]
    if corpus is None:
        raise SystemExit(f"{idioma.nombre}: hace falta --corpus, con los treebanks que baja "
                         f"descargar_corpus.py --idioma {idioma.codigo}.")
    salida = []
    for t in idioma.extra:
        carpeta = carpeta_extra(corpus, t)
        errores = comprobar(carpeta, archivos=t.archivos)
        if errores:
            raise SystemExit(f"{t.corpus} no es el fijado en fuentes.sha256:\n" + "\n".join(errores))
        ruta = carpeta / t.archivo("test")
        oraciones = []
        for n, (o, con_rasgos) in enumerate(zip(leer(ruta), porttinari.leer(ruta))):
            parte = "ajuste" if not t.entrenar and idioma.codigo == "eng" and n % 5 in (0, 2) else "prueba"
            oraciones.append({"id": str(n), "parte": parte, "fuente": t.obra, "palabras": o["palabras"],
                              "rasgos": con_rasgos})
        nota = ("mismo libro que la parte train que se suma al entrenamiento: no cuenta como prueba independiente"
                if t.entrenar else "")
        salida.append((t.corpus, t.obra, oraciones, nota))
    return salida


def medir_otro(etiquetador, oraciones, convenciones=False):
    """Como `medir`; con `convenciones`, también la cifra que no cuenta las de porttinari.py."""
    r = medir(etiquetador, oraciones)
    if convenciones:
        bien = total = 0
        for o in oraciones:
            formas = [f for f, _ in o["palabras"]]
            for i, ((_, verdad), (salio, _)) in enumerate(zip(o["palabras"], etiquetador.etiquetar_palabras(formas))):
                if o["parte"] == "prueba":
                    bien += verdad == salio or porttinari.equivale(o["rasgos"], i, salio)
                    total += 1
        r["prueba_convenciones"] = (bien, total)
    return r


def informe_otro(idioma, conjuntos, resultados):
    portugues = idioma.codigo == "por"
    lineas = [
        f"# Evaluación del etiquetador en texto literario: {idioma.nombre}",
        "",
        "> Generado por `evaluar_literario.py --idioma " + idioma.codigo + "`. No editar a mano.",
        "",
    ]
    if idioma.extra:
        lineas += [
            "Palabras con la UPOS correcta en treebanks de ficción de Universal Dependencies, anotados y "
            "revisados por personas, con las palabras ya partidas como en el treebank. El modelo se "
            f"entrena con {idioma.corpus}, que no trae ficción (ver `evaluacion-{idioma.codigo}.md`).",
            "",
        ]
    else:
        lineas += [
            f"Palabras con la UPOS correcta en `oro/{idioma.codigo}-literario.conllu`: oraciones de novelas "
            "y poesía de dominio público, anotadas por Claude (no por una persona) con las convenciones de "
            f"{idioma.corpus}; ver `oro/LEEME.md`. La parte de **prueba** es la que vale: la de **ajuste** "
            "se usó para decidir los cambios del etiquetador.",
            "",
        ]
    if portugues:
        lineas += [
            "Estos dos treebanks son de Porttinari y anotan unas pocas palabras distinto que Bosque, con el "
            "que se entrena el modelo (la preposición ante infinitivo, «onde», «quando», «milhões»: ver "
            "`etiquetador/porttinari.py`). La última columna no cuenta esas diferencias como error.",
            "",
        ]
    cabecera = ["Conjunto", "Prueba", "Ajuste", "Prueba, con las convenciones de Bosque" if portugues else "Todo"]
    filas = []
    for nombre, titulo, _, nota in conjuntos:
        p = resultados[nombre]["partes"]
        def celda(k, negrita=False):
            if k not in p:
                return "—"
            texto = f"{porcentaje(*p[k]):.2f} %"
            return (f"**{texto}**" if negrita else texto) + f" ({p[k][1]} palabras)"
        ultima = (f"{porcentaje(*resultados[nombre]['prueba_convenciones']):.2f} %" if portugues else celda("todo"))
        filas.append((f"{titulo} (`{nombre}`){' ¹' if nota else ''}", celda("prueba", True), celda("ajuste"), ultima))
    lineas += tabla(cabecera, filas)
    notas = [nota for *_, nota in conjuntos if nota]
    if notas:
        lineas += ["", "¹ " + notas[0][0].upper() + notas[0][1:] + "."]
    for nombre, titulo, _, _ in conjuntos:
        r = resultados[nombre]
        if not idioma.extra:
            lineas += ["", "## Por fuente (prueba y ajuste juntas)", "", *tabla_fuentes(r["fuentes"])]
        lineas += ["", f"Confusiones más frecuentes en la parte de prueba{'' if not idioma.extra else ': ' + titulo}:", "",
                   *tabla_confusiones(r["confusiones"], 8)]
    return "\n".join(lineas) + "\n"


def main(argv=None):
    ap = argparse.ArgumentParser(description=__doc__.split("\n")[0])
    ap.add_argument("--escribir", action="store_true", help="guarda el informe (evaluacion-literario.md, o evaluacion-literario-<idioma>.md)")
    ap.add_argument("--comprobar", action="store_true", help="falla si el informe guardado no está al día")
    ap.add_argument("--minimo", type=float, help="falla si la parte de prueba de algún conjunto baja de este %%")
    ap.add_argument("--idioma", default="spa", choices=sorted(IDIOMAS), help="código ISO 639-3 (spa por omisión)")
    ap.add_argument("--corpus", help="carpeta de descargar_corpus.py --idioma <idioma> (inglés y portugués)")
    args = ap.parse_args(argv)
    idioma = buscar_idioma(args.idioma)
    ruta_informe = informe_ruta(idioma.codigo)
    if idioma.codigo == "spa":
        etiquetador = Etiquetador.cargar()
        resultados = {n: medir(etiquetador, leer_oro(ORO / f"{n}.conllu")) for n, _ in CONJUNTOS}
        texto = informe(resultados)
        nombres = [n for n, _ in CONJUNTOS]
    else:
        etiquetador = Etiquetador.cargar(idioma=idioma.codigo)
        conjuntos = conjuntos_otro(idioma, args.corpus)
        resultados = {n: medir_otro(etiquetador, o, convenciones=idioma.codigo == "por") for n, _, o, _ in conjuntos}
        texto = informe_otro(idioma, conjuntos, resultados)
        # el que comparte libro con el entrenamiento no cuenta para el mínimo
        nombres = [n for n, _, _, nota in conjuntos if not nota]
    codigo = 0
    if args.comprobar:
        if not ruta_informe.is_file() or ruta_informe.read_text(encoding="utf-8") != texto:
            print(f"ERROR: {ruta_informe.name} no está al día: corre evaluar_literario.py --escribir" + (f" --idioma {idioma.codigo}" if idioma.codigo != "spa" else "") + ".", file=sys.stderr)
            codigo = 1
        else:
            print(f"{ruta_informe.name} al día.")
    elif args.escribir:
        ruta_informe.write_text(texto, encoding="utf-8")
        print(f"Escrito {ruta_informe.name}.")
    else:
        print(texto, end="")
    if args.minimo is not None:
        for nombre in nombres:
            acierto = porcentaje(*resultados[nombre]["partes"]["prueba"])
            if acierto < args.minimo:
                print(f"ERROR: {nombre}: {acierto:.2f} % en la parte de prueba, bajo el mínimo de {args.minimo} %.",
                      file=sys.stderr)
                codigo = 1
    return codigo


if __name__ == "__main__":
    sys.exit(main())
