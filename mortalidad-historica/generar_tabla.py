#!/usr/bin/env python3
"""Valida los CSV de datos/ y genera lo que se deriva de ellos: por-idioma/*.md, epidemias.md, revisiones.md,
datos/vectores.json, vista.html y el bloque «Resumen» del README.

  python3 generar_tabla.py              # valida y regenera la salida
  python3 generar_tabla.py --comprobar  # valida y falla si la salida no está al día (no escribe)

Solo biblioteca estándar. Las reglas de cada CSV están en `validar_*`; el significado de cada columna,
en el README.
"""
import json
import sys
from comun import DATOS, IDIOMAS, POR_IDIOMA, RAIZ
from epidemias_md import tabla_epidemias
from paginas_md import indice_idiomas, pagina_idioma
from resumen_readme import con_resumen
from revisiones_md import informe_revisiones
from validacion import validar
from vectores_json import vectores
from vista_html import vista


VECTORES = DATOS / "vectores.json"


VISTA = RAIZ / "vista.html"


def salida_esperada(datos):
    """{ruta: contenido} de todo lo que genera este script."""
    esperada = {POR_IDIOMA / "README.md": indice_idiomas(datos), RAIZ / "epidemias.md": tabla_epidemias(datos),
                RAIZ / "revisiones.md": informe_revisiones(datos),
                VISTA: vista(datos),
                VECTORES: json.dumps(vectores(datos), ensure_ascii=False, separators=(",", ":"), sort_keys=True) + "\n"}
    for codigo in IDIOMAS:
        esperada[POR_IDIOMA / f"{codigo}.md"] = pagina_idioma(codigo, datos)
    readme = RAIZ / "README.md"
    esperada[readme] = con_resumen(readme.read_text(encoding="utf-8"), datos)
    return esperada


def _informar(titulo, lineas):
    """Escribe en stderr el `titulo` y cada línea con su viñeta."""
    print(titulo, file=sys.stderr)
    for linea in lineas:
        print(f"  - {linea}", file=sys.stderr)


def _problemas(esperada, sobrantes):
    """Lo que no está al día: archivos distintos o ausentes, y los de por-idioma/ que ya no corresponden a un idioma."""
    problemas = [f"{p.relative_to(RAIZ)} no está al día" for p, c in esperada.items()
                 if not p.exists() or p.read_text(encoding="utf-8") != c]
    return problemas + [f"{p.relative_to(RAIZ)} sobra: no corresponde a ningún idioma" for p in sobrantes]


def _escribir(esperada, sobrantes):
    POR_IDIOMA.mkdir(exist_ok=True)
    for ruta, contenido in esperada.items():
        ruta.write_text(contenido, encoding="utf-8")
    for p in sobrantes:
        p.unlink()


def main(argv):
    errores, datos = validar()
    if errores:
        _informar("Errores en los datos:", errores)
        return 1
    esperada = salida_esperada(datos)
    sobrantes = sorted(p for p in POR_IDIOMA.glob("*.md") if p not in esperada)
    if "--comprobar" in argv:
        problemas = _problemas(esperada, sobrantes)
        if problemas:
            _informar("La salida generada no está al día; corre `python3 generar_tabla.py`:", problemas)
            return 1
        print("Datos válidos y salida al día.")
        return 0
    _escribir(esperada, sobrantes)
    print(f"Datos válidos; {len(esperada)} archivos escritos.")
    return 0


if __name__ == "__main__":
    sys.exit(main(sys.argv[1:]))
