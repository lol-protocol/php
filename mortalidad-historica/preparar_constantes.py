"""Constantes de preparar_datos.py: décadas, identificadores de fuente y bandas de incertidumbre."""
from pathlib import Path


AQUI = Path(__file__).resolve().parent


DECADAS = range(1800, 2010, 10)          # 1800-1809 ... 2000-2009


PRIMERA_DECADA_POR_SEXO = 1950


# Identificadores de la columna `fuente`; el README («Fuentes») dice qué es cada uno.
FUENTE_E0 = "owid-larga"


FUENTE_E5 = "owid-larga+gapminder-0-5"


FUENTE_SEXO = "gapminder-sexo"


FUENTE_MODELO = "logquad"


FUENTE_MODELO_SEXO = "logquad-sexo"


FUENTE_RILEY = "riley-clio"


EDADES_DEL_MODELO = (15, 30, 45, 60)


# Bandas de incertidumbre: (década desde la que rige, semiancho de la esperanza al nacer en años, semiancho relativo de
# la mortalidad de 0 a 5 años, de dónde sale). Desde 1950 son **medidas**: el percentil 80 de lo que discrepan entre
# sí las revisiones de la ONU (0,59 años) y las dos fuentes de mortalidad infantil, Gapminder y CME (6,6 %), en
# 1950-2009. Antes de 1950 no hay una segunda fuente independiente (Gapminder y Clio Infra salen de la misma
# compilación de Riley y casi no discrepan: mediana de 0,03 años, lo que daría una precisión falsa), así que son
# **supuestos del proyecto**, no mediciones, y deliberadamente **prudentes** (anchos de ±5, ±8 y ±10 años, que
# cubren con holgura lo que la literatura suele dar para estimaciones de esas épocas): están ahí para que ninguna
# cifra parezca más firme de lo que es. Son un piso, no un techo.
BANDAS = (
    (1950, 0.6, 0.07, "medida"),
    (1900, 5.0, 0.20, "supuesto"),
    (1800, 8.0, 0.25, "supuesto"),
    (0, 10.0, 0.30, "supuesto"),
)


REGIONES_DE_RILEY = {"Africa": "África", "Americas": "América", "Asia": "Asia", "Europe": "Europa", "Oceania": "Oceanía"}


DECADA_MINIMA_ANTES_DE_1800 = 1500


# Edad media a la que mueren los niños que no llegan a los 5 años. Es un supuesto (en la práctica va de
# 0,5 a 1,5 años: casi todas esas muertes ocurren en el primer año). Su efecto sobre la esperanza a los
# 5 años es menor que q5/(1-q5) * 0,5 años (0,33 con una mortalidad de 400 por mil).
EDAD_MEDIA_MUERTE_ANTES_DE_5 = 1.0


FUENTE_INGLATERRA = "wrigley-schofield-owid"


FUENTE_LONDRES = "londres-owid"


FUENTE_COLERA = "thomas-2015-owid"


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
