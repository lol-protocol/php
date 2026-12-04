"""Qué diseños usan una imagen subida y su borrado en cascada."""
from .reglas import ErrorModeracion


def usos_de_imagen(almacen, imagen):
    """Diseños (de cualquier usuario) cuya receta usa esa imagen."""
    return [d for d in almacen.todos() if d["receta"]["fondo"].get("tipo") == "imagen" and d["receta"]["fondo"]["imagen"] == imagen]


def borrar_imagen(subidas, almacen, imagen, usuario, forzar=False):
    """Borra una imagen subida. Si hay diseños que la usan avisa de cuáles (ErrorModeracion con sus ids); con
    `forzar` los borra también. Devuelve los ids de los diseños borrados. Solo su dueño puede borrarla."""
    subidas.ruta(imagen, usuario)  # comprueba que existe y es suya (ErrorEditor si no)
    usos = usos_de_imagen(almacen, imagen)
    if usos and not forzar:
        ids = ", ".join(d["id"] for d in usos)
        compartidos = sum(1 for d in usos if d.get("visibilidad") == "compartido")
        raise ErrorModeracion(f"la imagen la usan {len(usos)} diseño(s) ({compartidos} compartido(s)): {ids}")
    for d in usos:
        almacen.borrar(d["id"])
    subidas.borrar(imagen, usuario)
    return [d["id"] for d in usos]


def resolver_diseno(ident, almacen, piezas):
    """Diseño al que apunta una marca: el de usuario guardado, la pieza del catálogo si existe, o None
    (el diseño se borró). La marca no cambia: quien la muestra elige qué enseñar cuando devuelve None."""
    if ident.startswith("cat:"):
        return {"id": ident, "origen": "catalogo", "version": 1, "pieza": ident[4:]} if ident[4:] in piezas else None
    return almacen.obtener(ident)
