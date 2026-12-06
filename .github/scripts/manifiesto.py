#!/usr/bin/env python3
"""manifiesto.tsv de una carpeta de proyecto: un renglón por archivo versionado, con lo que se mide de él.

Columnas: archivo, descripcion, lineas, lineas_codigo, lenguaje, version, calidad, comentarios, datos_en_duro,
emojis, pruebas, marcas. Lo medido (todo menos la descripción) lo escribe este script; la descripción la escribe
una persona y el script la conserva. La calidad (0 a 100) y las marcas se explican en manifiesto/calidad.py.

Uso:
  python3 .github/scripts/manifiesto.py <carpeta>                       escribe <carpeta>/manifiesto.tsv
  python3 .github/scripts/manifiesto.py <carpeta> --comprobar           falla si el manifiesto no está al día
  python3 .github/scripts/manifiesto.py <carpeta> --importar README.md  toma las descripciones del árbol de un README
"""
import os
import subprocess
import sys

sys.path.insert(0, os.path.dirname(__file__))
from manifiesto import calidad, descripcion, lenguajes, medidas, pruebas, readme, sintaxis, tsv  # noqa: E402

RAIZ = os.path.abspath(os.path.join(os.path.dirname(__file__), '..', '..'))
SALTAR = ('_Garbage/', 'node_modules/', 'vendor/', '.git/')
MANIFIESTO = 'manifiesto.tsv'


def archivos_de(carpeta):
    salida = subprocess.check_output(['git', 'ls-files', '-z', carpeta], cwd=RAIZ).decode('utf-8')
    rutas = [r[len(carpeta) + 1:] for r in salida.split('\0') if r]
    return sorted(r for r in rutas if r != MANIFIESTO and not any(s in '/' + r for s in ('/' + x for x in SALTAR)))


def construir(carpeta, previas, semillas):
    base = os.path.join(RAIZ, carpeta)
    rutas = archivos_de(carpeta)
    textos = {}

    def leer(ruta):
        if ruta not in textos:
            with open(os.path.join(base, ruta), encoding='utf-8', errors='replace') as f:
                textos[ruta] = f.read()
        return textos[ruta]

    info = {}
    for r in rutas:
        lang, fam = lenguajes.lenguaje_de(r)
        if lang == 'Otro' and os.path.splitext(r)[1] == '':
            sb = lenguajes.lenguaje_por_shebang(leer(r))
            lang, fam = sb if sb else (lang, fam)
        info[r] = (lang, fam)
    codigo = [r for r in rutas if info[r][0] in lenguajes.CODIGO]
    cubiertas = pruebas.pruebas_de(codigo, leer)
    filas = []
    for r in rutas:
        lang, fam = info[r]
        texto = leer(r)
        total, lineas_codigo, comentarios = medidas.contar(texto, fam)
        es_codigo = lang in lenguajes.CODIGO
        prueba = cubiertas.get(r, 'n/a')
        sint = sintaxis.sintaxis(os.path.join(base, r), lang) if es_codigo else ''
        duro = es_codigo and medidas.datos_en_duro(texto, fam, lineas_codigo)
        emojis = medidas.emojis_de(texto)
        previa = previas.get(r, {}).get('descripcion', '')
        filas.append({
            'archivo': r, 'descripcion': previa or semillas.get(r, '') or descripcion.de(texto, lang),
            'lineas': str(total), 'lineas_codigo': str(lineas_codigo), 'lenguaje': lang,
            'version': lenguajes.version_de(lang, base), 'calidad': calidad.nota(es_codigo, lineas_codigo, comentarios, prueba, sint, duro, emojis),
            'comentarios': 'sí' if comentarios else 'no', 'datos_en_duro': 'sí' if duro else 'no',
            'emojis': emojis, 'pruebas': prueba,
            'marcas': calidad.marcas(es_codigo, lineas_codigo, comentarios, prueba, sint, duro, emojis),
        })
    return filas


def main(argv):
    if not argv or argv[0].startswith('-'):
        print(__doc__)
        return 2
    carpeta = argv[0].rstrip('/')
    destino = os.path.join(RAIZ, carpeta, MANIFIESTO)
    semillas = {}
    if '--importar' in argv:
        semillas = readme.semilla(os.path.join(RAIZ, carpeta, argv[argv.index('--importar') + 1]), set(archivos_de(carpeta)))
    filas = construir(carpeta, tsv.leer(destino), semillas)
    if '--comprobar' in argv:
        actual = open(destino, encoding='utf-8').read() if os.path.exists(destino) else ''
        if actual != tsv.como_texto(filas):
            print(f'{carpeta}/{MANIFIESTO} no está al día: corre python3 .github/scripts/manifiesto.py {carpeta}')
            return 1
        print(f'{carpeta}/{MANIFIESTO} al día ({len(filas)} archivos)')
        return 0
    tsv.escribir(destino, filas)
    print(f'{carpeta}/{MANIFIESTO}: {len(filas)} archivos')
    return 0


if __name__ == '__main__':
    sys.exit(main(sys.argv[1:]))
