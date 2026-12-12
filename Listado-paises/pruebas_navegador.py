"""Abre vista.html en Chromium y prueba lo que hace la página: mapa, tabla, filtros, orden,
búsqueda sin acentos, escenarios, marcas «≠ datos» y tooltip, en escritorio y en móvil.

Las cifras esperadas salen de los CSV del proyecto, no están escritas aquí: si cambian los datos,
las pruebas siguen valiendo.

Uso, desde esta carpeta:
  pip install playwright==1.55.0        (sin descargar navegadores: PLAYWRIGHT_SKIP_BROWSER_DOWNLOAD=1)
  python3 pruebas_navegador.py

Usa el Chromium de la variable CHROMIUM o, si no está, el primero que encuentre entre
/opt/pw-browsers/chromium, google-chrome, chromium y chromium-browser.
"""
import sys

from playwright.sync_api import sync_playwright

from listado.rutas import RUTAS
from listado.tablas.escenarios import ESCENARIOS_GEN, ESCENARIOS_POS
from pruebas.navegador.chromium import TAMANIOS, buscar_chromium
from pruebas.navegador.esperados import esperados
from pruebas.navegador.recorrido import recorrer


def main():
    esperado = esperados()
    problemas = []
    with sync_playwright() as pw:
        navegador = pw.chromium.launch(executable_path=buscar_chromium(), args=["--no-sandbox"])
        for tamanio, (ancho, alto) in TAMANIOS.items():
            pagina = navegador.new_page(viewport={"width": ancho, "height": alto})
            errores = []
            pagina.on("pageerror", lambda err: errores.append(str(err)))
            pagina.on("console", lambda m: errores.append(m.text) if m.type == "error" else None)
            pagina.goto(RUTAS.vista.as_uri())
            problemas += recorrer(pagina, esperado, tamanio)
            problemas += [f"[{tamanio}] error de JavaScript: {err}" for err in errores]
            pagina.close()
        navegador.close()
    if problemas:
        sys.exit("vista.html tiene problemas:\n  " + "\n  ".join(problemas))
    print(f"vista.html: bien en {', '.join(TAMANIOS)} ({esperado['total']} países, "
          f"{len(ESCENARIOS_GEN)} + {len(ESCENARIOS_POS)} escenarios).")


if __name__ == "__main__":
    main()
