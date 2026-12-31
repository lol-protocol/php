"""Rejilla lat/lon con el país de cada celda, a partir de world-atlas (TopoJSON de Natural Earth).

Relleno por líneas de barrido (regla par-impar, así los enclaves quedan como huecos). Sin librerías de geometría.
"""
import json
import math
from array import array

PASO = 0.05	# grados por celda (~5 km en el ecuador)
ANCHO, ALTO = round(360 / PASO), round(180 / PASO)
SIN_CODIGO = {"Kosovo": "XKX", "Somaliland": "SOM"}	# polígonos sin código numérico en la fuente

def arcos_absolutos(topo):	# TopoJSON guarda cada arco como diferencias cuantizadas
	(sx, sy), (tx, ty) = topo["transform"]["scale"], topo["transform"]["translate"]
	for arco in topo["arcs"]:
		x = y = 0
		puntos = []
		for dx, dy in arco:
			x, y = x + dx, y + dy
			puntos.append((x * sx + tx, y * sy + ty))
		yield puntos

def anillo(indices, arcos):	# un índice negativo significa "el arco ~i recorrido al revés"
	puntos = []
	for i in indices:
		tramo = arcos[i] if i >= 0 else arcos[~i][::-1]
		puntos.extend(tramo[1:] if puntos else tramo)	# el primer punto repite el último del tramo anterior
	return puntos

def rellenar(rejilla, anillos, valor):
	cortes = {}	# fila -> longitudes donde el borde cruza el centro de la fila
	for a in anillos:
		for (x1, y1), (x2, y2) in zip(a, a[1:]):
			if y1 == y2:
				continue	# un borde horizontal no cruza ninguna línea de barrido
			arriba, abajo = max(y1, y2), min(y1, y2)
			for f in range(math.floor((90 - arriba) / PASO - 0.5) + 1, math.floor((90 - abajo) / PASO - 0.5) + 1):
				lat = 90 - (f + 0.5) * PASO
				cortes.setdefault(f, []).append(x1 + (lat - y1) * (x2 - x1) / (y2 - y1))
	for f, xs in cortes.items():
		xs.sort()
		for izq, der in zip(xs[::2], xs[1::2]):	# entre cada par de cruces se está dentro del polígono
			c0 = max(0, math.ceil((izq + 180) / PASO - 0.5))
			c1 = min(ANCHO, math.ceil((der + 180) / PASO - 0.5))
			if c1 > c0:
				rejilla[f * ANCHO + c0:f * ANCHO + c1] = array("H", [valor]) * (c1 - c0)

def construir(ruta_topo, ruta_codigos):	# devuelve (rejilla, lista de iso3 indexada por valor)
	with open(ruta_topo, encoding="utf-8") as mapa, open(ruta_codigos, encoding="utf-8") as lista:
		topo = json.load(mapa)
		num_a_iso3 = {p["ccn3"]: p["cca3"] for p in json.load(lista) if p.get("ccn3")}
	arcos = list(arcos_absolutos(topo))
	rejilla = array("H", [0]) * (ANCHO * ALTO)	# 0 = mar o sin país
	codigos = [None]
	for g in topo["objects"]["countries"]["geometries"]:
		iso3 = num_a_iso3.get(g.get("id")) or SIN_CODIGO.get(g["properties"]["name"])
		if not iso3 or iso3 == "ATA":
			continue
		if iso3 not in codigos:
			codigos.append(iso3)
		poligonos = g["arcs"] if g["type"] == "MultiPolygon" else [g["arcs"]]
		for p in poligonos:
			rellenar(rejilla, [anillo(r, arcos) for r in p], codigos.index(iso3))
	return rejilla, codigos

def pais_en(rejilla, lon, lat, radio=2):	# radio: celdas vecinas que rescatan puntos costeros
	c = int((lon + 180) / PASO) % ANCHO
	f = min(ALTO - 1, int((90 - lat) / PASO))
	valor = rejilla[f * ANCHO + c]
	for d in range(1, radio + 1):
		if valor:
			break
		for df, dc in ((0, d), (0, -d), (d, 0), (-d, 0), (d, d), (d, -d), (-d, d), (-d, -d)):
			valor = valor or rejilla[min(ALTO - 1, max(0, f + df)) * ANCHO + (c + dc) % ANCHO]
	return valor
