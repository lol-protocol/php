"""Embudo: adultos -> pueden pagar en línea y les alcanza -> interés y operabilidad -> suscriptores.

La tasa de conversión no se inventa: se calibra para que el modelo reproduzca a un líder conocido en sus mercados.
"""
import math
from _entradas import numero
from _ingreso import fraccion_que_alcanza

def capacidad_pago(fila, sup=None):	# fracción con internet y alguna tarjeta: tope de quien puede pagar en línea
	internet = numero(fila["internet_pct"])
	tarjetas = [v for v in (numero(fila["tarjeta_credito_pct"]), numero(fila["tarjeta_debito_pct"])) if v is not None]
	if internet is None or not tarjetas:
		return None
	capacidad = min(internet, max(tarjetas)) / 100
	observada = numero(fila.get("compro_online_pago_pct", ""))
	if sup and sup.get("usar_compra_observada") == "si" and observada is not None:
		return min(capacidad, observada / 100)	# conducta real donde Findex la midió
	return capacidad

def ingreso_minimo(fila, precio, sup):	# ingreso mensual por persona (USD PPP) para poder pagar el precio
	minimo = precio / (float(sup["umbral_gasto_pct"]) / 100)
	nominal, ppp = numero(fila["pib_pc_usd"]), numero(fila["pib_pc_ppp_usd"])
	if sup["precio_regional"] == "si" or not (nominal and ppp):
		return minimo
	return minimo * ppp / nominal	# precio único en USD: en países baratos cuesta más en términos reales

def alcanzables(fila, perfil, precio, sup):	# adultos que pueden pagar en línea y a quienes les alcanza
	adultos, capacidad = numero(fila["adultos_15mas_est"]), capacidad_pago(fila, sup)
	if adultos is None or capacidad is None or perfil is None:
		return None
	alcanza = fraccion_que_alcanza(perfil, ingreso_minimo(fila, precio, sup))
	separado, junto = capacidad * alcanza, min(capacidad, alcanza)	# independientes vs. totalmente solapados
	return adultos * {"independiente": separado, "total": junto, "medio": (separado + junto) / 2}[sup["solapamiento"]]

def peso(indice_interes, io, sup):	# factor combinado; 0 si la regla de operabilidad excluye el país
	if not (indice_interes and io) or int(io) <= int(sup["io_excluido_max"]):
		return 0.0
	return float(sup[f"interes_{indice_interes}"]) * float(sup[f"operabilidad_{io}"])

def calibrar(mercados, ancla_subs, ancla_paises):	# mercados: {iso3: (alcanzables, peso)} -> tasa de conversión
	return ancla_subs / math.fsum(mercados[i][0] * mercados[i][1] for i in ancla_paises if i in mercados)	# fsum: igual en toda versión
