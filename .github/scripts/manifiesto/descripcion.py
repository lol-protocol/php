"""Una descripción de respaldo para un archivo que el README no describe: la primera frase de su propio comentario."""
import re


def _limpia(linea):
    return re.sub(r'^[\s/*#<!>\-–]+|[\s*/>\-]+$', '', linea).strip()


def _por_nombres(texto, lenguaje):
    """Último recurso, y dicho como tal: los nombres de lo que el archivo define."""
    patrones = {
        'PHP': r'^\s*(?:final\s+|abstract\s+)?(?:class|interface|trait|enum)\s+(\w+)|^\s*function\s+(\w+)',
        'JavaScript': r'^\s*(?:export\s+)?(?:async\s+)?function\s+(\w+)|^\s*(?:export\s+)?class\s+(\w+)',
        'Java': r'^\s*(?:public\s+|final\s+)*(?:class|record|interface|enum)\s+(\w+)',
        'Python': r'^\s*(?:def|class)\s+(\w+)', 'Shell': r'^\s*(\w+)\(\)\s*\{',
    }
    if lenguaje not in patrones:
        return ''
    nombres = list(dict.fromkeys(a or b for a, b in (m if isinstance(m, tuple) else (m, '') for m in re.findall(patrones[lenguaje], texto, re.M))))
    return ('(auto) define ' + ', '.join(nombres[:4]) + (' y más' if len(nombres) > 4 else '')) if nombres else ''


def de(texto, lenguaje):
    """La primera línea con contenido del comentario de cabecera (o el primer título de un .md); si no, los nombres que define."""
    return _cabecera(texto, lenguaje) or _por_nombres(texto, lenguaje)


def _cabecera(texto, lenguaje):
    if lenguaje == 'Markdown':
        m = re.search(r'^#\s+(.+)$', texto, re.M)
        return m.group(1).strip() if m else ''
    if lenguaje == 'Python':
        m = re.search(r'^(?:#!.*\n)?\s*(?:"""|\'\'\')\s*(.+)', texto)
        return _limpia(re.sub(r'(?:"""|\'\'\').*$', '', m.group(1))) if m else ''  # docstring de una línea: sin las comillas de cierre
    for linea in texto.split('\n')[:40]:
        s = linea.strip()
        if not s or s in ('<?php', '?>') or s.startswith(('#!', 'declare(', 'namespace ', 'use ', 'import ', 'package ', '"use strict"', "'use strict'")):
            continue
        if s.startswith(('/**', '/*', '//', '#', '--', '<!--', '*')):
            limpia = _limpia(s)
            if limpia and not limpia.startswith(('@', 'eslint', 'phpcs', 'phpstan')):
                return limpia[:160]
            continue
        break
    return ''
