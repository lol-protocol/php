"""Lector mínimo de archivos .rda de R (serialización XDR), solo para extraer datos numéricos.

Lo usa preparar_datos.py para leer los coeficientes del modelo log-cuadrático. Trata el archivo como datos: no
ejecuta nada de lo que contiene. Soporta lo que hay en esos archivos (listas con nombre, vectores, cadenas,
atributos y data.frame); un tipo que no conoce lo hace fallar en vez de adivinar. Solo biblioteca estándar.
Este archivo abre y reconoce el .rda y da sus objetos con nombre; el lector de cada tipo está en leer_rda_lector.py.
"""
import bz2
import gzip
import lzma

from leer_rda_lector import Lector   # los tests también lo piden como leer_rda.Lector


def abrir(ruta):
    """Los bytes del archivo, descomprimidos si venían en gzip, bz2 o xz."""
    with open(ruta, "rb") as archivo:
        datos = archivo.read()
    for descomprimir in (gzip.decompress, bz2.decompress, lzma.decompress):
        try:
            return descomprimir(datos)
        except Exception:
            pass
    return datos


def cargar(ruta):
    """La raíz del .rda: un pairlist de objetos con nombre (ver `aplanar`)."""
    datos = abrir(ruta)
    # Con comprobaciones explícitas y no con `assert`: con `python -O` un assert desaparece y el archivo se leería mal.
    if datos[:5] not in (b"RDX2\n", b"RDX3\n"):
        raise ValueError(f"no es un .rda de R: empieza por {datos[:6]!r}")
    if datos[5:7] != b"X\n":
        raise ValueError("el .rda no está en formato XDR")
    lector = Lector(datos)
    lector.posicion = 7
    version = lector.entero()
    lector.entero()
    lector.entero()
    if version == 3:
        lector.crudo(lector.entero())       # la codificación de texto del archivo
    return lector.item()


def aplanar(par):
    """{nombre: valor} de un pairlist."""
    objetos = {}
    while par:
        _, etiqueta, valor, resto, _ = par
        objetos[etiqueta] = valor
        par = resto
    return objetos


def atributos_de(objeto):
    """[(nombre, valor)] de los atributos de un objeto leído por `cargar` (la terna ("attr", valor, pairlist))."""
    atributos, par = [], objeto[2]
    while par:
        _, nombre, valor, resto, _ = par
        atributos.append((nombre, valor))
        par = resto
    return atributos


def atributo_de(objeto, nombre):
    """El valor del atributo `nombre` (por ejemplo "names") de un objeto leído por `cargar`."""
    for clave, valor in atributos_de(objeto):
        if clave == nombre:
            return valor
    raise KeyError(f"el objeto de R no tiene el atributo «{nombre}»")
