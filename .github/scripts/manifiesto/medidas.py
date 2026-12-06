"""Lo que se mide de un archivo: líneas, comentarios, emojis y datos escritos en duro."""
import re

EMOJI = re.compile('[\U0001F300-\U0001FAFF☀-➿⭐⭕✅❌⚠️]')
BLOQUE = {'c': ('/*', '*/'), 'html': ('<!--', '-->')}
LINEA = {'c': ('//',), 'hash': ('#',), 'sql': ('--',), 'html': ()}
FILA_DE_DATOS = re.compile(r"""^\s*(?:['"][^'"]*['"]\s*(?:=>|:)|\[\s*['"\d]|['"][^'"]{1,80}['"]\s*,?\s*$|-?\d+(?:\.\d+)?\s*,\s*$)""")


def contar(texto, familia):
    """(líneas, líneas de código, líneas de comentario) sin contar las vacías."""
    lineas = texto.split('\n')
    if lineas and lineas[-1] == '':
        lineas.pop()
    codigo = comentarios = 0
    en_bloque = False
    abre, cierra = BLOQUE.get(familia, (None, None))
    for linea in lineas:
        s = linea.strip()
        if not s:
            continue
        if en_bloque:
            comentarios += 1
            en_bloque = cierra not in s
        elif abre and s.startswith(abre):
            comentarios += 1
            en_bloque = cierra not in s
        elif s.startswith(LINEA.get(familia, ())) or (familia == 'c' and s.startswith('*')):
            comentarios += 1
        elif s in ('<?php', '?>') or s.startswith('#!'):
            continue
        else:
            codigo += 1
    return len(lineas), codigo, comentarios


def emojis_de(texto):
    """Los emojis distintos que trae el archivo, en orden de aparición."""
    return ''.join(dict.fromkeys(EMOJI.findall(texto)))


def datos_en_duro(texto, familia, lineas_codigo):
    """True si más de la mitad del código son filas de datos (listas, tablas, mapas) y hay al menos 20."""
    if lineas_codigo < 20:
        return False
    filas = sum(1 for l in texto.split('\n') if FILA_DE_DATOS.match(l))
    return filas >= 20 and filas / lineas_codigo > 0.5
