"""Mensajes de error de los validadores: el mismo prefijo, el mismo aviso de repetidos y de orden en todas las tablas.

Antes cada validador armaba a mano `f"archivo.csv línea {n}: ..."` (unas 90 veces) y repetía la comprobación de duplicados
y de orden con pequeñas variantes de redacción. Aquí se escribe una vez; los validadores solo dicen qué falló.
"""


def ejemplos(items, maximo=5):
    """Los primeros `maximo` elementos como «a, b, c»; un elemento que es una tupla sale como «a/b»."""
    return ", ".join("/".join(i) if isinstance(i, tuple) else str(i) for i in items[:maximo])


class Avisos:
    """Agrega a `errores` los mensajes de un CSV: `archivo línea N: …` si es de una fila, `archivo: …` si es de toda la tabla."""

    def __init__(self, archivo, errores):
        self.archivo = archivo
        self.errores = errores

    def general(self, texto):
        self.errores.append(f"{self.archivo}: {texto}")

    def linea(self, n, texto):
        self.errores.append(f"{self.archivo} línea {n}: {texto}")

    def repetido(self, vistos, clave, n, texto):
        """Avisa en la línea `n` si `clave` ya estaba en `vistos`, y la agrega."""
        if clave in vistos:
            self.linea(n, texto)
        vistos.add(clave)

    def orden(self, claves, criterio):
        """Avisa si `claves` (una por fila) no está ya ordenada; `criterio` dice por qué se ordena."""
        if claves != sorted(claves):
            self.general(f"las filas deben ir ordenadas por {criterio}")

    def faltan(self, faltan, cosas):
        """Avisa de lo que falta (una lista no vacía de tuplas o textos), con unos ejemplos."""
        if faltan:
            self.general(f"faltan {len(faltan)} {cosas} (por ejemplo {ejemplos(faltan)})")
