"""Incrustar en una página HTML sus hojas de estilo y scripts locales: un solo archivo que se puede publicar."""
import re

HOJA_LOCAL = re.compile(r'<link rel="stylesheet" href="((?:[\w-]+/)?[\w.-]+\.css)">')
SCRIPT_LOCAL = re.compile(r'<script src="((?:[\w-]+/)?[\w.-]+\.js)"></script>')


def locales(pagina):
    """Las rutas de las hojas y los scripts locales que enlaza la página."""
    return HOJA_LOCAL.findall(pagina) + SCRIPT_LOCAL.findall(pagina)


def incrustar(pagina, carpeta):
    """La página con esas hojas y esos scripts dentro; `carpeta` es donde están."""
    for patron, etiqueta in ((HOJA_LOCAL, "style"), (SCRIPT_LOCAL, "script")):
        pagina = patron.sub(lambda m, e=etiqueta: f"<{e}>\n{(carpeta / m[1]).read_text(encoding='utf-8')}</{e}>", pagina)
    return pagina
