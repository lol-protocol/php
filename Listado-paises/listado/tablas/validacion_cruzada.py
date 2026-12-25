"""Validar lo que relaciona paises.csv con paises_pos.csv: los mismos países, y los topes de IL y de IO por los datos."""
from listado.niveles import TOPE_IO_INTERNET, tope_il
from listado.tablas.columnas import ESCALA
from listado.tablas.formato import numero
from listado.tablas.validacion_fila import donde, repetidos


def errores_de_tope(nombre, filas, campo, etiqueta, tope_de):
    """Los de las filas cuyo índice pasa de su tope. tope_de(fila) da (tope, por qué), o None si no tiene.
    Un índice no válido se salta: ya lo informa errores_de_fila."""
    errores = []
    for linea, f in filas:
        tope = tope_de(f)
        if tope and f[campo] in ESCALA and int(f[campo]) > tope[0]:
            errores.append(f"{donde(nombre, linea, f)}: {etiqueta} {f[campo]} supera el tope {tope[0]} de {tope[1]}")
    return errores


def tope_por_internet(f):
    internet = numero(f.get("usuarios_internet"))
    minimo, tope = TOPE_IO_INTERNET
    return (tope, f"un {internet} % de usuarios de internet") if internet is not None and internet < minimo else None


def errores_de_codigos(paises, pos):
    codigos = {"paises.csv": [f["codigo"] for _, f in paises], "paises_pos.csv": [f["codigo"] for _, f in pos]}
    errores = [f"{nombre}: códigos repetidos {dos_veces}" for nombre, lista in codigos.items()
               if (dos_veces := repetidos(lista))]
    faltan = set.symmetric_difference(*map(set, codigos.values()))
    if faltan:
        errores.append(f"los dos archivos no tienen los mismos códigos; diferencia: {sorted(faltan, key=str)}")
    return errores


def errores_entre_archivos(paises, pos):
    alfabetizacion = {f["codigo"]: numero(f.get("alfabetizacion_adultos")) for _, f in paises}

    def tope_por_alfabetizacion(f):
        dato = alfabetizacion.get(f["codigo"])
        return (tope_il(dato), f"una alfabetización del {dato} %") if dato is not None else None

    return (errores_de_codigos(paises, pos)
            + errores_de_tope("paises_pos.csv", pos, "indice_lectura", "IL", tope_por_alfabetizacion)
            + errores_de_tope("paises.csv", paises, "indice_operabilidad", "IO", tope_por_internet))
