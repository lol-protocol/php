"""Poner un dato en una columna de paises.csv y anotar su año y su fuente."""
from listado.comun import ANIO_PIB_NOMINAL, ANIO_PIB_NOMINAL_MINIMO


def en_anio(serie, anio):
    """(año, valor) de ese año de la serie, o None si no lo tiene."""
    return (anio, serie[anio]) if anio in serie else None


def poner_dato(fila, columna, dato, formato, fuente, faltan, detalle):
    """Escribe en fila[columna] el dato (año, valor) con `formato` y anota su año y su fuente en detalle.

    Sin dato (None), deja la celda vacía y anota el país en la lista `faltan`. Es lo que hacía a
    mano, columna por columna, preparar_datos.main.
    """
    if dato is None:
        fila[columna] = ""
        faltan.append(fila["codigo"])
        return
    fila[columna] = formato(dato[1])
    detalle.append((fila["codigo"], columna, dato[0], fuente))


def ultimo_dato(serie, minimo):
    """(año, valor) del último año de la serie si es desde minimo; si no, None."""
    if not serie or max(serie) < minimo:
        return None
    return max(serie), serie[max(serie)]


def pib_nominal(serie):
    """(año, PIB per cápita) del último año del rango con dato, o None."""
    for anio in range(ANIO_PIB_NOMINAL, ANIO_PIB_NOMINAL_MINIMO - 1, -1):
        if anio in serie:
            return anio, serie[anio]
    return None


def formato_millones(personas):
    """Millones con un decimal desde 10, dos desde 1 y tres por debajo: 1450.9, 67.5, 4.00, 0.185, 0.034.

    La vista usa los mismos (decimalesPob en plantillas/comportamiento.js).

    Por debajo de un millón van tres decimales (con dos, 185 482 personas salían como 0,19: un 2 % de
    error); con un decimal o dos por encima, el error no pasa de un 0,5 %.
    """
    m = personas / 1e6
    return f"{m:.1f}" if m >= 10 else f"{m:.2f}" if m >= 1 else f"{m:.3f}"

