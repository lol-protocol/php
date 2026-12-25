#!/usr/bin/env python3
"""Genera los marcalibros a partir de datos/estaticos/catalogo/taxonomia.yaml.

Uso, desde la raíz del repo:
    python generator/bin/construir.py --all
    python generator/bin/construir.py --movimiento romanticismo
    python generator/bin/construir_paralelo.py        # todo, un proceso por movimiento

Reglas de formato:
- Cada marcalibro sale en un solo formato.
- La variante 01 de cada autor es JPG (paisaje rasterizado con grano).
- El resto son SVG.

La lógica está repartida en generator/construccion/ (asignación, pieza, caché, claves, hojas…); aquí solo se ordena.
"""
import _arranque  # noqa: F401
import argparse


import texto as tx
from construccion import ajustes
from construccion.asignacion import cargar_animos
from construccion.cache import cargar_cache, guardar_cache_mezclando
from construccion.catalogo import copiar_muestras, escribir_manifest, retirar_huerfanos
from construccion.claves import hash_generador
from construccion.frases import cargar_frases
from construccion.informes import hacer_hojas, imprimir_resumen, validar_archivos
from construccion.proceso import procesar_piezas
from plantillas import NOMBRES_ARQUETIPOS, PALETAS
from qa import validar_frases, validar_taxonomia
from nucleo.rutas import del_catalogo, taxonomia


def _argumentos(argv):
    ap = argparse.ArgumentParser(description="Genera marcalibros desde la taxonomía.")
    ap.add_argument("--all", action="store_true", help="genera todos los movimientos")
    ap.add_argument("--movimiento", help="genera solo un movimiento, por id")
    ap.add_argument("--forzar", action="store_true", help="ignora la caché y rehace todas las piezas")
    args = ap.parse_args(argv)
    if not args.all and not args.movimiento:
        ap.error("indica --all o --movimiento <id>")
    return ap, args


def _taxonomia_valida(config, animos):
    motivos = del_catalogo("motivos.yaml", ajustes.CATALOGO)
    problemas = validar_taxonomia(config, motivos, animos, set(NOMBRES_ARQUETIPOS), PALETAS)
    problemas += [f"frases: {p}" for p in validar_frases(cargar_frases(), tx.soporta)]
    for p in problemas:
        print(f"  ✗ taxonomía: {p}")
    return not problemas


def main(argv=None):
    ap, args = _argumentos(argv)
    config = taxonomia(ajustes.CATALOGO)
    animos = cargar_animos()
    if not _taxonomia_valida(config, animos):
        return 1
    filtro = None if args.all else args.movimiento
    ids_movimientos = [m["id"] for m in config["movimientos"]]
    propios = set(ids_movimientos) if args.all else {args.movimiento}  # movimientos que esta ejecución regenera

    cache = {} if args.forzar else cargar_cache()
    lote = procesar_piezas(config, filtro, animos, ids_movimientos, propios, cache, hash_generador())
    if not lote.generados:
        ap.error(f"no hay movimientos con id '{args.movimiento}'")

    rehechos = {e["movimiento"] for e in lote.generados}
    entradas = escribir_manifest(lote.generados)
    # Caché: se conservan los demás movimientos (los que haya ahora en disco) y se sustituyen los regenerados.
    guardar_cache_mezclando(lote.nueva_cache, rehechos)
    retirar_huerfanos(lote.generados, rehechos, ids_movimientos)
    errores = validar_archivos(lote) + len(lote.fallidas)
    hojas = hacer_hojas(lote, rehechos)
    copiar_muestras(lote.generados, lote.rutas)
    imprimir_resumen(lote, hojas, errores, len(entradas))
    return 1 if errores else 0


if __name__ == "__main__":
    raise SystemExit(main())
