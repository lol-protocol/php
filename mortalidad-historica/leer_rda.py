"""Lector mínimo de archivos .rda de R (serialización XDR), solo para extraer datos numéricos.

Lo usa preparar_datos.py para leer los coeficientes del modelo log-cuadrático. Trata el archivo como datos: no
ejecuta nada de lo que contiene. Soporta lo que hay en esos archivos (listas con nombre, vectores, cadenas,
atributos y data.frame); un tipo que no conoce lo hace fallar en vez de adivinar. Solo biblioteca estándar.
"""
import bz2
import gzip
import lzma
import struct

# Tipos de objeto de R (SEXPTYPE) que reconoce `Lector.item`, y las marcas de su cabecera de 32 bits.
SIMBOLO, ENTORNO, CARACTERES = 1, 4, 9
LOGICOS, ENTEROS, REALES, TEXTOS = 10, 13, 14, 16
LISTAS_GENERICAS, EXPRESIONES, BYTES = 19, 20, 24
PARES = (2, 5, 6, 17)                       # LISTSXP, LANGSXP...: un par (etiqueta, valor, resto)
ENTORNOS_ESPECIALES = (241, 242, 251, 252, 253)
NULO, REFERENCIA = 254, 255
TIENE_ATRIBUTOS, TIENE_ETIQUETA = 0x200, 0x400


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


class Lector:
    def __init__(self, datos):
        self.datos, self.posicion, self.referencias = datos, 0, []

    def entero(self):
        valor = struct.unpack(">i", self.datos[self.posicion:self.posicion + 4])[0]
        self.posicion += 4
        return valor

    def reales(self, cuantos):
        valores = struct.unpack(f">{cuantos}d", self.datos[self.posicion:self.posicion + 8 * cuantos])
        self.posicion += 8 * cuantos
        return list(valores)

    def crudo(self, cuantos):
        valor = self.datos[self.posicion:self.posicion + cuantos]
        self.posicion += cuantos
        return valor

    def longitud(self):
        cuantos = self.entero()
        if cuantos == -1:                   # vector largo: la longitud viene en dos mitades
            cuantos = (self.entero() << 32) + self.entero()
        return cuantos

    def con_atributos(self, valor, tiene_atributos):
        return ("attr", valor, self.item()) if tiene_atributos else valor

    def item(self):
        marcas = self.entero()
        tipo, tiene_atributos, tiene_etiqueta = marcas & 0xFF, bool(marcas & TIENE_ATRIBUTOS), bool(marcas & TIENE_ETIQUETA)
        if tipo == NULO:
            return None
        if tipo in ENTORNOS_ESPECIALES:
            return ("env-especial", tipo)
        if tipo == REFERENCIA:
            return self.referencias[(marcas >> 8) - 1]
        if tipo == SIMBOLO:
            simbolo = self.item()
            self.referencias.append(simbolo)
            return simbolo
        if tipo == CARACTERES:
            largo = self.entero()
            return None if largo == -1 else self.crudo(largo).decode("utf-8", "replace")
        if tipo in PARES:
            atributos = self.item() if tiene_atributos else None
            etiqueta = self.item() if tiene_etiqueta else None
            valor, resto = self.item(), self.item()
            return ("par", etiqueta, valor, resto, atributos)
        if tipo == ENTORNO:
            self.entero()
            self.referencias.append(("env",))
            for _ in range(4):
                self.item()
            return ("env",)
        if tipo in (LOGICOS, ENTEROS):
            return self.con_atributos([self.entero() for _ in range(self.longitud())], tiene_atributos)
        if tipo == REALES:
            return self.con_atributos(self.reales(self.longitud()), tiene_atributos)
        if tipo in (TEXTOS, LISTAS_GENERICAS, EXPRESIONES):
            return self.con_atributos([self.item() for _ in range(self.longitud())], tiene_atributos)
        if tipo == BYTES:
            return self.con_atributos(self.crudo(self.longitud()), tiene_atributos)
        raise ValueError(f"tipo no soportado {tipo} en {self.posicion}")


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
