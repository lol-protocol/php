"""Deriva de cada fila del listado los conteos de personas y el sueldo convertido a dólares."""
from _calidad import calidad_sueldo
from _entradas import numero

EXTRA = ["adultos_15mas_est", "personas_tc_est", "personas_td_est", "personas_internet_est",
	"suscripciones_celular_est", "sueldo_mensual_usd_oficial", "sueldo_mensual_usd_ppp",
	"sueldo_anual_usd_ppp", "sueldo_calidad"]

def entero(valor):	# vacío si falta algún insumo
	return "" if valor is None else str(int(round(valor)))

def dos_decimales(valor):
	return "" if valor is None else f"{valor:.2f}"

def valor_del_anio(serie_pais, anio):	# el año igual o anterior más cercano; si no hay, el primero posterior
	if not serie_pais:
		return None
	previos = [a for a in serie_pais if a <= anio]
	return serie_pais[max(previos) if previos else min(serie_pais)]

def derivar(fila, tipo_cambio, factor_ppp, config):	# las series son {iso3: {año: valor}}
	poblacion, pob014 = numero(fila["poblacion"]), numero(fila["pob_0_14_pct"])
	adultos = poblacion * (1 - pob014 / 100) if poblacion is not None and pob014 is not None else None
	def parte(total, columna):	# total x porcentaje de la columna
		valor = numero(fila[columna])
		return None if total is None or valor is None else total * valor / 100
	sueldo = numero(fila["sueldo_mediano_mensual_lcu"])
	anio = int(fila["sueldo_mediano_mensual_lcu_anio"] or 0)
	cambio = valor_del_anio(tipo_cambio.get(fila["iso3"]), anio)	# se convierte con el año del sueldo
	ppp = valor_del_anio(factor_ppp.get(fila["iso3"]), anio)
	usd_oficial = sueldo / cambio if sueldo is not None and cambio else None
	usd_ppp = sueldo / ppp if sueldo is not None and ppp else None
	calidad = ""
	if sueldo is not None:
		calidad = calidad_sueldo(anio, usd_oficial, usd_ppp, numero(fila["pib_pc_ppp_usd"]), config)
	if calidad == "incoherente":
		usd_oficial = usd_ppp = None	# no se publica una conversión imposible; queda el valor local
	return [entero(adultos), entero(parte(adultos, "tarjeta_credito_pct")),	# Findex es % de 15+
		entero(parte(adultos, "tarjeta_debito_pct")), entero(parte(poblacion, "internet_pct")),	# internet: % del total
		entero(parte(poblacion, "celulares_x100")), dos_decimales(usd_oficial), dos_decimales(usd_ppp),
		dos_decimales(None if usd_ppp is None else usd_ppp * 12), calidad]
