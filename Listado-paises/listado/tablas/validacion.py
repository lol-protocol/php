"""Validar paises.csv, paises_pos.csv y niveles_lenguas.csv: cada error, con su archivo y su línea."""
import re
import sys
from collections import Counter

from listado.niveles import TOPE_IO_INTERNET, nivel_por_palabras, tope_il
from listado.tablas.columnas import ESCALA, ESCALAS_PAISES, LIBERTADES, NUMERICAS_PAISES, RANGOS, REGIONES, TIPOS
from listado.tablas.exportes import ENTEROS
from listado.tablas.formato import numero
from listado.tablas.validacion_fila import RE_NUMERO, donde, error_de_columnas, errores_de_fila
from listado.tablas.validacion_pos import errores_de_pos

RE_CANTIDAD = re.compile(r"[0-9]+")
RE_CODIGOS = re.compile(r"[a-z]{3}( [a-z]{3})*")  # «zho cmn»: las tres letras de ISO 639-3


def repetidos(valores):
    return sorted(v for v, n in Counter(valores).items() if n > 1)


def errores_de_paises(paises):
    errores = [f"paises.csv: país repetido «{pais}»" for pais in repetidos(f["pais"] for _, f in paises)]
    for linea, f in paises:
        errores += errores_de_fila("paises.csv", linea, f, ESCALAS_PAISES, NUMERICAS_PAISES)
        aqui = donde("paises.csv", linea, f)
        for campo, validos in (("tipo", TIPOS), ("region", REGIONES), ("libertad_fh", LIBERTADES)):
            if f.get(campo) not in validos:
                errores.append(f"{aqui}: {campo} '{f.get(campo)}' no es un valor válido")
        pais = f.get("pais") or ""
        if not pais or pais != pais.strip():
            errores.append(f"{aqui}: pais '{pais}' está vacío o tiene espacios de más")
        for campo in NUMERICAS_PAISES:
            valor = numero(f.get(campo))
            if campo in ENTEROS and valor is not None and valor % 1:  # el exporte lo recortaría sin avisar
                errores.append(f"{aqui}: {campo} debe ser un entero: {f[campo]}")
        for campo, (minimo, maximo) in RANGOS.items():
            valor = numero(f.get(campo))  # None si no es un número: eso ya lo informa errores_de_fila
            if valor is not None and not minimo <= valor <= maximo:
                errores.append(f"{aqui}: {campo} fuera de {minimo}–{maximo}: {f[campo]}")
    return errores


def errores_de_lenguas(lenguas):
    errores = [f"niveles_lenguas.csv: lengua repetida «{lengua}»" for lengua in repetidos(f["lengua"] for _, f in lenguas)]
    for linea, f in lenguas:
        lengua, mal_formada = f["lengua"], error_de_columnas("niveles_lenguas.csv", linea, f)
        if mal_formada:
            errores.append(mal_formada)
            continue
        aqui, web = f"niveles_lenguas.csv ({lengua})", f["paginas_web_pct"] or "0"
        if not (RE_CANTIDAD.fullmatch(f["palabras_anotadas"]) and RE_CANTIDAD.fullmatch(f["treebanks_ud"])
                and RE_NUMERO.fullmatch(web) and float(web) >= 0):
            errores.append(f"{aqui}: columnas numéricas no válidas")
            continue
        if float(web) > 100:
            errores.append(f"{aqui}: paginas_web_pct fuera de 0–100: {web}")
        if not RE_CODIGOS.fullmatch(f["codigos"]):
            errores.append(f"{aqui}: codigos '{f['codigos']}' debe ser uno o más ISO 639-3 separados por un espacio")
        palabras = int(f["palabras_anotadas"])
        if f["nivel"] != str(nivel_por_palabras(palabras)):
            errores.append(f"{aqui}: nivel {f['nivel']} debería ser "
                           f"{nivel_por_palabras(palabras)} ({palabras} palabras anotadas)")
    return errores


def supera(indice, tope):
    """True si el índice es válido y pasa del tope; uno no válido ya lo informa errores_de_fila."""
    return indice in ESCALA and int(indice) > tope


def errores_entre_archivos(paises, pos):
    """Códigos repetidos, topes de IL y de IO por los datos, y que los dos archivos tengan los mismos países."""
    errores = []
    codigos_paises = [f["codigo"] for _, f in paises]
    codigos_pos = [f["codigo"] for _, f in pos]
    for nombre, codigos in (("paises.csv", codigos_paises), ("paises_pos.csv", codigos_pos)):
        if repetidos(codigos):
            errores.append(f"{nombre}: códigos repetidos {repetidos(codigos)}")
    alfabetizacion = {f["codigo"]: numero(f.get("alfabetizacion_adultos")) for _, f in paises}
    for linea, f in pos:
        dato = alfabetizacion.get(f["codigo"])
        if dato is not None and supera(f["indice_lectura"], tope_il(dato)):
            errores.append(f"{donde('paises_pos.csv', linea, f)}: IL {f['indice_lectura']} supera "
                           f"el tope {tope_il(dato)} de una alfabetización del {dato} %")
    minimo_internet, tope_io = TOPE_IO_INTERNET
    for linea, f in paises:
        internet = numero(f.get("usuarios_internet"))
        if internet is not None and internet < minimo_internet and supera(f["indice_operabilidad"], tope_io):
            errores.append(f"{donde('paises.csv', linea, f)}: IO {f['indice_operabilidad']} supera "
                           f"el tope {tope_io} de un {internet} % de usuarios de internet")
    faltan = set(codigos_paises) ^ set(codigos_pos)
    if faltan:
        errores.append(f"los dos archivos no tienen los mismos códigos; diferencia: {sorted(faltan)}")
    return errores


def validar(paises, pos, lenguas):
    """Se detiene con todos los errores juntos; si no hay, devuelve lengua -> nivel. Los tres son lo que da
    leer(): pares (línea, fila)."""
    niveles = {f["lengua"]: int(f["nivel"]) for _, f in lenguas if f["nivel"] in ESCALA}
    errores = (errores_de_paises(paises) + errores_de_lenguas(lenguas) + errores_de_pos(pos, niveles)
               + errores_entre_archivos(paises, pos))
    if errores:
        sys.exit("Errores en los CSV:\n  " + "\n  ".join(errores))
    return niveles
