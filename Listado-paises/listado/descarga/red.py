"""Bajar archivos por HTTP, con reintentos y varios a la vez."""
import http.client
import time
import urllib.error
import urllib.request
from concurrent.futures import ThreadPoolExecutor

# Se identifica en vez de usar el agente de urllib, que algunos sitios (Our World in Data, desde los
# servidores de la CI) rechazan con 403.
CLIENTE = "listado-paises-descargar-fuentes (+https://github.com/lol-protocol/php)"


# De los 4xx solo estos cambian al reintentar; un 404 o un 403 no, y esperar 14 s por nada retrasa la CI.
REINTENTABLES = {408, 429}


def bajar(url, ruta, intentos=4):
    """Baja `url` a `ruta`. Escribe a un archivo aparte y lo renombra al final, para que una descarga
    cortada no deje en `ruta` un archivo a medias que el SHA-256 luego rechace sin explicar por qué."""
    ruta.parent.mkdir(parents=True, exist_ok=True)
    parcial = ruta.with_name(ruta.name + ".parcial")
    for intento in range(intentos):
        try:
            pedido = urllib.request.Request(url, headers={"User-Agent": CLIENTE})
            with urllib.request.urlopen(pedido, timeout=120) as respuesta:
                parcial.write_bytes(respuesta.read())
            parcial.replace(ruta)
            return
        except (OSError, http.client.HTTPException) as error:  # IncompleteRead (se cortó) no es OSError
            permanente = isinstance(error, urllib.error.HTTPError) and 400 <= error.code < 500 and error.code not in REINTENTABLES
            if permanente or intento == intentos - 1:
                raise SystemExit(f"No se pudo bajar {url}: {error}")
            time.sleep(2 ** (intento + 1))


def bajar_todas(fuentes, destino):
    with ThreadPoolExecutor(max_workers=8) as grupo:
        list(grupo.map(lambda par: bajar(par[1], destino / par[0]), fuentes.items()))
