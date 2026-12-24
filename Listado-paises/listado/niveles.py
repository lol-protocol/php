"""Niveles de las lenguas (1 a 5) y los topes que los datos ponen a IL e IO."""
import re

# Nivel de una lengua según sus palabras anotadas (Universal Dependencies + MasakhaPOS):
# (mínimo de palabras, nivel). Sin ninguna, nivel 1.
UMBRALES_NIVEL = [(500_000, 5), (100_000, 4), (10_000, 3), (1, 2)]

# Alfabetización de adultos (%) -> IL máximo: (mínimo, tope). Por debajo de 50, IL 1. Sin dato, sin tope.
TOPES_IL = [(97, 5), (90, 4), (75, 3), (50, 2)]

TOPE_IO_INTERNET = (60, 3)  # con menos del 60 % de usuarios de internet, IO como máximo 3


# Lo que escribe prefijo_ip, para poder quitarlo de un comentario ya escrito.
PREFIJO_IP = re.compile(r"^IP por .*? \(mejor recurso listado\)\.\s*")


def lenguas_de(fila):
    """Las lenguas de una fila de paises_pos.csv, la local primero."""
    return [l.strip() for l in fila["idioma_principal"].split(";")]


def reparto_por_nivel(niveles):
    """«5: 21, 4: 26, …»: cuántos hay de cada nivel, del más alto al más bajo."""
    niveles = list(niveles)
    return ", ".join(f"{n}: {niveles.count(n)}" for n in range(5, 0, -1))


def _por_tramos(valor, tramos):
    """El resultado del primer tramo (mínimo, resultado) al que llega el valor; 1 si no llega a ninguno."""
    return next((resultado for minimo, resultado in tramos if valor >= minimo), 1)


def nivel_por_palabras(palabras):
    return _por_tramos(palabras, UMBRALES_NIVEL)


def tope_il(alfabetizacion):
    return _por_tramos(alfabetizacion, TOPES_IL)


def lenguas_sin_nivel(lenguas, niveles):
    return [l for l in lenguas if l not in niveles]


def ip_del_pais(lenguas, niveles):
    """(IP, IP local): el nivel más alto de sus lenguas y el de la primera."""
    return max(niveles[l] for l in lenguas), niveles[lenguas[0]]


def prefijo_ip(lenguas, niveles):
    """«IP por <lengua> (mejor recurso listado).» si la mejor lengua supera a la local; si no, ""."""
    mejor = max(lenguas, key=lambda l: niveles[l])  # max devuelve la primera con el nivel más alto
    return f"IP por {mejor} (mejor recurso listado)." if niveles[mejor] > niveles[lenguas[0]] else ""

