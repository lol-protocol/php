#!/usr/bin/env python3
"""Baja de JPL Horizons la salida y la puesta del Sol en varios lugares: la referencia de js/nucleo/salida-puesta.js.

Escribe datos/estatico/referencia-salidas.json. Pide la altura del Sol sin refracción cada 5 minutos y busca, con una recta entre
dos puntos, cuándo pasa por -0,833°. Los lugares son coordenadas redondas repartidas por el mundo, no la casa de nadie. En UT.

Necesita red y lo corre una persona, no la CI:
    python3 -I herramientas/salidas-horizons.py
"""
import json
import re
import subprocess
import sys
import urllib.parse
from pathlib import Path

SALIDA = Path(__file__).resolve().parent.parent / "datos" / "estatico" / "referencia-salidas.json"
LUGARES = [(0, 0), (5, -75), (40, 0), (-35, 150), (60, 25), (70, 25), (-80, 0)]  # latitud norte, longitud este
DIAS = [2460389.5, 2460482.5, 2460665.5, 2360000.5, 2110000.5, 1705000.5]  # 0 h UT: 2024 (tres), 1749, 1064 y 45 a. C.
BORDE = -0.833


def alturas(latitud, longitud, dia):
    p = {"format": "json", "COMMAND": "'10'", "OBJ_DATA": "'NO'", "MAKE_EPHEM": "'YES'", "EPHEM_TYPE": "'OBSERVER'",
         "CENTER": "'coord@399'", "COORD_TYPE": "'GEODETIC'", "SITE_COORD": f"'{longitud},{latitud},0'",
         "START_TIME": f"'JD {dia}'", "STOP_TIME": f"'JD {dia + 1}'", "STEP_SIZE": "'5 m'", "TIME_TYPE": "'UT'",
         "QUANTITIES": "'4'", "APPARENT": "'AIRLESS'", "ANG_FORMAT": "'DEG'", "CSV_FORMAT": "'YES'"}
    url = "https://ssd.jpl.nasa.gov/api/horizons.api?" + urllib.parse.urlencode(p)
    texto = json.loads(subprocess.run(["curl", "-s", "--max-time", "90", url], capture_output=True, text=True, check=True).stdout).get("result", "")
    if "$$SOE" not in texto:
        sys.exit(f"{latitud}, {longitud}, {dia}: {texto[:300]}")
    filas = texto.split("$$SOE")[1].split("$$EOE")[0].strip().splitlines()
    return [float([x.strip() for x in f.split(",")[1:] if re.fullmatch(r"-?\d+(\.\d+)?", x.strip())][1]) for f in filas]


def main():
    salidas = []
    for dia in DIAS:
        for latitud, longitud in LUGARES:
            h = [a - BORDE for a in alturas(latitud, longitud, dia)]
            caso = {"jd": dia, "latitud": latitud, "longitud": longitud, "salida": None, "puesta": None}
            for i in range(len(h) - 1):
                if (h[i] > 0) != (h[i + 1] > 0):
                    suceso = "salida" if h[i + 1] > 0 else "puesta"
                    caso[suceso] = caso[suceso] or round(dia + (i + h[i] / (h[i] - h[i + 1])) / 288, 5)
            salidas.append(caso)
    fuente = "Calculado con la altura del Sol de JPL Horizons (cantidad 4, sin refracción, UT); lo hace herramientas/salidas-horizons.py"
    SALIDA.write_text(json.dumps({"fuente": fuente, "salidas": salidas}, indent=0) + "\n", encoding="utf-8")
    print(f"{len(salidas)} días en {len(LUGARES)} lugares → {SALIDA}")


if __name__ == "__main__":
    main()
