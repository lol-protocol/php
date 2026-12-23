"""El lector de objetos de R del formato XDR: la clase `Lector`, que va leyendo un objeto detrás de otro.

Lo usa leer_rda.py (que abre el archivo y reconoce su cabecera). Trata los bytes como datos: no ejecuta nada. Un tipo de
objeto que no conoce lo hace fallar en vez de adivinar. Solo biblioteca estándar.
"""
import struct

# Tipos de objeto de R (SEXPTYPE) que reconoce `Lector.item`, y las marcas de su cabecera de 32 bits.
SIMBOLO, ENTORNO, CARACTERES = 1, 4, 9
LOGICOS, ENTEROS, REALES, TEXTOS = 10, 13, 14, 16
LISTAS_GENERICAS, EXPRESIONES, BYTES = 19, 20, 24
PARES = (2, 5, 6, 17)                       # LISTSXP, LANGSXP...: un par (etiqueta, valor, resto)
ENTORNOS_ESPECIALES = (241, 242, 251, 252, 253)
NULO, REFERENCIA = 254, 255
TIENE_ATRIBUTOS, TIENE_ETIQUETA = 0x200, 0x400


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
