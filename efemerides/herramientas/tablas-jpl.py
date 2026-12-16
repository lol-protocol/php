#!/usr/bin/env python3
"""Saca de la página de JPL las tablas de elementos keplerianos que usa el modelo y las compara con datos/estatico/modelo.json.

Fuente: E. M. Standish y J. G. Williams, «Keplerian Elements for Approximate Positions of the Major Planets»,
https://ssd.jpl.nasa.gov/planets/approx_pos.html. De ahí salen, sin redondear, la Tabla 1 (1800–2050), la Tabla 2a
(3000 a. C. – 3000 d. C.) y la Tabla 2b (los términos extra de la anomalía media de Júpiter a Neptuno).

Solo toca las claves `tabla1` y `tabla2` de modelo.json: los términos lunares, las constantes de la Luna, la precesión,
la ayanamsa y la incertidumbre no vienen de esa página y se dejan como están.

Uso, desde la carpeta del módulo (necesita red, salvo con --archivo; lo corre una persona, no la CI):
    python3 -I herramientas/tablas-jpl.py                      baja la página y reescribe tabla1 y tabla2 de datos/estatico/modelo.json
    python3 -I herramientas/tablas-jpl.py --comprobar          no escribe: sale con 1 si modelo.json no coincide con la página
    python3 -I herramientas/tablas-jpl.py --archivo pagina.html   lee una copia guardada de la página en vez de bajarla
Después de reescribir, corre `node herramientas/generar.js` (datos/generado/modelo.js y datos/generado/vectores.json salen del modelo).
"""
import json
import re
import subprocess
import sys
from html import unescape
from pathlib import Path

URL = "https://ssd.jpl.nasa.gov/planets/approx_pos.html"
MODELO = Path(__file__).resolve().parent.parent / "datos" / "estatico" / "modelo.json"
ELEMENTOS = ["a", "e", "I", "L", "varpi", "Omega"]
NOMBRES = {"Mercury": "mercurio", "Venus": "venus", "EM Bary": "tierra_luna", "Mars": "marte",
           "Jupiter": "jupiter", "Saturn": "saturno", "Uranus": "urano", "Neptune": "neptuno"}
GIGANTES = {"Jupiter": "jupiter", "Saturn": "saturno", "Uranus": "urano", "Neptune": "neptuno"}
NUMERO = r"-?\d+(?:\.\d+)?"


def bajar():
    return subprocess.run(["curl", "-sfL", "--max-time", "60", URL], capture_output=True, text=True, check=True).stdout


def bloque(html, titulo):
    """El texto del primer <pre> que sigue al <h4> con ese título."""
    m = re.search(r"<h4>\s*" + re.escape(titulo) + r"\s*</h4>.*?<pre>(.*?)</pre>", html, re.S)
    if not m:
        sys.exit(f"No encuentro «{titulo}» en la página: ¿cambió su formato?")
    return unescape(re.sub(r"<[^>]+>", "", m.group(1)))


def es_fila(resto, cuantos):
    """¿Lo que sigue al nombre son exactamente `cuantos` números? (La nota «EM Bary = Earth/Moon Barycenter» no lo es.)"""
    t = resto.split()
    return len(t) == cuantos and all(re.fullmatch(NUMERO, x) for x in t)


def numeros(linea, cuantos):
    if not es_fila(linea, cuantos):
        sys.exit(f"Esperaba {cuantos} números y hay: {linea!r}")
    return [float(x) for x in linea.split()]


def elementos(texto):
    """Cada planeta ocupa dos líneas: el valor en J2000 y su tasa por siglo."""
    lineas = [l for l in texto.splitlines() if l.strip()]
    salida = {}
    for i, l in enumerate(lineas):
        for en, es in NOMBRES.items():
            if l.startswith(en + " ") and es_fila(l[len(en):], 6):
                v = numeros(l[len(en):], 6)
                r = numeros(lineas[i + 1], 6)
                salida[es] = {k: [v[j], r[j]] for j, k in enumerate(ELEMENTOS)}
    if len(salida) != 8:
        sys.exit(f"Esperaba 8 cuerpos y salieron {len(salida)}: {sorted(salida)}")
    return salida


def terminos_m(texto):
    salida = {}
    for l in texto.splitlines():
        for en, es in GIGANTES.items():
            if l.startswith(en + " ") and es_fila(l[len(en):], 4):
                b, c, s, f = numeros(l[len(en):], 4)
                salida[es] = {"b": b, "c": c, "s": s, "f": f}
    if len(salida) != 4:
        sys.exit(f"Esperaba 4 gigantes en la Tabla 2b y salieron {len(salida)}")
    return salida


def desde_la_pagina(html):
    return {
        "tabla1": elementos(bloque(html, "Table 1")),
        "tabla2": {"elementos": elementos(bloque(html, "Table 2a")), "terminos_m": terminos_m(bloque(html, "Table 2b"))},
    }


def main():
    args = sys.argv[1:]
    comprobar = "--comprobar" in args
    archivo = None
    if "--archivo" in args:
        i = args.index("--archivo")
        if i + 1 >= len(args) or args[i + 1].startswith("--"):
            print("--archivo necesita la ruta de una copia de la página\nUso: python3 -I herramientas/tablas-jpl.py [--comprobar] [--archivo pagina.html]", file=sys.stderr)
            sys.exit(2)
        archivo = args[i + 1]
    resto = [a for a in args if a not in ("--comprobar", "--archivo", archivo)]
    if resto:
        print(f"Argumento desconocido: {' '.join(resto)}\nUso: python3 -I herramientas/tablas-jpl.py [--comprobar] [--archivo pagina.html]", file=sys.stderr)
        sys.exit(2)
    html = Path(archivo).read_text(encoding="utf-8") if archivo else bajar()
    nuevo = desde_la_pagina(html)
    modelo = json.loads(MODELO.read_text(encoding="utf-8"))
    # El rango de la Tabla 1 (desde_T, hasta_T) es una decisión del modelo, no viene de la página: se conserva.
    nuevo["tabla1"] = {**{k: v for k, v in modelo["tabla1"].items() if k != "elementos"}, "elementos": nuevo["tabla1"]}
    cambios = [k for k in ("tabla1", "tabla2") if modelo[k] != nuevo[k]]
    if comprobar:
        if cambios:
            print(f"datos/estatico/modelo.json no coincide con la página de JPL en: {', '.join(cambios)}", file=sys.stderr)
            sys.exit(1)
        print("Las tablas de datos/estatico/modelo.json coinciden con la página de JPL.")
        return
    modelo["tabla1"], modelo["tabla2"] = nuevo["tabla1"], nuevo["tabla2"]
    MODELO.write_text(json.dumps(modelo, indent=1, ensure_ascii=False) + "\n", encoding="utf-8")
    print("Sin cambios en las tablas." if not cambios else f"Reescrito: {', '.join(cambios)}. Corre `node herramientas/generar.js`.")


if __name__ == "__main__":
    main()
