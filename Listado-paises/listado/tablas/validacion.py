"""Validar paises.csv, paises_pos.csv y niveles_lenguas.csv: cada error, con su archivo y su línea."""
import sys
from collections import Counter

from listado.niveles import TOPE_IO_INTERNET, nivel_por_palabras, tope_il
from listado.tablas.columnas import ESCALA, ESCALAS_PAISES, LIBERTADES, NUMERICAS_PAISES, RANGOS, REGIONES, TIPOS
from listado.tablas.formato import numero
from listado.tablas.validacion_fila import error_de_columnas, errores_de_fila
from listado.tablas.validacion_pos import errores_de_pos


def errores_de_paises(paises):
    errores = []
    for linea, f in paises:
        errores += errores_de_fila("paises.csv", linea, f, ESCALAS_PAISES, NUMERICAS_PAISES)
        if f.get("tipo") not in TIPOS:
            errores.append(f"paises.csv línea {linea} ({f.get('codigo')}): tipo '{f.get('tipo')}' no válido")
        if f.get("region") not in REGIONES:
            errores.append(f"paises.csv línea {linea} ({f.get('codigo')}): región '{f.get('region')}' no válida")
        if f.get("libertad_fh") not in LIBERTADES:
            errores.append(f"paises.csv línea {linea} ({f.get('codigo')}): libertad_fh "
                           f"'{f.get('libertad_fh')}' no válida")
        for campo, (minimo, maximo) in RANGOS.items():
            valor = f.get(campo) or ""
            try:
                fuera = valor and not minimo <= float(valor) <= maximo
            except ValueError:
                fuera = False  # ya lo informa errores_de_fila
            if fuera:
                errores.append(f"paises.csv línea {linea} ({f['codigo']}): {campo} fuera de "
                               f"{minimo}–{maximo}: {valor}")
    return errores


def errores_de_lenguas(lenguas):
    errores = [f"niveles_lenguas.csv: lengua repetida «{lengua}»"
               for lengua, n in Counter(f["lengua"] for _, f in lenguas).items() if n > 1]
    for linea, f in lenguas:
        lengua, mal_formada = f["lengua"], error_de_columnas("niveles_lenguas.csv", linea, f)
        if mal_formada:
            errores.append(mal_formada)
            continue
        try:
            palabras, _ = int(f["palabras_anotadas"]), int(f["treebanks_ud"])
            float(f["paginas_web_pct"] or 0)
        except ValueError:
            errores.append(f"niveles_lenguas.csv ({lengua}): columnas numéricas no válidas")
            continue
        if f["nivel"] != str(nivel_por_palabras(palabras)):
            errores.append(f"niveles_lenguas.csv ({lengua}): nivel {f['nivel']} debería ser "
                           f"{nivel_por_palabras(palabras)} ({palabras} palabras anotadas)")
    return errores


def errores_entre_archivos(paises, pos):
    """Códigos repetidos, topes de IL y de IO por los datos, y que los dos archivos tengan los mismos países."""
    errores = []
    codigos_paises = [f["codigo"] for _, f in paises]
    codigos_pos = [f["codigo"] for _, f in pos]
    for nombre, codigos in (("paises.csv", codigos_paises), ("paises_pos.csv", codigos_pos)):
        repetidos = {c for c, n in Counter(codigos).items() if n > 1}
        if repetidos:
            errores.append(f"{nombre}: códigos repetidos {sorted(repetidos)}")
    alfabetizacion = {f["codigo"]: numero(f.get("alfabetizacion_adultos")) for _, f in paises}
    for linea, f in pos:
        dato = alfabetizacion.get(f["codigo"])
        if dato is not None and f["indice_lectura"] in ESCALA and int(f["indice_lectura"]) > tope_il(dato):
            errores.append(f"paises_pos.csv línea {linea} ({f['codigo']}): IL {f['indice_lectura']} supera "
                           f"el tope {tope_il(dato)} de una alfabetización del {dato} %")
    minimo_internet, tope_io = TOPE_IO_INTERNET
    for linea, f in paises:
        internet = numero(f.get("usuarios_internet"))
        if internet is not None and internet < minimo_internet and f["indice_operabilidad"] in ESCALA \
                and int(f["indice_operabilidad"]) > tope_io:
            errores.append(f"paises.csv línea {linea} ({f['codigo']}): IO {f['indice_operabilidad']} supera "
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
