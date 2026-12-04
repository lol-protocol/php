"""Las descripciones que un README ya trae en su árbol de archivos (├── nombre   qué hace), para pasarlas al manifiesto."""
import os
import re

MARCA = re.compile(r'^(?P<sangria>[│ ]*)[├└]──\s+(?P<resto>.+)$')


def _nombres_y_texto(resto):
    """('a.php', 'b.php'), 'qué hacen': los nombres que abren la línea y el texto que sigue tras 2 o más espacios."""
    partes = re.split(r'\s{2,}', resto.strip(), maxsplit=1)
    nombres = [n.strip() for n in re.split(r'\s*(?:/|,)\s*', partes[0]) if n.strip()]
    return nombres, (partes[1].strip() if len(partes) > 1 else '')


def semilla(ruta_readme, archivos):
    """{archivo: descripción} para los `archivos` (rutas relativas a la carpeta) que el árbol del README describe."""
    carpetas, resultado = [], {}
    por_nombre = {}
    for a in archivos:
        por_nombre.setdefault(os.path.basename(a), []).append(a)
    with open(ruta_readme, encoding='utf-8') as f:
        for linea in f:
            m = MARCA.match(linea.rstrip('\n'))
            if not m:
                continue
            nivel = len(m.group('sangria')) // 4
            nombres, texto = _nombres_y_texto(m.group('resto'))
            carpetas = carpetas[:nivel]
            for nombre in nombres:
                if nombre.endswith('/'):
                    carpetas = carpetas[:nivel] + [nombre.rstrip('/')]
                    continue
                ruta = '/'.join(carpetas[:nivel] + [nombre])
                if ruta in archivos:
                    objetivo = [ruta]
                elif len(por_nombre.get(nombre, [])) == 1:
                    objetivo = por_nombre[nombre]
                else:
                    continue
                if texto:
                    resultado.setdefault(objetivo[0], texto)
    return resultado
