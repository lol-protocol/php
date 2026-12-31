"""Ingreso por persona y por decil (Banco Mundial PIP) y fracción de población que puede pagar un precio."""
import csv
import io
import math
from statistics import median
from _entradas import leer_tsv

DIAS_MES = 365 / 12
CABECERA_PERFILES = ["iso3", "anio", "cobertura", "tipo", "media_diaria", "mediana_diaria"] + [f"d{i}_pct" for i in range(1, 11)]

def perfiles_desde_pip(texto):	# una fila por país: el último año, con cobertura nacional antes que urbana
	mejores = {}
	for r in csv.DictReader(io.StringIO(texto)):
		if not r["decile1"]:
			continue
		orden = (r["reporting_level"] == "national", int(r["reporting_year"]))
		if r["country_code"] not in mejores or orden > mejores[r["country_code"]][0]:
			mejores[r["country_code"]] = (orden, r)
	return [[iso3, r["reporting_year"], r["reporting_level"], r["welfare_type"], f"{float(r['mean']):.4f}",
		f"{float(r['median'] or 0):.4f}"] + [f"{100 * float(r[f'decile{i}']):.4f}" for i in range(1, 11)]	# % de cada decil
		for iso3, (_, r) in sorted(mejores.items())]

def leer_perfiles(ruta):
	return {r["iso3"]: {"media": float(r["media_diaria"]), "mediana": float(r["mediana_diaria"]),
		"deciles": [float(r[f"d{i}_pct"]) / 100 for i in range(1, 11)], "fuente": f"encuesta {r['anio']}"}
		for r in leer_tsv(ruta)}

def completar(perfiles, paises):	# paises: {iso3: (grupo de ingreso, PIB per cápita PPP o None)}
	grupos = {}
	for iso3, p in perfiles.items():
		grupo, pib = paises.get(iso3, (None, None))
		if pib:
			grupos.setdefault(grupo, []).append((p["media"] * 365 / pib, p["mediana"] / p["media"], p["deciles"]))
	for iso3, (grupo, pib) in paises.items():
		if iso3 in perfiles or not pib or grupo not in grupos:
			continue
		ejemplos = grupos[grupo]	# sin encuesta: se toma la forma típica de su grupo de ingreso
		media = median(e[0] for e in ejemplos) * pib / 365
		deciles = [median(e[2][i] for e in ejemplos) for i in range(10)]
		perfiles[iso3] = {"media": media, "mediana": media * median(e[1] for e in ejemplos),
			"deciles": [d / math.fsum(deciles) for d in deciles], "fuente": "estimado"}
	return perfiles

def fraccion_que_alcanza(perfil, minimo_mensual):	# minimo_mensual en USD PPP por persona
	ingresos = [perfil["media"] * d * 10 * DIAS_MES for d in perfil["deciles"]]	# media de cada decil
	if minimo_mensual <= ingresos[0]:
		return 1 - 0.05 * minimo_mensual / ingresos[0]	# 0.05 = punto medio del primer decil
	if minimo_mensual >= ingresos[-1]:
		return 0.05 * (ingresos[-1] / minimo_mensual) ** 2	# cola tipo Pareto, exponente 2
	for i in range(9):	# interpola en logaritmo entre puntos medios de deciles contiguos
		bajo, alto = ingresos[i], ingresos[i + 1]
		if bajo <= minimo_mensual < alto:
			return 1 - (0.05 + 0.1 * (i + math.log(minimo_mensual / bajo) / math.log(alto / bajo)))
