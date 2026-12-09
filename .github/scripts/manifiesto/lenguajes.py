"""Qué lenguaje es cada archivo, cómo escribe sus comentarios y con qué versión funciona."""
import json
import os
import re

# extensión -> (lenguaje, familia de comentarios: 'c' // y /* */, 'hash' #, 'sql' --, 'html' <!-- -->, None: sin comentarios)
EXTENSIONES = {
    '.php': ('PHP', 'c'), '.js': ('JavaScript', 'c'), '.mjs': ('JavaScript', 'c'), '.ts': ('TypeScript', 'c'),
    '.java': ('Java', 'c'), '.py': ('Python', 'hash'), '.sh': ('Shell', 'hash'), '.bash': ('Shell', 'hash'),
    '.css': ('CSS', 'c'), '.html': ('HTML', 'html'), '.sql': ('SQL', 'sql'), '.md': ('Markdown', None),
    '.json': ('JSON', None), '.csv': ('CSV', None), '.tsv': ('TSV', None), '.svg': ('SVG', None),
    '.yml': ('YAML', 'hash'), '.yaml': ('YAML', 'hash'), '.txt': ('Texto', None), '.http': ('HTTP', 'hash'),
}
CODIGO = {'PHP', 'JavaScript', 'TypeScript', 'Java', 'Python', 'Shell', 'CSS', 'HTML', 'SQL'}


def lenguaje_de(ruta):
    """(lenguaje, familia de comentarios) por la extensión; un script sin extensión con #! es Shell o lo que diga."""
    ext = os.path.splitext(ruta)[1].lower()
    if ext in EXTENSIONES:
        return EXTENSIONES[ext]
    return ('Otro', None)


def lenguaje_por_shebang(texto):
    primera = texto.split('\n', 1)[0]
    if primera.startswith('#!'):
        for nombre, lang, fam in (('php', 'PHP', 'c'), ('python', 'Python', 'hash'), ('node', 'JavaScript', 'c'), ('sh', 'Shell', 'hash')):
            if re.search(r'\b' + nombre + r'\b', primera):
                return lang, fam
    return None


def _json(ruta):
    try:
        with open(ruta, encoding='utf-8') as f:
            return json.load(f)
    except (OSError, ValueError):
        return {}


def _nvmrc(raiz_proyecto):
    """La versión de Node que fija .nvmrc ('22' o 'v22.1.0' -> '22' o '22.1.0'), o '' si no hay."""
    try:
        with open(os.path.join(raiz_proyecto, '.nvmrc'), encoding='utf-8') as f:
            return f.read().strip().lstrip('v')
    except OSError:
        return ''


def version_de(lenguaje, raiz_proyecto):
    """La versión que el proyecto declara (composer.json, package.json o, para Node, .nvmrc), o '' si no la declara."""
    if lenguaje == 'PHP':
        v = _json(os.path.join(raiz_proyecto, 'composer.json')).get('require', {}).get('php')
        return f'PHP {v}' if v else ''
    if lenguaje in ('JavaScript', 'TypeScript'):
        v = _json(os.path.join(raiz_proyecto, 'package.json')).get('engines', {}).get('node') or _nvmrc(raiz_proyecto)
        return f'Node {v}' if v else ''
    if lenguaje == 'Shell':
        return 'bash'
    return ''
