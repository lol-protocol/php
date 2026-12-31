"""Estima suscriptores por país para la biblioteca y la genealogía.

Uso: python3 estimar.py               escribe datos/generados/estimacion-suscriptores.tsv
     python3 estimar.py --comprobar   falla si ese archivo no está al día (no escribe)
min y max salen de recalcular con cada variante. Las cifras de mercado son "si rindiera como un líder conocido".
"""
import sys
from _entradas import DATOS, GENERADOS, cargar_indices, clave_valor, leer_tsv, numero, texto_tsv
from _ingreso import DIAS_MES, completar, leer_perfiles
from _modelo import alcanzables, calibrar, capacidad_pago, peso

PRODUCTOS = (("biblioteca", "il"), ("genealogia", "ig"))	# producto y el índice de interés que usa
SALIDA = GENERADOS / "estimacion-suscriptores.tsv"

def texto(valor, decimales=0):	# vacío si falta el dato
	return "" if valor is None else f"{valor:.{decimales}f}"

def mercado(producto, campo, filas, indices, perfiles, sup):	# {iso3: (alcanzables, suscriptores estilo líder)}
	precio = float(sup[f"precio_{producto}_usd"])
	bruto = {}
	for f in filas:
		iso3, ind = f["iso3"], indices.get(f["iso3"])
		personas = alcanzables(f, perfiles.get(iso3), precio, sup) if ind else None
		if personas is not None:
			bruto[iso3] = (personas, peso(ind[campo], ind["io"], sup))
	tasa = calibrar(bruto, float(sup[f"ancla_{producto}_subs"]), sup[f"ancla_{producto}_paises"].split(","))
	return {iso3: (personas, personas * w * tasa) for iso3, (personas, w) in bruto.items()}

def fila_salida(f, ind, perfil, base, alternativas, sup):
	nominal, ppp = numero(f["pib_pc_usd"]), numero(f["pib_pc_ppp_usd"])
	mensual = perfil["mediana"] * DIAS_MES if perfil else None	# ingreso mediano mensual por persona, USD PPP
	mensual_usd = mensual * nominal / ppp if mensual and nominal and ppp else None
	capacidad = capacidad_pago(f)
	fila = [f["iso3"], ind["pais"], ind["idioma"], ind["ig"], ind["il"], ind["io"], f["adultos_15mas_est"],
		texto(None if capacidad is None else capacidad * 100, 2), f["compro_online_pago_pct"], texto(mensual, 2),
		texto(mensual_usd, 2), perfil["fuente"] if perfil else ""]
	for producto, _ in PRODUCTOS:
		precio = float(sup[f"precio_{producto}_usd"])
		if sup["precio_regional"] == "si" and nominal and ppp:
			precio = precio * nominal / ppp	# precio local ajustado, en USD
		fila.append(texto(precio / mensual_usd * 100 if mensual_usd else None, 2))	# precio como % del ingreso
		if f["iso3"] not in base[producto]:
			fila += [""] * 5
			continue
		personas, subs = base[producto][f["iso3"]]
		rango = [subs] + [alt[producto][f["iso3"]][1] for alt in alternativas]
		fila += [texto(personas), texto(min(rango)), texto(subs), texto(max(rango)),
			texto(subs * float(sup["cuota_captura_pct"]) / 100)]
	return fila

def encabezado():
	cab = ["iso3", "pais", "idioma_principal", "ig", "il", "io", "adultos_15mas", "capacidad_pago_pct",
		"compro_online_pago_pct", "ingreso_mediano_mensual_ppp", "ingreso_mediano_mensual_usd", "fuente_ingreso"]
	for p, _ in PRODUCTOS:
		cab += [f"{p}_precio_pct_ingreso", f"{p}_alcanzables", f"{p}_mercado_min", f"{p}_mercado_base",
			f"{p}_mercado_max", f"{p}_tus_suscriptores"]
	return cab

def estimar():	# devuelve el texto TSV completo
	filas = leer_tsv(GENERADOS / "listado-paises-suscripciones.tsv")
	sup, indices = clave_valor("supuestos.tsv"), cargar_indices()
	perfiles = completar(leer_perfiles(GENERADOS / "ingreso-deciles.tsv"),
		{f["iso3"]: (f["ingreso"], numero(f["pib_pc_ppp_usd"])) for f in filas})
	def todos(s):	# mercado de cada producto con unos supuestos dados
		return {p: mercado(p, campo, filas, indices, perfiles, s) for p, campo in PRODUCTOS}
	base = todos(sup)
	alternativas = [todos({**sup, **dict(c.split("=") for c in v["cambios"].split(";"))})	# "clave=valor;clave=valor"
		for v in leer_tsv(DATOS / "variantes.tsv")]
	cab = encabezado()
	orden = cab.index("genealogia_mercado_base")	# de mayor a menor mercado de genealogía
	tabla = [fila_salida(f, indices[f["iso3"]], perfiles.get(f["iso3"]), base, alternativas, sup)
		for f in filas if f["iso3"] in indices]	# solo países con índices en Listado-paises
	return texto_tsv(cab, sorted(tabla, key=lambda r: -float(r[orden] or 0)))

if __name__ == "__main__":
	nuevo = estimar()
	if "--comprobar" not in sys.argv:
		SALIDA.write_text(nuevo, encoding="utf-8")
		print("escrito", SALIDA.name, nuevo.count("\n") - 1, "paises")
	elif SALIDA.read_text(encoding="utf-8") != nuevo:
		sys.exit(f"{SALIDA.name} no está al día: corre python3 estimar.py y commitea el cambio")
	else:
		print(SALIDA.name, "al día")
