"""Los iconos de interfaz y su sprite."""
from .svg import documento_svg


ICONOS = {
    "marcalibro": '<rect x="9" y="2" width="6" height="20" rx="2"/><path d="M9 16l3-3 3 3"/><circle cx="13" cy="6.5" r="1" />',
    "libro": '<path d="M12 6c-2-1.5-5-2-8-1.5v13c3-.5 6 0 8 1.5 2-1.5 5-2 8-1.5v-13C17 4 14 4.5 12 6z"/><path d="M12 6v13"/>',
    "etiqueta": '<path d="M3 12V4h8l10 10-8 8z"/><circle cx="7.5" cy="8.5" r="1"/>',
    "buscar": '<circle cx="11" cy="11" r="6"/><path d="M20 20l-4.2-4.2"/>',
    "filtro": '<path d="M4 6h16M7 12h10M10 18h4"/>',
    "anadir": '<path d="M12 5v14M5 12h14"/>',
    "comprobar": '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
    "editar": '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="M13.5 6.5l4 4"/>',
    "descargar": '<path d="M12 4v11M7 11l5 5 5-5M5 20h14"/>',
    "compartir": '<circle cx="6" cy="12" r="2"/><circle cx="18" cy="6" r="2"/><circle cx="18" cy="18" r="2"/><path d="M8 11l8-4M8 13l8 4"/>',
    "papelera": '<path d="M5 7h14M10 7V4h4v3M7 7l1 13h8l1-13"/>',
    "resaltar": '<path d="M4 20h6M14 4l6 6-8 8-6-6z"/>',
    "cerrar": '<path d="M6 6l12 12M18 6L6 18"/>',
    "luna": '<path d="M20 14.5A8 8 0 019.5 4a8 8 0 1010.5 10.5z"/>',
    "tira": '<rect x="8" y="1" width="8" height="22" rx="2.5"/><path d="M8 17c2-2 3.5-2 4-1.5s2 .5 4-1"/>',
}


def icono(nombre):
    return documento_svg(24, 24, f'<g fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">{ICONOS[nombre]}</g>', nombre)


def sprite():
    s = "".join(f'<symbol id="{n}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">{c}</symbol>'
                for n, c in ICONOS.items())
    return f'<svg xmlns="http://www.w3.org/2000/svg" width="0" height="0" style="display:none">{s}</svg>\n'
