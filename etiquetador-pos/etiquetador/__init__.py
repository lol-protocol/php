"""Etiquetador POS de Contrastocolor: texto en español a palabras con su categoría UPOS.

Uso como biblioteca:

    from etiquetador import Etiquetador
    et = Etiquetador.cargar()          # modelo/spa.json.gz y el léxico de colores
    for token in et.etiquetar("Del cielo azul cayó una rosa."):
        print(token.texto, [(p.forma, p.upos, p.origen) for p in token.palabras])

Solo biblioteca estándar.
"""
from .etiquetador import Etiquetador, Palabra, Token

__all__ = ["Etiquetador", "Palabra", "Token"]
