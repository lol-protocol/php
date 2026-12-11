"""Elegir la semilla de una pieza: que no repita a otra, que se vea su motivo y que quepa el texto."""
import numpy as np

from nucleo import muestreo
import texto as tx
from qa import MIN_PIXELES_MOTIVO, TONOS_TEXTO, UMBRAL_CAMBIO, parecido_a

from .ajustes import MAX_INTENTOS
from .franja_texto import reservar_texto
from .frases import cargar_frases, elegir_frase
from .pieza import construir


SIN_COMPROBAR_VISIBILIDAD = {"ninguno", "luna"}  # sin motivo, o la luna: siempre grande


def elegir_pieza(config, mov, autor, v, animos, previas):
    """Primera semilla (intento 0, 1, 2…) cuya pieza no se parezca a las `previas` y cuyo
    motivo se vea en miniatura. Devuelve (entrada, escena, huella, intento, problema);
    `problema` es None si salió bien."""
    problema = None
    for intento in range(MAX_INTENTOS + 1):
        entrada, esc = construir(config, mov, autor, v, intento, animos)
        h = muestreo.huella(esc).astype(np.float32).astype(float)  # igual que la que guarda la caché
        parecido = parecido_a(h, previas)
        if parecido is not None:
            problema = f"sigue casi idéntico a {parecido[0]}"
            continue
        if entrada["motivo"] not in SIN_COMPROBAR_VISIBILIDAD:
            _, sin = construir(config, mov, autor, v, intento, animos, ocultar_motivo=True)
            px = muestreo.pixeles_de_motivo(esc, sin, UMBRAL_CAMBIO)
            if px < MIN_PIXELES_MOTIVO:
                problema = f"el motivo '{entrada['motivo']}' casi no se ve en miniatura ({px} px)"
                continue
            entrada["pixeles_motivo"] = px
        if esc.franja is None:
            problema = "no queda hueco para la franja de texto"
            continue
        texto, ratio, velo, calma = reservar_texto(esc)  # la calma y el velo forman parte de la pieza
        entrada["franja"] = list(esc.franja)
        entrada["texto_recomendado"], entrada["contraste_texto"], entrada["velo"] = texto, round(ratio, 1), velo
        entrada["calma_cielo"] = calma
        frase = elegir_frase(entrada["id"], mov["id"], cargar_frases())
        if frase:
            # las frases originales del proyecto no llevan firma: solo se dibuja la frase
            bloques, _ = tx.componer(frase["texto"], "" if frase.get("original") else frase["autor"], esc.franja, idioma=frase.get("idioma"))
            esc.texto(bloques, TONOS_TEXTO[texto])
        entrada["frase"] = ({**{k: frase[k] for k in ("texto", "autor", "obra", "idioma")}, "firmada": not frase.get("original")}
                            if frase else None)
        return entrada, esc, h, intento, None
    return entrada, esc, h, intento, problema


def _movimiento_de(nombre_archivo, ids_movimientos):
    """Movimiento al que pertenece un archivo: el id más largo que lo prefija (así
    «realismo» no se come los archivos de «realismo-magico»)."""
    candidatos = [m for m in ids_movimientos if nombre_archivo.startswith(m + "-")]
    return max(candidatos, key=len) if candidatos else None


def _huellas_del_movimiento(huellas, movimiento, ids_movimientos):
    """Las huellas de las piezas de un movimiento. Con _movimiento_de y no con startswith:
    «realismo-» también prefija a «realismo-magico-…», y esas piezas no son sus vecinas."""
    return {k: h for k, h in huellas.items() if _movimiento_de(k, ids_movimientos) == movimiento}
