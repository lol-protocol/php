#!/usr/bin/env python3
"""Mantiene manifiesto.tsv, la lista de cada archivo versionado del repositorio: qué hace, su lenguaje, cuántas
líneas tiene, qué versión lo corre, su calidad y unas banderas (comentarios, datos en duro, generado).

Sigue el formato de efemerides/manifiesto.tsv (las mismas 15 primeras columnas, en el mismo orden) y agrega tres:
`proyecto`, `bytes` y `origen_que_hace`.

Con 8.000 archivos nadie puede escribir cada fila a mano, así que cada columna dice de dónde sale:

  MEDIDAS (las calcula este script): lenguaje, loc, loc_codigo, lineas_comentario, tiene_comentarios, bytes.
  DERIVADAS POR REGLAS (las calcula este script, con reglas que se leen aquí): emoji, tipo, version_compatible
      (de composer.json y de los workflows de CI del proyecto), datos_en_duro, generado, cubierto_por
      (las pruebas del proyecto que nombran el archivo), calidad y nota_calidad (solo para código: señales, no un juicio).
  EXTRAÍDA: que_hace sale de donde ya estaba escrito, y `origen_que_hace` dice de dónde:
      «a mano»   fila escrita por una persona: este script la conserva tal cual (incluye las de efemerides/);
      «readme»   la descripción de una tabla o lista de un README o documento del repositorio;
      «cabecera» la primera frase del comentario de cabecera del propio archivo;
      «titulo»   el título del documento, las columnas de la tabla o las claves del JSON;
      «declaraciones» lo que declara el archivo (sus clases, funciones), cuando no tiene comentario de cabecera;
      «regla»    una frase hecha con el tipo de archivo y el proyecto (lo más pobre: conviene reemplazarla a mano).

Para corregir una fila, edítala en manifiesto.tsv y pon `a mano` en `origen_que_hace`: este script ya no la toca (salvo las
columnas medidas, que siempre recalcula).

Uso, desde cualquier carpeta del repositorio:
  python3 .github/scripts/manifiesto-repositorio.py              reescribe manifiesto.tsv
  python3 .github/scripts/manifiesto-repositorio.py --comprobar  no escribe: sale con 1 si falta una fila, sobra otra o una medida está vieja
                                                     (con 2 si el argumento no se conoce)

«loc» son las líneas del archivo; «lineas_comentario», las que son solo comentario (no cuenta el comentario al final de una
línea de código; en Python cuenta las líneas de un docstring); «loc_codigo», las que no están en blanco ni son solo comentario.
JSON, CSV, TSV, Markdown y los binarios no llevan comentarios: tiene_comentarios es «n/a».
"""
import csv
import json
import os
import re
import subprocess
import sys
from collections import defaultdict

RAIZ = os.path.abspath(os.path.join(os.path.dirname(__file__), '..', '..'))
SALIDA = os.path.join(RAIZ, 'manifiesto.tsv')
PROPIO = 'manifiesto.tsv'

COLUMNAS = ['archivo', 'emoji', 'tipo', 'que_hace', 'lenguaje', 'version_compatible', 'loc', 'loc_codigo', 'lineas_comentario',
            'tiene_comentarios', 'datos_en_duro', 'generado', 'cubierto_por', 'calidad', 'nota_calidad',
            'proyecto', 'bytes', 'origen_que_hace']
MEDIDAS = ['lenguaje', 'loc', 'loc_codigo', 'lineas_comentario', 'tiene_comentarios', 'bytes', 'proyecto']

# extensión -> (lenguaje, familia de comentarios, tipo de archivo)
EXT = {
    '.php': ('PHP', 'c', 'código'), '.js': ('JavaScript', 'c', 'código'), '.mjs': ('JavaScript (módulo)', 'c', 'código'),
    '.cjs': ('JavaScript (CommonJS)', 'c', 'código'), '.java': ('Java', 'c', 'código'), '.py': ('Python', 'py', 'código'),
    '.sh': ('Bash', 'hash', 'código'), '.bats': ('Bats (Bash)', 'hash', 'prueba'), '.css': ('CSS', 'c', 'interfaz'),
    '.html': ('HTML', 'html', 'interfaz'), '.svg': ('SVG', 'html', 'gráfico'), '.sql': ('SQL', 'sql', 'datos'),
    '.json': ('JSON', None, 'datos'), '.jsonl': ('JSON Lines', None, 'datos'), '.csv': ('CSV', None, 'datos'),
    '.tsv': ('TSV', None, 'datos'), '.md': ('Markdown', None, 'documentación'), '.txt': ('Texto', None, 'documentación'),
    '.yml': ('YAML', 'hash', 'configuración'), '.yaml': ('YAML', 'hash', 'configuración'), '.neon': ('NEON', 'hash', 'configuración'),
    '.dist': ('configuración (.dist)', 'xml', 'configuración'), '.xml': ('XML', 'html', 'configuración'),
    '.lock': ('lock', None, 'configuración'), '.toml': ('TOML', 'hash', 'configuración'), '.ini': ('INI', 'hash', 'configuración'),
    '.cjs.map': ('mapa', None, 'datos'), '.gz': ('gzip', None, 'datos'), '.jpg': ('JPEG', None, 'gráfico'),
    '.jpeg': ('JPEG', None, 'gráfico'), '.png': ('PNG', None, 'gráfico'), '.gif': ('GIF', None, 'gráfico'),
    '.webp': ('WebP', None, 'gráfico'), '.ico': ('ICO', None, 'gráfico'), '.woff2': ('WOFF2', None, 'fuente'),
    '.woff': ('WOFF', None, 'fuente'), '.ttf': ('TrueType', None, 'fuente'), '.otf': ('OpenType', None, 'fuente'),
    '.pdf': ('PDF', None, 'documentación'), '.mid': ('MIDI', None, 'datos'), '.sf2': ('SoundFont', None, 'datos'),
    '.mmd': ('Mermaid', 'pct', 'documentación'), '.cron': ('cron', 'hash', 'configuración'), '.sha256': ('SHA-256', None, 'datos'),
    '.gitignore': ('Git (ignorados)', 'hash', 'configuración'), '.gitkeep': ('Git (carpeta vacía)', None, 'configuración'),
    '.gitattributes': ('Git (atributos)', 'hash', 'configuración'), '.editorconfig': ('EditorConfig', 'hash', 'configuración'),
    '.nvmrc': ('nvm (versión de Node)', None, 'configuración'), '.htaccess': ('Apache', 'hash', 'configuración'),
    '.bash': ('Bash', 'hash', 'código'), '.http': ('HTTP (peticiones de ejemplo)', 'hash', 'datos'),
    '.example': ('plantilla de configuración', 'hash', 'configuración'), '.env': ('variables de entorno', 'hash', 'configuración'),
}
# archivos sin extensión que se conocen por su nombre
POR_NOMBRE = {'LICENSE': ('Texto (licencia)', None, 'documentación'), 'CODEOWNERS': ('CODEOWNERS', 'hash', 'configuración'),
              'Dockerfile': ('Dockerfile', 'hash', 'configuración'), 'Makefile': ('Makefile', 'hash', 'configuración')}
# shebang -> (lenguaje, familia)
SHEBANG = {'php': ('PHP', 'c'), 'python': ('Python', 'py'), 'python3': ('Python', 'py'), 'bash': ('Bash', 'hash'), 'sh': ('Bash', 'hash'),
           'node': ('JavaScript', 'c')}
BINARIOS = {'.gz', '.jpg', '.jpeg', '.png', '.gif', '.webp', '.ico', '.woff2', '.woff', '.ttf', '.otf', '.pdf', '.mid', '.sf2'}
SIN_COMENTARIOS = {'.json', '.jsonl', '.csv', '.tsv', '.md', '.txt', '.lock', '.sha256', '.gitkeep', '.nvmrc'}
EMOJI = {'PHP': '🐘', 'JavaScript': '🟨', 'Python': '🐍', 'Java': '☕', 'Bash': '🐚'}
EMOJI_TIPO = {'código': '💻', 'prueba': '🧪', 'documentación': '📖', 'datos': '📦', 'CI': '⚙️', 'configuración': '🔧',
              'interfaz': '🌐', 'gráfico': '🖼️', 'fuente': '🔤', 'otro': '❔', 'generado': '🏭'}
PRUEBAS_DIR = {'tests', 'test', 'pruebas', 'prueba', '__tests__'}
GENERICOS = {'index', 'main', 'build', 'config', 'app', 'test', 'tests', 'utils', 'util', 'helpers', 'init', '__init__', 'readme',
             'run', 'setup', 'install', 'common', 'types', 'data', 'style', 'styles', 'script', 'scripts', 'ejecutar', 'generar', 'cli'}
MARCAS_GENERADO = re.compile(r'(@generated|auto-?generated|generated (by|from|with|file)|generado (por|autom|con)|do not edit|'
                             r'no se edita a mano|este archivo se genera|archivo generado|no editar|BEGIN generated)', re.I)
MARCAS_ESTRICTAS = re.compile(r'(@generated|auto-?generated|do not edit|no editar a mano|este archivo (está|esta) generado|^\W*archivo generado)', re.I | re.M)
RUTAS_GENERADAS = re.compile(r'(^|/)(dist|exportes|por-idioma|build|generated|generado)/|\.min\.(js|css)$|(^|/)(composer|package)-?lock\.json$|'
                             r'(^|/)composer\.lock$|(^|/)vectores\.(json|tsv)$')


def git_archivos():
    salida = subprocess.run(['git', 'ls-files', '-z'], cwd=RAIZ, check=True, capture_output=True).stdout
    return sorted(a for a in salida.decode('utf-8').split('\0') if a and a != PROPIO and os.path.isfile(os.path.join(RAIZ, a)))


def limpiar(texto):
    return re.sub(r'\s+', ' ', str(texto)).strip()


def leer(ruta):
    with open(os.path.join(RAIZ, ruta), 'rb') as f:
        crudo = f.read()
    return crudo, crudo.decode('utf-8', errors='replace')


def ext_de(archivo):
    nombre = os.path.basename(archivo)
    if nombre.startswith('.') and nombre.count('.') == 1:
        return nombre  # .gitignore, .gitkeep
    return os.path.splitext(nombre)[1].lower()


def proyecto_de(archivo):
    partes = archivo.split('/')
    if len(partes) == 1:
        return '(raíz)'
    return partes[0]


# ---------- medir ----------

def medir(texto, familia, ext):
    """(loc, loc_codigo, lineas_comentario) de un texto, según su familia de comentarios."""
    lineas = texto.split('\n')
    if lineas and lineas[-1] == '':
        lineas.pop()
    comentario = 0
    codigo = 0
    en_bloque = False
    en_html = False
    en_doc = None
    for i, linea in enumerate(lineas):
        s = linea.strip()
        if s == '':
            continue
        if familia == 'py' and en_doc:
            comentario += 1
            if en_doc in s:
                en_doc = None
            continue
        if en_bloque:
            comentario += 1
            if '*/' in s:
                en_bloque = False
            continue
        if en_html:
            comentario += 1
            if '-->' in s:
                en_html = False
            continue
        es_comentario = False
        if familia == 'c':
            if s.startswith('//') or (s.startswith('#') and not s.startswith('#[') and ext == '.php'):
                es_comentario = True
            elif s.startswith('/*'):
                es_comentario = True
                if '*/' not in s[2:]:
                    en_bloque = True
        elif familia == 'hash':
            es_comentario = s.startswith('#') and not (i == 0 and s.startswith('#!'))
        elif familia == 'py':
            if s.startswith('#') and not (i == 0 and s.startswith('#!')):
                es_comentario = True
            else:
                m = re.match(r'^[rRbBuU]?("""|\'\'\')', s)
                if m:
                    es_comentario = True
                    if s.count(m.group(1)) < 2:
                        en_doc = m.group(1)
        elif familia == 'pct':
            es_comentario = s.startswith('%%')
        elif familia == 'sql':
            if s.startswith('--'):
                es_comentario = True
            elif s.startswith('/*'):
                es_comentario = True
                if '*/' not in s[2:]:
                    en_bloque = True
        elif familia in ('html', 'xml'):
            if s.startswith('<!--'):
                es_comentario = True
                if '-->' not in s[4:]:
                    en_html = True
            elif ext == '.html' and (s.startswith('//') or s.startswith('/*')):
                es_comentario = s.startswith('//') or '*/' in s
        if es_comentario:
            comentario += 1
        else:
            codigo += 1
    return len(lineas), codigo, comentario


# ---------- versiones ----------

def versiones_de_ci():
    """{proyecto: {'php': [...], 'python': [...], 'node': [...], 'java': [...]}} a partir de los workflows de CI."""
    por_proyecto = defaultdict(lambda: defaultdict(set))
    carpeta = os.path.join(RAIZ, '.github', 'workflows')
    for nombre in sorted(os.listdir(carpeta)):
        if not nombre.endswith(('.yml', '.yaml')):
            continue
        texto = open(os.path.join(carpeta, nombre), encoding='utf-8').read()
        proyectos = set(re.findall(r'^\s*-\s*["\']?([A-Za-z0-9_\-]+)/\*\*', texto, re.M))
        if not proyectos:
            continue
        valores = defaultdict(set)
        for clave, etiqueta in (('php', 'php'), ('python', 'python'), ('node', 'node'), ('java', 'java')):
            for m in re.finditer(r'(?:' + clave + r'-version|\b' + clave + r')\s*:\s*(\[[^\]]*\]|["\']?[0-9][0-9.]*["\']?)', texto):
                for v in re.findall(r'[0-9]+(?:\.[0-9]+)*', m.group(1)):
                    valores[etiqueta].add(v)
        for p in proyectos:
            for etiqueta, vs in valores.items():
                por_proyecto[p][etiqueta] |= vs
    return por_proyecto


def clave_version(v):
    return tuple(int(x) for x in v.split('.'))


def rango(vs):
    ordenadas = sorted(vs, key=clave_version)
    if not ordenadas:
        return ''
    return ordenadas[0] if len(ordenadas) == 1 else ordenadas[0] + ' a ' + ordenadas[-1]


def piso_php(proyecto):
    ruta = os.path.join(RAIZ, proyecto, 'composer.json') if proyecto != '(raíz)' else os.path.join(RAIZ, 'composer.json')
    try:
        return json.load(open(ruta, encoding='utf-8')).get('require', {}).get('php', '')
    except (OSError, ValueError):
        return ''


def version_compatible(proyecto, lenguaje, ci):
    v = ci.get(proyecto, {})
    base = lenguaje.split(' (')[0]
    if base == 'PHP':
        piso = piso_php(proyecto)
        partes = []
        if piso:
            partes.append('PHP ' + piso.replace('>=', '≥ ').replace('^', '≥ '))
        else:
            partes.append('PHP')
        if v.get('php'):
            partes.append('CI: ' + rango(v['php']))
        return ' · '.join(partes) if len(partes) > 1 or piso else 'PHP (sin versión fijada)'
    if base == 'JavaScript':
        return 'Node ' + rango(v['node']) if v.get('node') else 'JavaScript (navegador o Node; sin versión fijada)'
    if base == 'Python':
        return 'Python ' + rango(v['python']) if v.get('python') else 'Python 3 (sin versión fijada)'
    if base == 'Java':
        return 'Java ' + rango(v['java']) if v.get('java') else 'Java (sin versión fijada)'
    if base in ('Bash', 'Bats'):
        return 'Bash (Ubuntu)'
    if base == 'YAML' and lenguaje == 'YAML':
        return 'YAML (GitHub Actions o configuración)'
    return lenguaje


# ---------- derivadas ----------

def datos_de_tipo(archivo, ext, texto):
    """(lenguaje, familia de comentarios, tipo) de un archivo: por extensión, por nombre o por su shebang."""
    nombre = os.path.basename(archivo)
    if nombre in POR_NOMBRE:
        return POR_NOMBRE[nombre]
    if ext in EXT:
        return EXT[ext]
    if texto and texto.startswith('#!'):
        interprete = re.sub(r'^.*[/ ]', '', texto.split('\n', 1)[0].strip().split()[-1] if texto.split('\n', 1)[0].split() else '')
        if interprete in SHEBANG:
            return SHEBANG[interprete] + ('código',)
    return ('otro', None, 'otro')


def tipo_de(archivo, ext, texto=None):
    if archivo.startswith('.github/workflows/'):
        return 'CI'
    partes = archivo.split('/')
    nombre = partes[-1]
    lang, _, tipo = datos_de_tipo(archivo, ext, texto)
    es_prueba_dir = any(p in PRUEBAS_DIR for p in partes[:-1])
    es_prueba_nombre = re.search(r'(^test_|Test\.php$|\.test\.(m?js|py)$|_test\.(py|php)$|\.bats$|Tests?\.java$)', nombre) is not None
    if tipo == 'código' and (es_prueba_nombre or es_prueba_dir):
        return 'prueba'
    if ext == '.bats':
        return 'prueba'
    if tipo in ('código',) and nombre.startswith('test') and es_prueba_dir:
        return 'prueba'
    if tipo == 'código' and es_prueba_dir and re.search(r'(^|/)(fixtures|muestras|datos)/', archivo):
        return 'datos'
    return tipo


def emoji_de(tipo, lenguaje, generado):
    if generado == 'sí' and tipo in ('datos', 'documentación', 'interfaz', 'gráfico'):
        return EMOJI_TIPO['generado']
    if tipo == 'código':
        return EMOJI.get(lenguaje.split(' (')[0], EMOJI_TIPO['código'])
    return EMOJI_TIPO.get(tipo, EMOJI_TIPO['otro'])


def es_generado(archivo, texto, tipo):
    """«sí», «parcial» (tiene regiones generadas) o «no». En el código solo cuentan las marcas estrictas: un script cuyo
    comentario dice «genera el informe» no está generado. En datos, documentos y páginas, además, «generado por …»."""
    if RUTAS_GENERADAS.search(archivo):
        return 'sí'
    if texto is None:
        return 'no'
    if re.search(r'BEGIN generated', texto):
        return 'parcial'
    if tipo in ('código', 'prueba', 'configuración', 'CI'):
        return 'sí' if MARCAS_ESTRICTAS.search('\n'.join(texto.split('\n', 12)[:12])) else 'no'
    inicio = '\n'.join(texto.split('\n', 40)[:40])
    return 'sí' if MARCAS_GENERADO.search(inicio) else 'no'


def datos_en_duro(ext, tipo, texto, lenguaje):
    if ext in BINARIOS:
        return 'n/a'
    if tipo == 'datos':
        return 'sí (todo el archivo)'
    if tipo in ('gráfico', 'fuente'):
        return 'n/a'
    if texto is None:
        return 'n/a'
    if ext in ('.md', '.txt'):
        filas = len(re.findall(r'^\|.*\|\s*$', texto, re.M))
        return 'sí (%d filas de tablas)' % filas if filas >= 25 else 'no'
    pares = len(re.findall(r'^\s*[\'"“][^\'"\n]{1,160}[\'"”]\s*(=>|:|,|\))', texto, re.M))
    numeros = len(re.findall(r'^\s*[\[(]?\s*-?\d+(\.\d+)?\s*,\s*-?\d+(\.\d+)?\s*,\s*-?\d+', texto, re.M))
    total = pares + numeros
    return 'sí (~%d líneas de tablas o listas)' % total if total >= 30 else 'no'


# ---------- que_hace ----------

def primera_frase(texto, tope=220):
    texto = limpiar(texto)
    m = re.match(r'^(.+?[.!?:])(\s|$)', texto)
    frase = m.group(1) if m else texto
    frase = frase.rstrip(':')
    return frase if len(frase) <= tope else frase[:tope - 1].rstrip() + '…'


def cabecera(archivo, ext, texto):
    """Primera frase del comentario de cabecera del archivo, o ''."""
    if texto is None:
        return ''
    lineas = texto.split('\n')[:80]
    base = os.path.basename(archivo)
    if ext in ('.php', '.js', '.mjs', '.cjs', '.java', '.css', '.sql'):
        bloque = re.search(r'/\*\*?(.*?)\*/', '\n'.join(lineas), re.S)
        if bloque:
            limpio = [re.sub(r'^\s*\*\s?', '', l) for l in bloque.group(1).split('\n')]
            parrafo = []
            for l in limpio:
                if l.strip().startswith('@') and parrafo:
                    break
                if l.strip() == '' and parrafo:
                    break
                if l.strip():
                    parrafo.append(l.strip())
            t = ' '.join(parrafo)
            if t and not t.startswith('@') and not re.match(r'^(Copyright|License|Licensed)\b', t):
                return primera_frase(t)
        comentarios = []
        for l in lineas:
            s = l.strip()
            if s.startswith(('<?php', '#!', "'use strict'", '"use strict"', 'declare(', 'namespace ', 'package ', 'import ', 'use ')):
                continue
            if s.startswith('//') or s.startswith('--'):
                comentarios.append(s.lstrip('/-# ').strip())
            elif comentarios or s:
                break
        if comentarios:
            return primera_frase(' '.join(c for c in comentarios if c))
        return ''
    if ext == '.py':
        m = re.search(r'^\s*[rRuU]?("""|\'\'\')(.*?)\1', '\n'.join(lineas), re.S | re.M)
        if m:
            parrafo = [l.strip() for l in m.group(2).strip().split('\n\n')[0].split('\n') if l.strip()]
            if parrafo:
                return primera_frase(' '.join(parrafo))
    if ext in ('.py', '.sh', '.bats', '.yml', '.yaml', '.neon', '.toml', '.ini') or base in ('.gitignore',):
        comentarios = []
        for l in lineas:
            s = l.strip()
            if s.startswith('#!') or re.match(r'^#\s*(-\*-|vim:|shellcheck|encoding|coding)', s):
                continue
            if s.startswith('#'):
                comentarios.append(s.lstrip('# ').strip())
            elif s == '' and not comentarios:
                continue
            else:
                break
        comentarios = [c for c in comentarios if c and not re.match(r'^[-=_*#\s]+$', c)]
        if comentarios:
            return primera_frase(' '.join(comentarios))
    if ext in ('.yml', '.yaml') and archivo.startswith('.github/workflows/'):
        nombre = re.search(r'^name:\s*(.+)$', texto, re.M)
        comentario = []
        for l in lineas[:25]:
            s_ = l.strip()
            if s_.startswith('#'):
                comentario.append(s_.lstrip('# ').strip())
            elif comentario:
                break
        base = 'Workflow «%s»' % nombre.group(1).strip().strip('"\'') if nombre else ''
        if comentario:
            return (base + ': ' if base else '') + primera_frase(' '.join(c for c in comentario if c))
        return base
    if ext == '.html':
        m = re.search(r'<title>(.*?)</title>', texto, re.S | re.I)
        if m and limpiar(m.group(1)):
            return limpiar(m.group(1))
    if ext == '.svg':
        m = re.search(r'<title>(.*?)</title>', texto, re.S | re.I)
        if m and limpiar(m.group(1)):
            return limpiar(m.group(1))
    return ''


def declaraciones(archivo, ext, texto):
    """Una frase hecha con lo que el archivo declara (clases, funciones…), para el código sin comentario de cabecera."""
    if texto is None:
        return ''
    nombres = []
    if ext == '.php':
        tipos = re.findall(r'^\s*(?:(?:final|abstract|readonly)\s+)*(class|interface|trait|enum)\s+([A-Za-z_][A-Za-z0-9_]*)', texto, re.M)
        etiqueta = {'class': 'la clase', 'interface': 'la interfaz', 'trait': 'el trait', 'enum': 'el enum'}
        if tipos:
            tipo, nombre = tipos[0]
            ext_ = re.search(r'^\s*(?:(?:final|abstract|readonly)\s+)*%s\s+%s\s+extends\s+([A-Za-z_\\][A-Za-z0-9_\\]*)' % (tipo, nombre), texto, re.M)
            imp = re.search(r'^\s*(?:(?:final|abstract|readonly)\s+)*%s\s+%s[^{]*?\bimplements\s+([A-Za-z_\\, ]+)' % (tipo, nombre), texto, re.M)
            base = 'Define %s %s' % (etiqueta[tipo], nombre)
            if ext_:
                base += ', que extiende ' + ext_.group(1)
            if imp:
                base += ' e implementa ' + limpiar(imp.group(1))
            metodos = re.findall(r'^\s*public\s+(?:static\s+)?function\s+([A-Za-z_][A-Za-z0-9_]*)', texto, re.M)
            metodos = [m for m in metodos if m != '__construct']
            if metodos:
                base += '; métodos públicos: ' + ', '.join(metodos[:5]) + (' y %d más' % (len(metodos) - 5) if len(metodos) > 5 else '')
            return base + '.'
        funciones = re.findall(r'^function\s+([A-Za-z_][A-Za-z0-9_]*)', texto, re.M)
        nombres = funciones
    elif ext in ('.js', '.mjs', '.cjs'):
        nombres = re.findall(r'^\s*(?:export\s+)?(?:async\s+)?(?:function\s*\*?|class)\s+([A-Za-z_$][A-Za-z0-9_$]*)', texto, re.M)
        if not nombres:
            nombres = re.findall(r'^\s*(?:var|let|const)\s+([A-Za-z_$][A-Za-z0-9_$]*)\s*=\s*(?:async\s*)?(?:function|\()', texto, re.M)
    elif ext == '.py':
        nombres = re.findall(r'^(?:class|def)\s+([A-Za-z_][A-Za-z0-9_]*)', texto, re.M)
    elif ext == '.java':
        nombres = re.findall(r'^\s*(?:public\s+|final\s+|abstract\s+)*(?:class|interface|enum|record)\s+([A-Za-z_][A-Za-z0-9_]*)', texto, re.M)
    if nombres:
        return 'Declara ' + ', '.join(nombres[:5]) + (' y %d más' % (len(nombres) - 5) if len(nombres) > 5 else '') + '.'
    return ''


def util_cabecera(frase):
    """La cabecera sirve si dice algo: no un título de sección suelto («Uso») ni una sola palabra."""
    if len(frase) < 12 or frase.lower().rstrip('.:') in ('uso', 'usage', 'ejemplo', 'example', 'descripción', 'description'):
        return ''
    return frase


def titulo(archivo, ext, texto):
    if texto is None:
        return ''
    if ext == '.md':
        m = re.search(r'^#\s+(.+)$', texto, re.M)
        return limpiar(m.group(1)) if m else ''
    if ext in ('.csv', '.tsv'):
        primera = texto.split('\n', 1)[0].strip('\r')
        columnas = [c.strip().strip('"') for c in (primera.split('\t') if ext == '.tsv' else primera.split(','))]
        columnas = [c for c in columnas if c]
        if columnas:
            return 'Tabla con las columnas: ' + ', '.join(columnas[:8]) + (' y %d más' % (len(columnas) - 8) if len(columnas) > 8 else '')
    if ext == '.json':
        try:
            d = json.loads(texto)
        except ValueError:
            return ''
        if isinstance(d, dict):
            for k in ('descripcion', 'description', 'descripción'):
                if isinstance(d.get(k), str) and d[k].strip():
                    return primera_frase(d[k])
            claves = list(d.keys())[:6]
            return 'Objeto JSON con las claves: ' + ', '.join(str(k) for k in claves) + (' …' if len(d) > 6 else '') if claves else ''
        if isinstance(d, list):
            return 'Lista JSON de %d elementos' % len(d)
    if ext == '.sql':
        tablas = re.findall(r'CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?[`"\[]?([A-Za-z0-9_.]+)', texto, re.I)
        if tablas:
            return 'Esquema SQL: crea ' + ', '.join(tablas[:5]) + (' …' if len(tablas) > 5 else '')
    return ''


def descripciones_de_readme(archivos):
    """{archivo: descripción} de las tablas y listas de los .md del repositorio que nombran un archivo con su ruta."""
    existentes = set(archivos)
    por_archivo = {}
    for md in archivos:
        if not md.lower().endswith('.md'):
            continue
        try:
            texto = open(os.path.join(RAIZ, md), encoding='utf-8').read()
        except OSError:
            continue
        carpeta = os.path.dirname(md)
        for linea in texto.split('\n'):
            m = re.match(r'^\|\s*\[?`([^`|]+)`\]?(?:\([^)]*\))?\s*\|\s*(.+?)\s*\|?\s*$', linea)
            if not m:
                m = re.match(r'^\s*[-*]\s+\[?`([^`]+)`\]?(?:\([^)]*\))?\s*(?:—|–|-|:)\s+(.+)$', linea)
            if not m:
                continue
            ruta = m.group(1).strip().rstrip('/')
            ruta = os.path.normpath(os.path.join(carpeta, ruta)).replace('\\', '/')
            if ruta in existentes and ruta not in por_archivo and ruta != md:
                desc = re.sub(r'`', '', re.sub(r'\[([^\]]*)\]\([^)]*\)', r'\1', m.group(2)))
                desc = limpiar(desc)
                if len(desc) >= 12 and not re.match(r'^[-:| ]+$', desc):
                    por_archivo[ruta] = primera_frase(desc, 260)
    return por_archivo


def descripcion_de_proyectos():
    """{carpeta: descripción corta} de la tabla de proyectos del README raíz."""
    d = {}
    texto = open(os.path.join(RAIZ, 'README.md'), encoding='utf-8').read()
    for m in re.finditer(r'^\|\s*\[`([^`/]+)/?`\]\([^)]*\)\s*\|\s*(.+?)\s*\|\s*$', texto, re.M):
        d[m.group(1)] = primera_frase(re.sub(r'\[([^\]]*)\]\([^)]*\)', r'\1', m.group(2)).replace('`', ''), 140)
    return d


def regla(archivo, tipo, lenguaje, proyecto, proyectos):
    nombre = os.path.basename(archivo)
    donde = ' de %s (%s)' % (proyecto, proyectos[proyecto].rstrip('.')) if proyecto in proyectos else (' de %s' % proyecto if proyecto != '(raíz)' else ' de la raíz del repositorio')
    articulo = {'código': 'Código', 'prueba': 'Prueba', 'documentación': 'Documento', 'datos': 'Archivo de datos', 'CI': 'Workflow de CI',
                'configuración': 'Archivo de configuración', 'interfaz': 'Archivo de interfaz', 'gráfico': 'Gráfico',
                'fuente': 'Tipografía', 'otro': 'Archivo'}.get(tipo, 'Archivo')
    return '%s «%s» (%s)%s.' % (articulo, nombre, lenguaje, donde)


# ---------- pruebas, calidad ----------

PALABRA = re.compile(r'[A-Za-z0-9_]+')


def indice_de_pruebas(archivos, tipos, textos):
    """{proyecto: [(archivo de prueba, texto, conjunto de sus palabras)]}, con los textos que ya se leyeron.

    El conjunto de palabras (corridas de letras ASCII, cifras y «_») deja buscar un nombre de archivo en una prueba
    sin recorrer su texto: es lo mismo que buscarlo entre dos caracteres que no sean de esas."""
    por_proyecto = defaultdict(list)
    for a in archivos:
        if tipos[a] == 'prueba' and ext_de(a) in ('.php', '.js', '.mjs', '.py', '.java', '.sh', '.bats') and textos[a] is not None:
            por_proyecto[proyecto_de(a)].append((a, textos[a], set(PALABRA.findall(textos[a]))))
    return por_proyecto


def cubierto_por(archivo, tipo, ext, pruebas):
    if tipo != 'código' or ext not in ('.php', '.js', '.mjs', '.py', '.java', '.sh'):
        return 'n/a'
    stem = os.path.splitext(os.path.basename(archivo))[0]
    if stem.lower() in GENERICOS or len(stem) < 4:
        return 'no se sabe (nombre genérico)'
    candidatas = [(a, t, palabras) for a, t, palabras in pruebas.get(proyecto_de(archivo), []) if a != archivo]
    if PALABRA.fullmatch(stem):
        hallados = [os.path.basename(a) for a, _, palabras in candidatas if stem in palabras]
    else:  # un nombre con «-» o «.» no es una palabra: se busca en el texto
        patron = re.compile(r'(?<![A-Za-z0-9_])' + re.escape(stem) + r'(?![A-Za-z0-9_])')
        hallados = [os.path.basename(a) for a, t, _ in candidatas if patron.search(t)]
    if not hallados:
        return 'ninguna prueba lo nombra'
    return ', '.join(hallados[:3]) + (' y %d más' % (len(hallados) - 3) if len(hallados) > 3 else '')


def calidad(tipo, ext, generado, loc, loc_codigo, comentarios, cubierto):
    if tipo != 'código' or ext not in ('.php', '.js', '.mjs', '.py', '.java', '.sh'):
        return 'sin evaluar', 'La calidad solo se deriva para el código; el resto no se evalúa.'
    if generado == 'sí':
        return 'n/a', 'Generado: se corrige el generador, no el archivo.'
    probado = cubierto not in ('ninguna prueba lo nombra', 'no se sabe (nombre genérico)', 'n/a')
    desconocido = cubierto == 'no se sabe (nombre genérico)'
    ratio = (100.0 * comentarios / loc_codigo) if loc_codigo else 0.0
    comentado = comentarios > 0 and ratio >= 4.0
    puntos = (1 if probado else 0) + (1 if comentado else 0) + (1 if loc <= 600 else 0)
    nivel = {3: 'alta', 2: 'media', 1: 'baja', 0: 'baja'}[puntos]
    notas = ['probado: ' + cubierto if probado else ('prueba no determinable (nombre genérico)' if desconocido else 'sin prueba que lo nombre'),
             'comentarios: %.0f %% del código' % ratio, '%d líneas%s' % (loc, ' (largo: conviene partirlo)' if loc > 600 else '')]
    return nivel, '; '.join(notas) + '. Derivado de esas señales, no es un juicio de lectura.'


# ---------- construir ----------

def filas_a_mano():
    """Filas del manifiesto actual con origen «a mano», y las de efemerides/manifiesto.tsv (escritas a mano por su autora)."""
    a_mano = {}
    if os.path.isfile(SALIDA):
        with open(SALIDA, encoding='utf-8', newline='') as f:
            for fila in csv.DictReader(f, delimiter='\t', quoting=csv.QUOTE_NONE):
                if fila.get('origen_que_hace') == 'a mano':
                    a_mano[fila['archivo']] = fila
    efemerides = os.path.join(RAIZ, 'efemerides', 'manifiesto.tsv')
    heredadas = {}
    if os.path.isfile(efemerides):
        with open(efemerides, encoding='utf-8', newline='') as f:
            for fila in csv.DictReader(f, delimiter='\t', quoting=csv.QUOTE_NONE):
                ruta = os.path.normpath(os.path.join('efemerides', fila['archivo'])).replace('\\', '/')
                if 'que_hace' not in fila:
                    # Formato de manifiesto.py (#815): solo se hereda la descripción, y no si es una automática («(auto)»).
                    texto = (fila.get('descripcion') or '').strip()
                    if not texto or '(auto)' in texto:
                        continue
                    fila = {'que_hace': texto}
                heredadas[ruta] = fila
    return a_mano, heredadas


def construir():
    archivos = git_archivos()
    ci = versiones_de_ci()
    proyectos = descripcion_de_proyectos()
    readme = descripciones_de_readme(archivos)
    a_mano, heredadas = filas_a_mano()
    textos, tamanos = {}, {}
    for a in archivos:
        crudo_, texto_ = leer(a)
        tamanos[a] = len(crudo_)
        textos[a] = None if (ext_de(a) in BINARIOS or b'\0' in crudo_[:4096]) else texto_
    tipos = {a: tipo_de(a, ext_de(a), textos[a]) for a in archivos}
    pruebas = indice_de_pruebas(archivos, tipos, textos)

    filas = []
    for a in archivos:
        ext = ext_de(a)
        lenguaje, familia, _ = datos_de_tipo(a, ext, textos[a])
        if os.path.basename(a) == 'composer.lock':
            lenguaje = 'JSON (lock de Composer)'
        tipo = tipos[a]
        texto = textos[a]
        binario = texto is None
        proyecto = proyecto_de(a)
        fila = {c: '' for c in COLUMNAS}
        fila['archivo'] = a
        fila['proyecto'] = proyecto
        fila['bytes'] = str(tamanos[a])
        fila['lenguaje'] = lenguaje
        if binario:
            fila.update(loc='n/a', loc_codigo='n/a', lineas_comentario='n/a', tiene_comentarios='n/a')
        else:
            loc, codigo, coment = medir(texto, familia, ext)
            fila.update(loc=str(loc), loc_codigo=str(codigo), lineas_comentario=str(coment))
            sin_comentarios = ext in SIN_COMENTARIOS or familia is None
            fila['tiene_comentarios'] = 'n/a' if sin_comentarios else ('sí' if coment else 'no')
        loc_n = int(fila['loc']) if fila['loc'].isdigit() else 0
        gen = es_generado(a, texto, tipo)
        fila['generado'] = gen
        fila['tipo'] = tipo
        fila['emoji'] = emoji_de(tipo, lenguaje, gen)
        fila['version_compatible'] = version_compatible(proyecto, lenguaje, ci) if not binario else lenguaje
        fila['datos_en_duro'] = datos_en_duro(ext, tipo, texto, lenguaje)
        fila['cubierto_por'] = cubierto_por(a, tipo, ext, pruebas)
        nivel, nota = calidad(tipo, ext, gen, loc_n, int(fila['loc_codigo']) if fila['loc_codigo'].isdigit() else 0,
                              int(fila['lineas_comentario']) if fila['lineas_comentario'].isdigit() else 0, fila['cubierto_por'])
        fila['calidad'], fila['nota_calidad'] = nivel, nota

        ext_efectivo = ext if ext in EXT else {'PHP': '.php', 'Python': '.py', 'Bash': '.sh', 'JavaScript': '.js'}.get(lenguaje, ext)
        # La primera fuente que traiga un texto: una fila «a mano» vacía (error de una versión anterior) no tapa a las demás.
        origen = next((o for o in (a_mano.get(a), heredadas.get(a)) if o and o.get('que_hace')), {})
        heredado = {c: origen[c] for c in ('emoji', 'tipo', 'que_hace', 'version_compatible', 'datos_en_duro', 'generado',
                                           'cubierto_por', 'calidad', 'nota_calidad') if origen.get(c, '') != ''}
        if heredado.get('que_hace'):
            fila.update(heredado)
            # El vocabulario del manifiesto de la raíz es uno solo: se normalizan las categorías de las filas heredadas.
            fila['tipo'] = {'pruebas': 'prueba', 'herramienta': 'código', 'página': 'interfaz'}.get(fila['tipo'], fila['tipo'])
            m_gen = re.match(r'^(sí|no|parcial)\b\s*(.*)$', fila['generado'])
            if m_gen and m_gen.group(2):
                fila['nota_calidad'] = (fila['nota_calidad'] + ' Generado: ' + m_gen.group(2).strip('() ')).strip()
            if m_gen:
                fila['generado'] = m_gen.group(1)
            fila['origen_que_hace'] = 'a mano'
        else:
            for origen_, texto_que in (('readme', readme.get(a, '')), ('cabecera', util_cabecera(cabecera(a, ext_efectivo, texto))),
                                       ('titulo', titulo(a, ext_efectivo, texto)), ('declaraciones', declaraciones(a, ext_efectivo, texto))):
                if texto_que:
                    fila['que_hace'], fila['origen_que_hace'] = texto_que, origen_
                    break
            else:
                fila['que_hace'], fila['origen_que_hace'] = regla(a, tipo, lenguaje, proyecto, proyectos), 'regla'
        filas.append({c: limpiar(fila[c]) for c in COLUMNAS})
    return filas


def serializar(filas):
    salida = ['\t'.join(COLUMNAS)]
    salida += ['\t'.join(f[c] for c in COLUMNAS) for f in filas]
    return '\n'.join(salida) + '\n'


def main(argv):
    desconocidos = [a for a in argv if a != '--comprobar']
    if desconocidos:
        sys.stderr.write('Argumento desconocido: %s\nUso: python3 .github/scripts/manifiesto-repositorio.py [--comprobar]\n' % ' '.join(desconocidos))
        return 2
    filas = construir()
    texto = serializar(filas)
    if '--comprobar' in argv:
        actual = open(SALIDA, encoding='utf-8').read() if os.path.isfile(SALIDA) else ''
        if actual == texto:
            print('manifiesto.tsv está al día (%d archivos).' % len(filas))
            return 0
        viejas = {f['archivo']: f for f in csv.DictReader(actual.splitlines(), delimiter='\t', quoting=csv.QUOTE_NONE)}
        nuevas = {f['archivo']: f for f in filas}
        faltan = sorted(set(nuevas) - set(viejas))
        sobran = sorted(set(viejas) - set(nuevas))
        medidas = sorted(a for a in set(nuevas) & set(viejas) if any(viejas[a].get(c) != nuevas[a][c] for c in MEDIDAS))
        otras = sorted(a for a in set(nuevas) & set(viejas) if a not in medidas and viejas[a] != nuevas[a])
        sys.stderr.write('manifiesto.tsv no está al día: %d archivos sin fila, %d filas de más, %d con una medida vieja, %d con otra columna distinta.\n'
                         % (len(faltan), len(sobran), len(medidas), len(otras)))
        for etiqueta, lista in (('sin fila', faltan), ('de más', sobran), ('medida vieja', medidas)):
            for a in lista[:10]:
                sys.stderr.write('  %s: %s\n' % (etiqueta, a))
        sys.stderr.write('Corre `python3 .github/scripts/manifiesto-repositorio.py` y commitea lo que cambie.\n')
        return 1
    with open(SALIDA, 'w', encoding='utf-8', newline='') as f:
        f.write(texto)
    print('Escrito manifiesto.tsv: %d archivos.' % len(filas))
    return 0


if __name__ == '__main__':
    sys.exit(main(sys.argv[1:]))
