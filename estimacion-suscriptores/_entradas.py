"""Rutas del proyecto, lectura y escritura de TSV, configuración e índices de Listado-paises."""
import csv
from pathlib import Path

CARPETA = Path(__file__).resolve().parent
DATOS = CARPETA / "datos"
GENERADOS = DATOS / "generados"
LISTADO_PAISES = CARPETA.parent / "Listado-paises"	# proyecto vecino: índices de genealogía y lectura

def leer_tsv(ruta, separador="\t"):
	with open(ruta, encoding="utf-8", newline="") as archivo:
		return list(csv.DictReader(archivo, delimiter=separador))

def texto_tsv(cabecera, filas):	# contenido completo como texto, para escribirlo o compararlo
	return "".join("\t".join(fila) + "\n" for fila in [cabecera] + filas)

def clave_valor(nombre):	# {clave: valor} de un TSV de datos/ (configuración o supuestos)
	return {r["clave"]: r["valor"] for r in leer_tsv(DATOS / nombre)}

def numero(texto):	# None si la celda está vacía (dato ausente)
	return float(texto) if texto not in ("", None) else None

def cargar_indices(carpeta=LISTADO_PAISES):	# {iso3: índices}, cruzando el alfa-2 de Listado-paises con alfa-3
	alfa3 = {r["codigo"]: r["codigo_owid"].replace("OWID_KOS", "XKX") for r in leer_tsv(carpeta / "codigos_iso.csv", ",")}	# Kosovo
	lengua = {r["codigo"]: r for r in leer_tsv(carpeta / "datos" / "estaticos" / "paises_pos.csv", ",")}
	indices = {}
	for r in leer_tsv(carpeta / "paises.csv", ","):
		extra = lengua.get(r["codigo"], {})
		indices[alfa3.get(r["codigo"])] = {"pais": r["pais"], "ig": r["indice_genealogia"],
			"io": r["indice_operabilidad"], "il": extra.get("indice_lectura", ""),
			"idioma": extra.get("idioma_principal", "")}
	return indices
