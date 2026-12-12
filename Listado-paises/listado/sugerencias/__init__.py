"""Sugerencias de IG, IO e IL calculadas desde los datos, para revisar el juicio propio.

Los tres índices son juicio propio (ver README.md, rúbricas). Este módulo ajusta, para cada uno,
una regresión lineal por mínimos cuadrados sobre columnas de datos de paises.csv, con los
puntajes actuales como objetivo. No reemplaza el juicio: marca los países donde el puntaje se
aparta del patrón del resto en al menos DESVIO_MINIMO puntos, que son los que conviene revisar.

Lo usa generar_tabla.py, que escribe sugerencias_indices.md y lo comprueba con --comprobar.
Solo biblioteca estándar.
"""
