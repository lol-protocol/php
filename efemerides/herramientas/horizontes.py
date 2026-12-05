#!/usr/bin/env python3
"""Baja de JPL Horizons las longitudes eclípticas geocéntricas que usan las pruebas como referencia independiente.

Escribe datos/referencia-horizons.json: para 157 días julianos en tiempo terrestre (TT) entre 3000 a. C. y
3000 d. C. (la mitad repartida por todo el rango, el resto entre 1800 y 2050), la longitud aparente de cada
cuerpo vista desde el centro de la Tierra. Mars a Neptune se piden como baricentro de su sistema (4 a 8):
Horizons no tiene el centro de Marte antes de 1600, y la diferencia con el centro del planeta es de
milésimas de grado. Las fechas salen de una semilla fija, así que rehacerlo da las mismas.

Solo hace falta cuando se quiera rehacer la referencia (necesita red, y lo corre una persona, no la CI):
    python3 -I herramientas/horizontes.py
"""
import json
import random
import re
import subprocess
import sys
import urllib.parse
from pathlib import Path

SALIDA = Path(__file__).resolve().parent.parent / "datos" / "referencia-horizons.json"
CUERPOS = {"sol": "10", "luna": "301", "mercurio": "199", "venus": "299", "marte": "4",
           "jupiter": "5", "saturno": "6", "urano": "7", "neptuno": "8"}
J2000 = 2451545.0


def fechas():
    azar = random.Random(20261130)
    # Mismas llamadas, en el mismo orden, que cuando se generó la referencia: las que caen después del año 3000 se descartan.
    jds = [round(azar.uniform(J2000 - 5000 * 365.2425, J2000 + 4000 * 365.2425), 4) for _ in range(120)]
    jds += [round(azar.uniform(2378496.5, 2469807.5), 4) for _ in range(80)]
    return [jd for jd in sorted(set(jds)) if 2000 + (jd - J2000) / 365.25 < 3001]


def consulta(codigo, lote):
    p = {"format": "json", "COMMAND": f"'{codigo}'", "OBJ_DATA": "'NO'", "MAKE_EPHEM": "'YES'",
         "EPHEM_TYPE": "'OBSERVER'", "CENTER": "'500@399'", "TLIST": "'" + " ".join(map(str, lote)) + "'",
         "TIME_TYPE": "'TT'", "QUANTITIES": "'31'", "ANG_FORMAT": "'DEG'", "CSV_FORMAT": "'YES'", "TLIST_TYPE": "'JD'"}
    url = "https://ssd.jpl.nasa.gov/api/horizons.api?" + urllib.parse.urlencode(p)
    salida = subprocess.run(["curl", "-s", "--max-time", "90", url], capture_output=True, text=True, check=True).stdout
    return json.loads(salida).get("result", "")


def main():
    jds = fechas()
    longitudes = {}
    for nombre, codigo in CUERPOS.items():
        longitudes[nombre] = {}
        for i in range(0, len(jds), 40):
            lote = jds[i:i + 40]
            texto = consulta(codigo, lote)
            if "$$SOE" not in texto:
                sys.exit(f"{nombre}: {texto[:300]}")
            filas = texto.split("$$SOE")[1].split("$$EOE")[0].strip().splitlines()
            assert len(filas) == len(lote)
            for jd, fila in zip(lote, filas):
                numeros = [x.strip() for x in fila.split(",")[1:] if re.fullmatch(r"-?\d+(\.\d+)?", x.strip())]
                longitudes[nombre][str(jd)] = float(numeros[0])
    SALIDA.write_text(json.dumps({
        "fuente": "JPL Horizons (https://ssd.jpl.nasa.gov/api/horizons.api), cantidad 31, observador en el geocentro (500@399)",
        "tiempo": "TT (días julianos)", "jds": jds, "longitudes": longitudes}, indent=0) + "\n", encoding="utf-8")
    print(f"{len(jds)} fechas, {len(CUERPOS)} cuerpos → {SALIDA}")


if __name__ == "__main__":
    main()
