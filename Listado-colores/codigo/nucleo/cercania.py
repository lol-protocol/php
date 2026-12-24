"""El color CSS más cercano de cada nombre de nombres-completos.csv (CIEDE2000, ver colorimetria.py) y el texto de ese CSV.
"""
import bisect
import csv
import io
import math

import colorimetria
from constantes import BANDAS_CERCANIA, COLUMNAS_COMPLETA
from md import exportables


def cercania_de(delta, mismo_hex):
    if mismo_hex:
        return "exacto"
    for banda, tope in BANDAS_CERCANIA:
        if delta <= tope:
            return banda
    return "baja"


# Tres cotas para no calcular la distancia a los colores CSS que ya no pueden ganar. CIEDE2000 al cuadrado es
# (ΔL/S_L)² + x² + y² + R_T·x·y, con x = ΔC'/S_C e y = ΔH'/S_H.
# - S_L = 1 + 0,015 (L̄-50)² / raíz(20 + (L̄-50)²) vale a lo sumo 1,7471 para L entre 0 y 100.
# - x² + y² + R_T·x·y >= (1 - |R_T|/2)(x² + y²), y |R_T| <= 2·sen 60°. Si los dos colores tienen b >= 0, su tono medio está
#   entre 0° y 180°, lejos de los 275° donde actúa la rotación, y |R_T|/2 no pasa de 0,000001.
# - S_H <= S_C = 1 + 0,045 C̄', con C̄' <= 1,5 C̄ (la corrección G solo estira el eje a hasta 1,5 veces, y nunca lo encoge),
#   así que x² + y² >= (Δa² + Δb²) / S_C², con S_C <= 1 + 0,03375 (C1 + C2).
COTA_SL = 1.75
COTA_ROTACION = 1 - math.sqrt(3) / 2
COTA_SIN_ROTACION = 0.999
COTA_SC = 0.03375


def color_css_mas_cercano(lab, referencias, luminosidades):
    """(distancia redondeada a 9 decimales, nombre, hex) del color CSS más cercano a `lab`.

    `referencias` va ordenada por luminosidad: [(nombre, hex, lab, croma)], y `luminosidades` son sus L. Se recorre desde la
    luminosidad más parecida, se saltan los colores cuya cota ya supera la mejor distancia y se para cuando basta la
    luminosidad para descartar los demás: el resultado es el de calcular las 148, sin ese trabajo.
    """
    l, a, b = lab
    croma = math.hypot(a, b)
    abajo = bisect.bisect_left(luminosidades, l) - 1
    arriba = abajo + 1
    mejor, tope = None, math.inf  # tope: la mejor distancia al cuadrado, con un margen para no descartar un empate
    while abajo >= 0 or arriba < len(referencias):
        if abajo >= 0 and (arriba >= len(referencias) or l - luminosidades[abajo] <= luminosidades[arriba] - l):
            indice = abajo
            abajo -= 1
        else:
            indice = arriba
            arriba += 1
        cota = ((luminosidades[indice] - l) / COTA_SL) ** 2
        if cota > tope:
            break  # esta y todas las demás están más lejos en luminosidad: ninguna puede ganar ni empatar
        nombre, hex_, lab_ref, croma_ref = referencias[indice]
        _, a_ref, b_ref = lab_ref
        rotacion = COTA_SIN_ROTACION if b >= 0 and b_ref >= 0 else COTA_ROTACION
        cota += rotacion * ((a - a_ref) ** 2 + (b - b_ref) ** 2) / (1 + COTA_SC * (croma + croma_ref)) ** 2
        if cota > tope:
            continue
        candidato = (round(colorimetria.ciede2000(lab, lab_ref), 9), nombre, hex_)
        if mejor is None or candidato < mejor:
            mejor = candidato
            tope = (mejor[0] + 1e-6) ** 2
    return mejor


def calcular_cercanias(completa, anotada):
    """Para cada nombre de la lista completa: color CSS más cercano (CIEDE2000), distancia y banda.

    Si dos colores CSS están igual de cerca (por ejemplo gray y grey, que comparten hex), gana el
    primero por orden alfabético. La comparación redondea a 9 decimales para que el desempate no
    dependa del ruido de coma flotante entre plataformas.
    """
    labs = ((f["nombre_ingles"], f["hex"], colorimetria.hex_a_lab(f["hex"])) for f in anotada)
    referencias = sorted(((nombre, hex_, lab, math.hypot(lab[1], lab[2])) for nombre, hex_, lab in labs), key=lambda r: r[2][0])
    luminosidades = [lab[0] for _, _, lab, _ in referencias]
    resultado = []
    for fila in completa:
        distancia, nombre, color = color_css_mas_cercano(colorimetria.hex_a_lab(fila["hex"]), referencias, luminosidades)
        resultado.append((nombre, distancia, cercania_de(distancia, color == fila["hex"])))
    return resultado


def texto_completa(completa, cercanias):
    """El texto de nombres-completos.csv: las columnas de la fuente más las tres calculadas (color CSS más cercano, distancia y banda)."""
    salida = io.StringIO()
    escritor = csv.writer(salida, lineterminator="\n")
    escritor.writerow(COLUMNAS_COMPLETA)
    for fila, (css, distancia, cercania) in zip(completa, cercanias):
        escritor.writerow([fila["nombre_ingles"], fila["hex"], fila["curada"], css, f"{distancia:.2f}", cercania])
    return salida.getvalue()


# Lo que reexporta generar-tabla.py con `import *`: lo definido aquí, no lo importado.
__all__ = exportables(globals(), __name__)  # lo definido aquí, no lo importado
