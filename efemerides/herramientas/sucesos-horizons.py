#!/usr/bin/env python3
"""Baja de JPL Horizons las fechas de referencia de lo que js/nucleo/ busca: cambios de sentido, lunas y estaciones.

Escribe datos/estatico/referencia-sucesos.json. Horizons da longitudes aparentes, no sucesos, así que se piden en una rejilla
(cada día los planetas, cada 3 horas el Sol y la Luna) y se busca entre dos puntos: el cambio de sentido con una parábola, el
paso por un ángulo con una recta. Todo en UT.

Necesita red y lo corre una persona, no la CI:
    python3 -I herramientas/sucesos-horizons.py
"""
import json
import re
import subprocess
import sys
import urllib.parse
from pathlib import Path

SALIDA = Path(__file__).resolve().parent.parent / "datos" / "estatico" / "referencia-sucesos.json"
PLANETAS = {"mercurio": "199", "venus": "299", "marte": "4", "jupiter": "5", "saturno": "6", "urano": "7", "neptuno": "8"}
# Días julianos de inicio: hoy, el siglo XVIII, la Edad Media y la Antigüedad.
INICIOS = [2460310.5, 2350000.5, 2150000.5, 1550000.5]
DIAS_DE_PLANETAS = 800
DIAS_DE_SOL_Y_LUNA = 366


def longitudes(codigo, inicio, dias, paso):
    p = {"format": "json", "COMMAND": f"'{codigo}'", "OBJ_DATA": "'NO'", "MAKE_EPHEM": "'YES'", "EPHEM_TYPE": "'OBSERVER'",
         "CENTER": "'500@399'", "START_TIME": f"'JD {inicio}'", "STOP_TIME": f"'JD {inicio + dias}'", "STEP_SIZE": f"'{paso}'",
         "TIME_TYPE": "'UT'", "QUANTITIES": "'31'", "ANG_FORMAT": "'DEG'", "CSV_FORMAT": "'YES'"}
    url = "https://ssd.jpl.nasa.gov/api/horizons.api?" + urllib.parse.urlencode(p)
    texto = json.loads(subprocess.run(["curl", "-s", "--max-time", "90", url], capture_output=True, text=True, check=True).stdout).get("result", "")
    if "$$SOE" not in texto:
        sys.exit(f"{codigo}: {texto[:300]}")
    filas = texto.split("$$SOE")[1].split("$$EOE")[0].strip().splitlines()
    return [float([x.strip() for x in f.split(",")[1:] if re.fullmatch(r"-?\d+(\.\d+)?", x.strip())][0]) for f in filas]


def giro(desde, hasta):
    return (hasta - desde + 180) % 360 - 180


def cambios_de_sentido(planeta, lon, inicio):
    for i in range(1, len(lon) - 1):
        antes, despues = giro(lon[i - 1], lon[i]), giro(lon[i], lon[i + 1])
        if (antes < 0) != (despues < 0):
            yield {"planeta": planeta, "jd": round(inicio + i - 0.5 + antes / (antes - despues), 2), "pasa_a": "retrogrado" if antes > 0 else "directo"}


def pasos_por(angulos, valores, inicio, paso):
    for i in range(len(valores) - 1):
        for nombre, objetivo in angulos.items():
            antes, despues = giro(objetivo, valores[i]), giro(objetivo, valores[i + 1])
            if antes < 0 <= despues and despues - antes < 90:
                yield {"id": nombre, "jd": round(inicio + (i - antes / (despues - antes)) * paso, 4)}


def main():
    cambios, lunas, estaciones = [], [], []
    for inicio in INICIOS:
        for planeta, codigo in PLANETAS.items():
            cambios += cambios_de_sentido(planeta, longitudes(codigo, inicio, DIAS_DE_PLANETAS, "1 d"), inicio)
        sol = longitudes("10", inicio, DIAS_DE_SOL_Y_LUNA, "3 h")
        luna = longitudes("301", inicio, DIAS_DE_SOL_Y_LUNA, "3 h")
        lunas += pasos_por({"nueva": 0, "llena": 180}, [(m - s) % 360 for s, m in zip(sol, luna)], inicio, 0.125)
        estaciones += pasos_por({"equinoccio_marzo": 0, "solsticio_junio": 90, "equinoccio_septiembre": 180, "solsticio_diciembre": 270}, sol, inicio, 0.125)
    fuente = "Calculado con longitudes de JPL Horizons (cantidad 31, geocentro, UT); lo hace herramientas/sucesos-horizons.py"
    SALIDA.write_text(json.dumps({"fuente": fuente, "cambios_de_sentido": cambios, "lunas": lunas, "estaciones": estaciones}, indent=0) + "\n", encoding="utf-8")
    print(f"{len(cambios)} cambios de sentido, {len(lunas)} lunas y {len(estaciones)} estaciones → {SALIDA}")


if __name__ == "__main__":
    main()
