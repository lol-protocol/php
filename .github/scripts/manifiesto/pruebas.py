"""Si un archivo tiene alguna prueba que lo nombra."""
import os
import re

ES_PRUEBA = re.compile(r'(^|/)(tests?|pruebas|test)(/|$)|\.test\.[a-z]+$|Test\.(php|java)$|(^|/)test_[^/]+$|-test\.php$|_test\.')


def es_prueba(ruta):
    return ES_PRUEBA.search(ruta) is not None


def pruebas_de(archivos, leer):
    """{ruta: 'sí'|'no'|'es prueba'|'n/a'} para los archivos de código dados; `leer(ruta)` devuelve su texto."""
    textos = [leer(r) for r in archivos if es_prueba(r)]
    resultado = {}
    for ruta in archivos:
        if es_prueba(ruta):
            resultado[ruta] = 'es prueba'
            continue
        nombre = os.path.splitext(os.path.basename(ruta))[0]
        patron = re.compile(r'(?<![A-Za-z0-9_])' + re.escape(nombre) + r'(?![A-Za-z0-9_])')
        resultado[ruta] = 'sí' if len(nombre) > 2 and any(patron.search(t) for t in textos) else 'no'
    return resultado
