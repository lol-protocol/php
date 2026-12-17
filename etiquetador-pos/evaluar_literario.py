#!/usr/bin/env python3
"""Mide el etiquetador en texto literario y en segunda persona (oro/) y escribe evaluacion-literario.md.

Uso (desde esta carpeta; no necesita bajar nada):

    python3 evaluar_literario.py                 # imprime el informe
    python3 evaluar_literario.py --escribir      # lo guarda en evaluacion-literario.md
    python3 evaluar_literario.py --comprobar     # falla si evaluacion-literario.md no está al día
    python3 evaluar_literario.py --minimo 95     # falla si la parte de prueba baja de 95 %

Mide el porcentaje de palabras con la UPOS correcta cuando el etiquetador recibe las
palabras ya partidas como en oro/ (ver oro/LEEME.md). Las pruebas (pruebas/test_literario.py)
lo corren con --comprobar y los mínimos de abajo.

Solo biblioteca estándar.
"""
import argparse
import sys
from collections import Counter, defaultdict
from pathlib import Path

from etiquetador.etiquetador import Etiquetador

CARPETA = Path(__file__).resolve().parent
ORO = CARPETA / "oro"
INFORME = CARPETA / "evaluacion-literario.md"
CONJUNTOS = (("literario", "Texto literario"), ("segunda", "Segunda persona"))
MINIMOS = {"literario": 95.0, "segunda": 93.0}   # parte de prueba, en %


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


def _pct(a, b):
    return 100.0 * a / b if b else 0.0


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
        "| Conjunto | Prueba | Ajuste | Todo |",
        "|---|---|---|---|",
    ]
    for nombre, titulo in CONJUNTOS:
        p = resultados[nombre]["partes"]
        celdas = [f"{_pct(*p[k]):.2f} % ({p[k][1]} palabras)" for k in ("prueba", "ajuste", "todo")]
        celdas[0] = f"**{celdas[0].split(' (')[0]}** ({p['prueba'][1]} palabras)"
        lineas.append(f"| {titulo} (`oro/{nombre}.conllu`) | " + " | ".join(celdas) + " |")
    for nombre, titulo in CONJUNTOS:
        r = resultados[nombre]
        lineas += ["", f"## {titulo}: por fuente (prueba y ajuste juntas)", "",
                   "| Fuente | Palabras | Correctas |", "|---|---|---|"]
        for fuente, (bien, total) in sorted(r["fuentes"].items()):
            lineas.append(f"| {fuente} | {total} | {_pct(bien, total):.1f} % |")
        lineas += ["", f"Confusiones más frecuentes en la parte de prueba:", "",
                   "| Debía ser | Salió | Veces |", "|---|---|---|"]
        for (verdad, salio), veces in sorted(r["confusiones"].items(), key=lambda x: (-x[1], x[0]))[:8]:
            lineas.append(f"| {verdad} | {salio} | {veces} |")
    return "\n".join(lineas) + "\n"


def main(argv=None):
    ap = argparse.ArgumentParser(description=__doc__.split("\n")[0])
    ap.add_argument("--escribir", action="store_true", help=f"guarda el informe en {INFORME.name}")
    ap.add_argument("--comprobar", action="store_true", help=f"falla si {INFORME.name} no está al día")
    ap.add_argument("--minimo", type=float, help="falla si la parte de prueba de algún conjunto baja de este %%")
    args = ap.parse_args(argv)
    etiquetador = Etiquetador.cargar()
    resultados = {n: medir(etiquetador, leer_oro(ORO / f"{n}.conllu")) for n, _ in CONJUNTOS}
    texto = informe(resultados)
    codigo = 0
    if args.comprobar:
        if not INFORME.is_file() or INFORME.read_text(encoding="utf-8") != texto:
            print(f"ERROR: {INFORME.name} no está al día: corre evaluar_literario.py --escribir.", file=sys.stderr)
            codigo = 1
        else:
            print(f"{INFORME.name} al día.")
    elif args.escribir:
        INFORME.write_text(texto, encoding="utf-8")
        print(f"Escrito {INFORME.name}.")
    else:
        print(texto, end="")
    if args.minimo is not None:
        for nombre, _ in CONJUNTOS:
            acierto = _pct(*resultados[nombre]["partes"]["prueba"])
            if acierto < args.minimo:
                print(f"ERROR: {nombre}: {acierto:.2f} % en la parte de prueba, bajo el mínimo de {args.minimo} %.",
                      file=sys.stderr)
                codigo = 1
    return codigo


if __name__ == "__main__":
    sys.exit(main())
