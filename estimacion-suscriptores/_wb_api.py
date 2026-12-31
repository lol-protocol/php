"""Acceso a las API del Banco Mundial: países, series por indicador (WDI, Findex) e ingreso por decil (PIP)."""
import json
import sys
import time
import urllib.error
import urllib.request
from datetime import date

API = "https://api.worldbank.org"
ANIO_DESDE = 2000	# primer año que se pide a la API

def pedir(url, intentos=5):	# texto de la respuesta; reintenta cortes y límites de ritmo
	for n in range(intentos):
		try:
			with urllib.request.urlopen(url, timeout=300) as respuesta:
				return respuesta.read().decode("utf-8")
		except (urllib.error.URLError, TimeoutError) as error:
			if getattr(error, "code", 503) not in (403, 429, 500, 502, 503) or n == intentos - 1:	# sin código = corte
				raise
			time.sleep(3 * (n + 1))	# espera creciente

def lista_paises():
	filas = json.loads(pedir(f"{API}/v2/country?format=json&per_page=400"))[1]
	return {f["id"]: f for f in filas if f["region"]["id"] != "NA"}	# "NA" = agregados regionales

def mapa_claves(paises):	# Findex mezcla ISO2 e ISO3 en country.id: se aceptan los dos
	mapa = {p["iso2Code"]: iso3 for iso3, p in paises.items()}
	mapa.update({iso3: iso3 for iso3 in paises})
	return mapa

def url_indicador(codigo, iso2s):
	return (f"{API}/v2/country/{';'.join(iso2s)}/indicator/{codigo}"
		f"?format=json&per_page=30000&date={ANIO_DESDE}:{date.today().year}")

def filas_por_lotes(codigo, iso2s, lote):	# "country/all" omite filas de Findex: se pide por lotes
	for i in range(0, len(iso2s), lote):
		grupo = iso2s[i:i + lote]
		try:
			yield from json.loads(pedir(url_indicador(codigo, grupo), intentos=2))[1] or []
		except urllib.error.HTTPError:	# un lote rechazado se reintenta país por país
			for iso2 in grupo:
				try:
					yield from json.loads(pedir(url_indicador(codigo, [iso2]), intentos=2))[1] or []
				except urllib.error.HTTPError:
					print("aviso sin dato:", codigo, iso2, file=sys.stderr, flush=True)

def serie(codigo, mapa, lote):	# {iso3: {año: valor}} con las observaciones no nulas
	res = {}
	for fila in filas_por_lotes(codigo, [k for k in mapa if len(k) == 2], lote):
		iso3 = mapa.get(fila["country"]["id"])
		if fila["value"] is not None and iso3:
			res.setdefault(iso3, {})[int(fila["date"])] = fila["value"]
	return res

def ultimo(serie_pais, ola_relleno):	# (año, valor) más reciente
	observaciones = sorted(serie_pais.items(), reverse=True)
	positivas = [o for o in observaciones if o[1] > 0]
	anio, valor = observaciones[0]
	if anio >= ola_relleno and valor == 0 and positivas:	# cero de relleno de la ola: vale el último positivo
		return positivas[0]
	return anio, valor

def pip_csv():	# distribución de ingreso por país y año, en CSV
	return pedir(f"{API}/pip/v1/pip?country=all&year=all&povline=3&fill_gaps=false&format=csv")	# povline no cambia los deciles
