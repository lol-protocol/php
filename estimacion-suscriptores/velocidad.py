"""Genera datos/generados/velocidad-internet.tsv desde los mosaicos abiertos de Ookla (no se versiona).

Uso: python3 velocidad.py countries-10m.json countries.json fija.parquet movil.parquet
Datos de Ookla con licencia CC BY-NC-SA 4.0 (no comercial): el resultado queda fuera del repositorio.
La cifra es la mediana, ponderada por pruebas, de los promedios por mosaico; NO es el Speedtest Global Index.
"""
import sys
from _entradas import GENERADOS, clave_valor, texto_tsv
from _mapa import construir, pais_en
from _parquet import mosaicos

CABECERA = ["iso3", "descarga_fija_mbps", "latencia_fija_ms", "pruebas_fija",
	"descarga_movil_mbps", "latencia_movil_ms", "pruebas_movil", "muestra"]

def mediana_ponderada(histograma):	# histograma: {Mbps entero: pruebas}
	mitad, suma = sum(histograma.values()) / 2, 0
	for mbps in sorted(histograma):
		suma += histograma[mbps]
		if suma >= mitad:
			return mbps + 0.5	# centro del intervalo de 1 Mbps

def agregar(ruta, rejilla):	# {valor de país: [histograma, latencia acumulada, pruebas]}
	paises, total, sueltas = {}, 0, 0
	for bloque in mosaicos(ruta):
		for lon, lat, kbps, latencia, pruebas in bloque:
			total += pruebas
			valor = pais_en(rejilla, lon, lat)
			if not valor:
				sueltas += pruebas	# pruebas que no caen en ningún país (mar, islotes)
				continue
			p = paises.setdefault(valor, [{}, 0.0, 0])
			mbps = int(kbps // 1000)
			p[0][mbps] = p[0].get(mbps, 0) + pruebas
			p[1] += latencia * pruebas
			p[2] += pruebas
	print(f"{ruta}: {total} pruebas, sin país {100 * sueltas / total:.2f} %", file=sys.stderr)
	return paises

def filas(codigos, tipos, pocas_pruebas):	# una fila por país con al menos una prueba
	for iso3, valor in sorted((c, v) for v, c in enumerate(codigos) if c):
		fila, minimo = [iso3], None
		for datos in tipos:
			if valor not in datos:
				fila += ["", "", ""]
				continue
			histograma, latencia, n = datos[valor]
			fila += [f"{mediana_ponderada(histograma):.2f}", f"{latencia / n:.2f}", str(n)]
			minimo = n if minimo is None else min(minimo, n)
		if minimo is not None:
			yield fila + ["baja" if minimo < pocas_pruebas else "ok"]

def main(topo, codigos_json, fija, movil):
	rejilla, codigos = construir(topo, codigos_json)
	tipos = [agregar(fija, rejilla), agregar(movil, rejilla)]
	pocas = int(clave_valor("configuracion.tsv")["pocas_pruebas"])
	salida = GENERADOS / "velocidad-internet.tsv"
	salida.write_text(texto_tsv(CABECERA, list(filas(codigos, tipos, pocas))), encoding="utf-8")
	print("escrito", salida.name)

if __name__ == "__main__":
	if len(sys.argv) != 5:
		sys.exit(__doc__)
	main(*sys.argv[1:])
