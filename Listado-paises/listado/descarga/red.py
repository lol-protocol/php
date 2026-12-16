"""Bajar archivos por HTTP, con reintentos y varios a la vez."""
import time
import urllib.request
from concurrent.futures import ThreadPoolExecutor

# Se identifica en vez de usar el agente de urllib, que algunos sitios (Our World in Data, desde los
# servidores de la CI) rechazan con 403.
CLIENTE = "listado-paises-descargar-fuentes (+https://github.com/lol-protocol/php)"


def bajar(url, ruta, intentos=4):
    ruta.parent.mkdir(parents=True, exist_ok=True)
    for intento in range(intentos):
        try:
            pedido = urllib.request.Request(url, headers={"User-Agent": CLIENTE})
            with urllib.request.urlopen(pedido, timeout=120) as respuesta:
                ruta.write_bytes(respuesta.read())
            return
        except OSError as error:
            if intento == intentos - 1:
                raise SystemExit(f"No se pudo bajar {url}: {error}")
            time.sleep(2 ** (intento + 1))


def bajar_todas(fuentes, destino):
    with ThreadPoolExecutor(max_workers=8) as grupo:
        list(grupo.map(lambda par: bajar(par[1], destino / par[0]), fuentes.items()))
