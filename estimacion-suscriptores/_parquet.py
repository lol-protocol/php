"""Lectura de los mosaicos de velocidad de Ookla (formato Parquet).

Único archivo que usa pyarrow: la biblioteca estándar no lee Parquet. Si se cambia de fuente, solo se toca aquí.
"""
import pyarrow.parquet as pq

COLUMNAS = ["tile_x", "tile_y", "avg_d_kbps", "avg_lat_ms", "tests"]	# solo lo necesario, para ahorrar memoria

def mosaicos(ruta, lote=200_000):	# lote: filas por bloque en memoria
	for bloque in pq.ParquetFile(ruta).iter_batches(batch_size=lote, columns=COLUMNAS):
		yield zip(*(bloque.column(c).to_pylist() for c in COLUMNAS))	# filas (lon, lat, bajada, latencia, pruebas)
