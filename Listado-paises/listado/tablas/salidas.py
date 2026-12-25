"""Lo que escribe generar_tabla.py: cada archivo con su contenido, a partir de los CSV ya validados."""
from listado.comun import texto_csv
from listado.sugerencias.informe import sugerencias_md
from listado.tablas import exportes
from listado.tablas.columnas import COLUMNAS_PRIORIZACION
from listado.tablas.escenarios import escenarios_md
from listado.tablas.lectura import anios_tipicos, leer_banda
from listado.tablas.registros import (fila_genealogia, fila_pos, fila_priorizacion, ordenadas, paises_con_indices,
                                      registro_de_la_vista, registros_de_la_vista)
from listado.tablas.resumen import readme_con_resumen, resumen_md
from listado.tablas.textos import tabla_genealogia, tabla_pos
from listado.tablas.vista import vista_html


def salidas(rutas, paises, pos, lenguas, niveles):
    """([(ruta, contenido)], [Pais]) de las filas de paises.csv, paises_pos.csv y niveles_lenguas.csv, y el nivel
    de cada lengua."""
    pos_por_codigo = {f["codigo"]: f for f in pos}
    banda = leer_banda(rutas.banda_nacidos)
    cuentas = paises_con_indices(paises, pos_por_codigo, {f["lengua"]: f for f in lenguas})
    registros = [registro_de_la_vista(c, banda) for c in cuentas]
    priorizacion = [fila_priorizacion(c) for c in cuentas]
    exportadas = exportes.filas(paises, pos_por_codigo, {f["codigo"]: f for f in priorizacion}, banda)
    anios = anios_tipicos(rutas.datos_detalle)
    anios_vista = {"pob": anios["poblacion_millones"], "idh": anios["idh"]}
    return [
        (rutas.tabla_genealogia, tabla_genealogia(anios, ordenadas(map(fila_genealogia, cuentas)))),
        (rutas.tabla_pos, tabla_pos(ordenadas(map(fila_pos, cuentas)))),
        (rutas.priorizacion, texto_csv(COLUMNAS_PRIORIZACION, priorizacion)),
        (rutas.vista, vista_html(registros_de_la_vista(registros), anios_vista, rutas=rutas)),
        (rutas.escenarios, escenarios_md(registros)),
        (rutas.sugerencias, sugerencias_md(registros)),
        (rutas.exporte_json, exportes.json_texto(exportadas)),
        (rutas.exporte_sql, exportes.sql_texto(exportadas)),
        (rutas.readme, readme_con_resumen(resumen_md(registros, niveles), rutas.readme)),
    ], cuentas
