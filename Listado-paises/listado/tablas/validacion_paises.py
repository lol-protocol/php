"""Validar paises.csv: textos, valores de cada lista cerrada, enteros y rangos."""
from listado.tablas.columnas import ESCALAS_PAISES, LIBERTADES, NUMERICAS_PAISES, RANGOS, REGIONES, TIPOS
from listado.tablas.exportes import ENTEROS
from listado.tablas.formato import numero
from listado.tablas.validacion_fila import donde, error_de_columnas, errores_de_fila, fuera_de_rango, repetidos

VALORES = {"tipo": TIPOS, "region": REGIONES, "libertad_fh": LIBERTADES}
TEXTOS = ("pais", "comentarios")  # no pueden faltar


def errores_de_valores(f):
    """Los de una fila con todas sus columnas, sin decir dónde: listas cerradas, textos, enteros y rangos.
    Un valor que no es un número se salta: ya lo informa errores_de_fila."""
    errores = [f"{campo} '{f[campo]}' no es un valor válido" for campo, validos in VALORES.items()
               if f[campo] not in validos]
    errores += [f"{campo} '{f[campo]}' está vacío o tiene espacios de más" for campo in TEXTOS
                if not f[campo] or f[campo] != f[campo].strip()]
    numeros = {campo: valor for campo in NUMERICAS_PAISES if (valor := numero(f[campo])) is not None}
    # El exporte recortaría los decimales sin avisar.
    errores += [f"{campo} debe ser un entero: {f[campo]}" for campo, valor in numeros.items()
                if campo in ENTEROS and valor % 1]
    errores += [fuera_de_rango(campo, f[campo], *RANGOS[campo]) for campo in RANGOS if campo in numeros]
    return [e for e in errores if e]


def errores_de_paises(paises):
    errores = [f"paises.csv: país repetido «{pais}»" for pais in repetidos(f["pais"] for _, f in paises)]
    for linea, f in paises:
        errores += errores_de_fila("paises.csv", linea, f, ESCALAS_PAISES, NUMERICAS_PAISES)
        if not error_de_columnas("paises.csv", linea, f):  # si no, ya está anotado y le faltan columnas
            errores += [f"{donde('paises.csv', linea, f)}: {e}" for e in errores_de_valores(f)]
    return errores
