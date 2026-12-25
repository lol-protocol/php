"""La consulta a JPL Horizons que comparten horizontes.py, sucesos-horizons.py y salidas-horizons.py.

No se corre solo. Los tres lo importan añadiendo su carpeta a sys.path, porque con `python3 -I` no está puesta.
"""
import json
import re
import subprocess
import sys
import urllib.parse

API = "https://ssd.jpl.nasa.gov/api/horizons.api"


def numeros(fila):
    """Los números de una fila CSV de Horizons, sin la fecha (la primera columna) ni las columnas vacías o de letras."""
    return [float(x.strip()) for x in fila.split(",")[1:] if re.fullmatch(r"-?\d+(\.\d+)?", x.strip())]


def filas_de(texto, etiqueta):
    """Las filas entre $$SOE y $$EOE de una respuesta, ya en números. Sale con el mensaje de Horizons si no hay tabla."""
    if "$$SOE" not in texto:
        sys.exit(f"{etiqueta}: {texto[:300]}")
    return [numeros(f) for f in texto.split("$$SOE")[1].split("$$EOE")[0].strip().splitlines()]


def observar(codigo, etiqueta, parametros):
    """Pide a Horizons una tabla de observador del cuerpo `codigo`; `parametros` van tal cual, ya con sus comillas si las piden."""
    p = {"format": "json", "COMMAND": f"'{codigo}'", "OBJ_DATA": "'NO'", "MAKE_EPHEM": "'YES'", "EPHEM_TYPE": "'OBSERVER'",
         "ANG_FORMAT": "'DEG'", "CSV_FORMAT": "'YES'", **parametros}
    url = API + "?" + urllib.parse.urlencode(p)
    salida = subprocess.run(["curl", "-s", "--max-time", "90", url], capture_output=True, text=True, check=True).stdout
    return filas_de(json.loads(salida).get("result", ""), etiqueta)
