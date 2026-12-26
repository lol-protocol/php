"""Lo que comparten los scripts de Listado-paises: lectura y escritura de CSV y años de los datos.

Todos los CSV del proyecto se escriben con el módulo csv (fines de línea \\r\\n) y se leen con
newline="" para conservarlos tal cual. Solo biblioteca estándar.
"""
import argparse
import csv
import io
from operator import itemgetter
from pathlib import Path

# Año de cada dato de paises.csv. Los demás (alfabetización, internet, libertad, democracia y
# corrupción) varían por país: datos_detalle.csv guarda el año de cada uno.
ANIO_POBLACION = 2024
ANIO_IDH = 2025
ANIO_PIB_PPA = 2023
ANIO_PIB_NOMINAL = 2024  # si falta, el último año con dato desde ANIO_PIB_NOMINAL_MINIMO
ANIO_PIB_NOMINAL_MINIMO = 2021
ANIO_EMIGRANTES = 2024


def analizador(documentacion):
    """El lector de argumentos de un script; la ayuda es la primera línea de su cabecera."""
    return argparse.ArgumentParser(description=documentacion.split("\n")[0])


def leer_argumentos(documentacion, obligatorios, argv, opcionales=()):
    """Los argumentos de un script que pide una ruta por cada nombre de `obligatorios`; los `opcionales` que
    faltan quedan en None."""
    ap = analizador(documentacion)
    for nombre in (*obligatorios, *opcionales):
        ap.add_argument(f"--{nombre}", required=nombre in obligatorios)
    return ap.parse_args(argv)


def leer_csv(ruta):
    """(columnas, filas como dict) de un CSV."""
    with Path(ruta).open(encoding="utf-8", newline="") as f:
        lector = csv.DictReader(f)
        return lector.fieldnames, list(lector)


def filas_csv(ruta, opcional=False):
    """Solo las filas, como dict. Con opcional=True, un archivo que no existe no tiene ninguna."""
    return [] if opcional and not Path(ruta).exists() else leer_csv(ruta)[1]


def serie_por_clave(filas, clave, anio, valor, convertir=float):
    """{clave: {año: valor}} de las filas. clave, anio y valor son el nombre de su columna o una función de la fila.

    Salta las filas sin clave o con el valor vacío: es lo que hacían, cada uno por su lado, los
    lectores de preparar_datos.py.
    """
    clave, anio, valor = (itemgetter(c) if isinstance(c, str) else c for c in (clave, anio, valor))
    datos = {}
    for f in filas:
        k, v = clave(f), valor(f)
        if k and v not in ("", None):
            datos.setdefault(k, {})[int(anio(f))] = convertir(v)
    return datos


def lista(elementos, vacio="ninguno"):
    """Los elementos separados por comas para un mensaje, o `vacio` si no hay ninguno."""
    return ", ".join(elementos) or vacio


def texto_csv(columnas, filas):
    """El CSV de unas filas dict, como texto."""
    salida = io.StringIO()
    escritor = csv.DictWriter(salida, fieldnames=columnas)
    escritor.writeheader()
    escritor.writerows(filas)
    return salida.getvalue()


def escribir_bytes(ruta, contenido):
    """Escribe a un archivo aparte y lo renombra al final: si algo falla a la mitad, `ruta` queda como
    estaba. paises.csv y paises_pos.csv tienen juicio propio escrito a mano, que no se puede rehacer."""
    ruta = Path(ruta)
    parcial = ruta.with_name(ruta.name + ".parcial")
    parcial.write_bytes(contenido)
    parcial.replace(ruta)


def escribir_texto(ruta, texto):
    """El texto en UTF-8, con sus fines de línea tal cual."""
    escribir_bytes(ruta, texto.encode("utf-8"))


def escribir_dicts(ruta, columnas, filas):
    escribir_texto(ruta, texto_csv(columnas, filas))


def escribir_filas(ruta, encabezado, filas):
    salida = io.StringIO()
    escritor = csv.writer(salida)
    escritor.writerow(encabezado)
    escritor.writerows(filas)
    escribir_texto(ruta, salida.getvalue())
