#!/usr/bin/env python3
"""Valida los CSV y genera las tablas, priorizacion.csv, la vista, los informes, los exportes y el resumen del README.

Uso: python3 generar_tabla.py               valida y escribe todas las salidas
     python3 generar_tabla.py --comprobar   valida y falla si las salidas no están al día (no escribe)
     (solo biblioteca estándar de Python 3)

Genealogía (paises.csv):      prioridad = IG x IO;  excluido si IO <= UMBRAL_GENEALOGIA
Etiquetador POS (paises_pos.csv): prioridad = IL x IP local;  excluido si IP local <= UMBRAL_POS e IO <= UMBRAL_GENEALOGIA
  IP debe ser el máximo de los niveles (niveles_lenguas.csv) de las lenguas de idioma_principal.
  IP local debe ser el nivel de la primera lengua listada (la lengua local).
  El nivel de cada lengua debe salir de sus palabras anotadas (nivel_por_palabras).
Topes por datos: IL no puede superar el de su alfabetización (TOPES_IL), ni IO el de sus usuarios
de internet (TOPE_IO_INTERNET).
"""
import sys

from listado.comun import analizador
from listado.rutas import RUTAS
from listado.tablas.columnas import COLUMNAS_NIVELES, COLUMNAS_PAISES, COLUMNAS_POS
from listado.tablas.formato import comprobar_o_escribir
from listado.tablas.lectura import leer
from listado.tablas.salidas import salidas
from listado.tablas.validacion import validar


def main(comprobar=False, rutas=RUTAS):
    tablas = [leer(rutas.paises, COLUMNAS_PAISES), leer(rutas.paises_pos, COLUMNAS_POS),
              leer(rutas.niveles_lenguas, COLUMNAS_NIVELES)]
    niveles = validar(*tablas)
    archivos, cuentas = salidas(rutas, *([f for _, f in tabla] for tabla in tablas), niveles)
    desactualizadas = comprobar_o_escribir(archivos, comprobar)
    if comprobar and desactualizadas:
        sys.exit(f"No están al día: {', '.join(desactualizadas)}. "
                 "Ejecuta python3 generar_tabla.py y confirma el resultado.")

    accion = "al día" if comprobar else "escritas"
    print(f"{len(cuentas)} países. Genealogía: {sum(c.excluido_gen for c in cuentas)} excluidos ({rutas.tabla_genealogia.name}). "
          f"POS: {sum(c.excluido_pos for c in cuentas)} excluidos ({rutas.tabla_pos.name}). Tablas, {rutas.priorizacion.name}, "
          f"{rutas.vista.name}, {rutas.escenarios.name}, {rutas.sugerencias.name} y exportes/ {accion}.")


if __name__ == "__main__":
    # argparse y no «in sys.argv»: con un argumento mal escrito (--comprobr) se reescribía todo sin avisar.
    ap = analizador(__doc__)
    ap.add_argument("--comprobar", action="store_true", help="falla si las salidas no están al día; no escribe")
    main(comprobar=ap.parse_args().comprobar)
