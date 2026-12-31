"""Control de coherencia del sueldo mediano: marca conversiones imposibles o antiguas."""

def calidad_sueldo(anio, usd_oficial, usd_ppp, pib_ppp, config):
	if usd_oficial is None or usd_ppp is None:
		return "incoherente"	# falta una conversión: la moneda no cuadra con la serie
	if pib_ppp is None:
		return "sin_validar"	# sin PIB no hay contra qué comparar
	razon = usd_ppp * 12 / pib_ppp	# sueldo anual PPP sobre PIB per cápita PPP
	if not float(config["razon_sueldo_min"]) <= razon <= float(config["razon_sueldo_max"]):
		return "incoherente"
	return "antiguo" if anio < int(config["anio_sueldo_antiguo"]) else "plausible"
