"""Baja los datos del Banco Mundial y escribe en datos/generados/ el listado por país y el ingreso por decil.

Uso: python3 descarga-wb.py   (tarda unos 10 minutos; los indicadores están en datos/indicadores.tsv)
"""
import sys
from _derivar import EXTRA, derivar
from _entradas import DATOS, GENERADOS, clave_valor, leer_tsv, texto_tsv
from _ingreso import CABECERA_PERFILES, perfiles_desde_pip
from _wb_api import lista_paises, mapa_claves, pip_csv, serie, ultimo

def formatear(valor, columna):
	if columna == "poblacion":
		return str(int(round(valor)))
	return f"{valor:.2f}"

def bajar(indicadores, mapa, config):	# {columna: {iso3: {año: valor}}}
	datos = {}
	for ind in indicadores:
		print("indicador:", ind["codigo"], file=sys.stderr, flush=True)
		crudo = serie(ind["codigo"], mapa, int(config["lote_paises"]))
		if ind["cero_es_vacio"] == "si":	# en estos un 0 es "no se preguntó", no un cero real
			crudo = {iso: {a: v for a, v in s.items() if v > 0} for iso, s in crudo.items()}
		datos[ind["columna"]] = {iso: s for iso, s in crudo.items() if s}
	return datos

def escribir_listado(paises, indicadores, datos, config):
	principales = [i["columna"] for i in indicadores if i["tipo"] == "ultimo"]	# "serie" solo sirve para convertir
	cabecera = ["iso3", "pais", "region", "ingreso"] + [c for col in principales for c in (col, col + "_anio")]
	filas = []
	for iso3 in sorted(paises, key=lambda i: paises[i]["name"]):
		p = paises[iso3]
		fila = {"iso3": iso3, "pais": p["name"], "region": p["region"]["value"], "ingreso": p["incomeLevel"]["value"]}
		for col in principales:
			fila[col], fila[col + "_anio"] = "", ""
			if iso3 in datos[col]:
				anio, valor = ultimo(datos[col][iso3], int(config["ola_relleno"]))
				fila[col], fila[col + "_anio"] = formatear(valor, col), str(anio)
		extra = derivar(fila, datos["tipo_cambio_lcu_usd"], datos["factor_ppp_lcu"], config)
		filas.append([fila[c] for c in cabecera] + extra)
	(GENERADOS / "listado-paises-suscripciones.tsv").write_text(texto_tsv(cabecera + EXTRA, filas), encoding="utf-8")
	return len(filas)

def main():
	config = clave_valor("configuracion.tsv")
	indicadores = leer_tsv(DATOS / "indicadores.tsv")
	paises = lista_paises()
	datos = bajar(indicadores, mapa_claves(paises), config)
	total = escribir_listado(paises, indicadores, datos, config)
	perfiles = perfiles_desde_pip(pip_csv())
	(GENERADOS / "ingreso-deciles.tsv").write_text(texto_tsv(CABECERA_PERFILES, perfiles), encoding="utf-8")
	print("paises:", total, "| perfiles de ingreso:", len(perfiles))

if __name__ == "__main__":
	main()
