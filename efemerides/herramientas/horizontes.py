#!/usr/bin/env python3
"""Baja de JPL Horizons las longitudes eclípticas geocéntricas que usan las pruebas como referencia independiente.

Escribe datos/estatico/referencia-horizons.json: para 157 días julianos entre 3000 a. C. y 3000 d. C. (más de la mitad entre
1800 y 2050, el resto repartido por todo el rango), la longitud aparente de cada cuerpo vista desde el centro de la
Tierra, dos veces:

  longitudes     el día juliano leído como tiempo terrestre (TT): mide el error del modelo solo.
  longitudes_ut  el mismo número leído como tiempo universal (UT): mide el error de todo el cálculo, ΔT incluido
                 (la diferencia entre TT y UT, que Horizons toma de su propia tabla).

Mars a Neptune se piden como baricentro de su sistema (4 a 8): Horizons no tiene el centro de Marte antes de 1600, y la
diferencia con el centro del planeta es de milésimas de grado. Las fechas salen de una semilla fija, así que rehacerlo da
las mismas.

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

SALIDA = Path(__file__).resolve().parent.parent / "datos" / "estatico" / "referencia-horizons.json"
CUERPOS = {"sol": "10", "luna": "301", "mercurio": "199", "venus": "299", "marte": "4",
           "jupiter": "5", "saturno": "6", "urano": "7", "neptuno": "8"}
J2000 = 2451545.0


def fechas():
    azar = random.Random(20261130)
    # Mismas llamadas, en el mismo orden, que cuando se generó la referencia: las que caen después del año 3000 se descartan.
    jds = [round(azar.uniform(J2000 - 5000 * 365.2425, J2000 + 4000 * 365.2425), 4) for _ in range(120)]
    jds += [round(azar.uniform(2378496.5, 2469807.5), 4) for _ in range(80)]
    return [jd for jd in sorted(set(jds)) if 2000 + (jd - J2000) / 365.25 < 3001]


def consulta(codigo, lote, tiempo):
    p = {"format": "json", "COMMAND": f"'{codigo}'", "OBJ_DATA": "'NO'", "MAKE_EPHEM": "'YES'",
         "EPHEM_TYPE": "'OBSERVER'", "CENTER": "'500@399'", "TLIST": "'" + " ".join(map(str, lote)) + "'",
         "TIME_TYPE": f"'{tiempo}'", "QUANTITIES": "'31'", "ANG_FORMAT": "'DEG'", "CSV_FORMAT": "'YES'", "TLIST_TYPE": "'JD'"}
    url = "https://ssd.jpl.nasa.gov/api/horizons.api?" + urllib.parse.urlencode(p)
    salida = subprocess.run(["curl", "-s", "--max-time", "90", url], capture_output=True, text=True, check=True).stdout
    return json.loads(salida).get("result", "")


def longitudes(jds, tiempo):
    resultado = {}
    for nombre, codigo in CUERPOS.items():
        resultado[nombre] = {}
        for i in range(0, len(jds), 40):
            lote = jds[i:i + 40]
            texto = consulta(codigo, lote, tiempo)
            if "$$SOE" not in texto:
                sys.exit(f"{nombre} ({tiempo}): {texto[:300]}")
            filas = texto.split("$$SOE")[1].split("$$EOE")[0].strip().splitlines()
            assert len(filas) == len(lote)
            for jd, fila in zip(lote, filas):
                numeros = [x.strip() for x in fila.split(",")[1:] if re.fullmatch(r"-?\d+(\.\d+)?", x.strip())]
                resultado[nombre][str(jd)] = float(numeros[0])
    return resultado


def main():
    jds = fechas()
    SALIDA.write_text(json.dumps({
        "fuente": "JPL Horizons (https://ssd.jpl.nasa.gov/api/horizons.api), cantidad 31, observador en el geocentro (500@399)",
        "tiempo": "jds son días julianos: `longitudes` los lee como TT y `longitudes_ut` como UT",
        "jds": jds, "longitudes": longitudes(jds, "TT"), "longitudes_ut": longitudes(jds, "UT")}, indent=0) + "\n", encoding="utf-8")
    print(f"{len(jds)} fechas, {len(CUERPOS)} cuerpos, TT y UT → {SALIDA}")


if __name__ == "__main__":
    main()
