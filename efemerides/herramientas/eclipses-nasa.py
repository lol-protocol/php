#!/usr/bin/env python3
"""Baja de los catálogos de eclipses de la NASA (Fred Espenak, GSFC) los eclipses que usan las pruebas como referencia.

Escribe datos/estatico/referencia-eclipses.json: todos los eclipses de Sol y de Luna de cinco siglos repartidos por el rango
(el XXI entero y uno de la Antigüedad, la Edad Media y el futuro), con el instante del máximo en tiempo terrestre, el ΔT del
catálogo, el tipo y gamma. Las fechas del catálogo son julianas antes del 15 de octubre de 1582 y gregorianas desde entonces.

Necesita red y lo corre una persona, no la CI:
    python3 -I herramientas/eclipses-nasa.py
"""
import json
import re
import subprocess
import sys
from pathlib import Path

SALIDA = Path(__file__).resolve().parent.parent / "datos" / "estatico" / "referencia-eclipses.json"
BASE = "https://eclipse.gsfc.nasa.gov/"
SIGLOS = ["-0999--0900", "0001-0100", "1001-1100", "2001-2100", "2901-3000"]
MESES = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"]
# número, año, mes, día, hora TD, ΔT, lunación, serie Saros, tipo, patrón y gamma: las columnas comunes a los dos catálogos
FILA = re.compile(r"^\s*\d{5}\s+(-?\d{1,4})\s+(\w{3})\s+(\d\d)\s+(\d\d):(\d\d):(\d\d)\s+(-?\d+)\s+-?\d+\s+\d+\s+([A-Z][A-Za-z0-9+\-]?)\s+\S+\s+(-?\d\.\d{4})")


def filas(texto, astro):
    for linea in re.sub(r"<[^>]*>", "", texto).splitlines():
        m = FILA.match(linea)
        if m:
            anio, mes, dia, h, mi, s, delta_t, tipo, gamma = m.groups()
            yield [astro, int(anio), MESES.index(mes) + 1, int(dia), round(int(h) + int(mi) / 60 + int(s) / 3600, 4), int(delta_t), tipo[0], float(gamma)]


def bajar(ruta):
    r = subprocess.run(["curl", "-sSf", "--max-time", "90", "-A", "efemerides-datos/1.0", BASE + ruta], capture_output=True, check=True)
    return r.stdout.decode("latin-1")


def main():
    eclipses = []
    for siglo in SIGLOS:
        for astro, ruta in (("sol", f"SEcat5/SE{siglo}.html"), ("luna", f"LEcat5/LE{siglo}.html")):
            nuevos = list(filas(bajar(ruta), astro))
            if len(nuevos) < 200:
                sys.exit(f"{ruta}: solo se leyeron {len(nuevos)} filas; ¿cambió el formato?")
            eclipses += nuevos
    cabecera = {"fuente": "Eclipse predictions by Fred Espenak, NASA's GSFC (https://eclipse.gsfc.nasa.gov/)",
                "columnas": ["astro", "anio", "mes", "dia", "hora_tt", "delta_t_s", "tipo", "gamma"]}
    cuerpo = ",\n".join(json.dumps(e) for e in eclipses)
    SALIDA.write_text(json.dumps(cabecera, ensure_ascii=False)[:-1] + ',\n"eclipses": [\n' + cuerpo + "\n]}\n", encoding="utf-8")
    print(f"{len(eclipses)} eclipses → {SALIDA}")


if __name__ == "__main__":
    main()
