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
import argparse
import sys

from listado.comun import texto_csv
from listado.rutas import RUTAS
from listado.sugerencias.desvios import desvios_por_pais
from listado.sugerencias.informe import sugerencias_md
from listado.tablas import exportes
from listado.tablas.columnas import COLUMNAS_PRIORIZACION, COLUMNAS_NIVELES, COLUMNAS_PAISES, COLUMNAS_POS
from listado.tablas.escenarios import ESCENARIOS_GEN, ESCENARIOS_POS, escenarios_md
from listado.tablas.formato import comprobar_o_escribir
from listado.tablas.lectura import anios_tipicos, leer, leer_banda
from listado.tablas.registros import (CLAVES_SIN_USO_EN_LA_VISTA, fila_genealogia, fila_pos, fila_priorizacion,
                                      paises_con_indices, registro_de_la_vista)
from listado.tablas.resumen import readme_con_resumen, resumen_md
from listado.tablas.textos import tabla_genealogia, tabla_pos
from listado.tablas.validacion import validar
from listado.tablas.vista import vista_html


def ordenadas(filas):
    """Las filas de una tabla, de mayor a menor prioridad y con los excluidos al final: lo último de cada una."""
    return [fila for *_, fila in sorted(filas, key=lambda x: (x[0], x[1], x[2]))]


def por_escenario(d, escenarios):
    """[puntaje, si está excluido] del país en cada escenario."""
    return [[puntaje(d), excluido(d)] for _, puntaje, excluido in escenarios]


def registros_de_la_vista(registros):
    """Los registros con el puntaje y la exclusión de cada escenario, y los índices que se apartan de los datos."""
    marcas = desvios_por_pais(registros)
    return [{**{k: v for k, v in d.items() if k not in CLAVES_SIN_USO_EN_LA_VISTA},
             "eg": por_escenario(d, ESCENARIOS_GEN), "ep": por_escenario(d, ESCENARIOS_POS),
             "sg": marcas.get(d["c"], {})} for d in registros]


def main(comprobar=False, rutas=RUTAS):
    paises = leer(rutas.paises, COLUMNAS_PAISES)
    pos = leer(rutas.paises_pos, COLUMNAS_POS)
    filas_lenguas = leer(rutas.niveles_lenguas, COLUMNAS_NIVELES)
    niveles = validar(paises, pos, filas_lenguas)
    lenguas = {f["lengua"]: f for _, f in filas_lenguas}

    pos_por_codigo = {f["codigo"]: f for _, f in pos}
    banda = leer_banda(rutas.banda_nacidos)
    cuentas = paises_con_indices(paises, pos_por_codigo, lenguas)
    registros = [registro_de_la_vista(c, banda) for c in cuentas]
    filas_priorizacion = [fila_priorizacion(c) for c in cuentas]

    anios = anios_tipicos(rutas.datos_detalle)
    anios_vista = {"pob": anios["poblacion_millones"], "idh": anios["idh"]}
    exportadas = exportes.filas([f for _, f in paises], pos_por_codigo, {f["codigo"]: f for f in filas_priorizacion}, banda)
    salidas = [
        (rutas.tabla_genealogia, tabla_genealogia(anios, ordenadas([fila_genealogia(c) for c in cuentas]))),
        (rutas.tabla_pos, tabla_pos(ordenadas([fila_pos(c) for c in cuentas]))),
        (rutas.priorizacion, texto_csv(COLUMNAS_PRIORIZACION, filas_priorizacion)),
        (rutas.vista, vista_html(registros_de_la_vista(registros), anios_vista, rutas=rutas)),
        (rutas.escenarios, escenarios_md(registros)),
        (rutas.sugerencias, sugerencias_md(registros)),
        (rutas.exporte_json, exportes.json_texto(exportadas)), (rutas.exporte_sql, exportes.sql_texto(exportadas)),
        (rutas.readme, readme_con_resumen(resumen_md(registros, niveles), rutas.readme))]
    desactualizadas = comprobar_o_escribir(salidas, comprobar)
    if comprobar and desactualizadas:
        sys.exit(f"No están al día: {', '.join(desactualizadas)}. "
                 "Ejecuta python3 generar_tabla.py y confirma el resultado.")

    accion = "al día" if comprobar else "escritas"
    print(f"{len(paises)} países. Genealogía: {sum(c.excluido_gen for c in cuentas)} excluidos ({rutas.tabla_genealogia.name}). "
          f"POS: {sum(c.excluido_pos for c in cuentas)} excluidos ({rutas.tabla_pos.name}). Tablas, {rutas.priorizacion.name}, "
          f"{rutas.vista.name}, {rutas.escenarios.name}, {rutas.sugerencias.name} y exportes/ {accion}.")


if __name__ == "__main__":
    # argparse y no «in sys.argv»: con un argumento mal escrito (--comprobr) se reescribía todo sin avisar.
    ap = argparse.ArgumentParser(description=__doc__.split("\n")[0])
    ap.add_argument("--comprobar", action="store_true", help="falla si las salidas no están al día; no escribe")
    main(comprobar=ap.parse_args().comprobar)
