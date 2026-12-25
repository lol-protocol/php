"""Validar paises_pos.csv contra los niveles de las lenguas."""
from listado.niveles import ip_del_pais, lenguas_de, lenguas_sin_nivel, prefijo_ip
from listado.tablas.columnas import ESCALA, ESCALAS_POS
from listado.tablas.validacion_fila import donde, error_de_columnas, errores_de_fila


def errores_de_lenguas_del_pais(f, niveles):
    """Los de una fila con todas sus columnas, sin decir dónde: sus lenguas, sus dos IP y el comienzo del comentario."""
    lenguas, errores = lenguas_de(f), []
    if len(set(lenguas)) != len(lenguas):
        errores.append(f"una lengua está repetida en idioma_principal: {f['idioma_principal']}")
    sin_nivel = lenguas_sin_nivel(lenguas, niveles)
    if sin_nivel:
        return [*errores, f"lenguas sin nivel en niveles_lenguas.csv: {sin_nivel}"]
    for campo, etiqueta, esperado, origen in zip(("indice_pos", "indice_pos_local"), ("IP", "IP local"),
                                                 ip_del_pais(lenguas, niveles),
                                                 ("máximo de sus lenguas", f"nivel de «{lenguas[0]}»")):
        if f[campo] in ESCALA and int(f[campo]) != esperado:
            errores.append(f"{etiqueta} {f[campo]} debería ser {esperado} ({origen})")
    prefijo, comentario = prefijo_ip(lenguas, niveles), f["comentarios_pos"]
    if prefijo and not comentario.startswith(prefijo):
        errores.append(f"el comentario debe empezar por «{prefijo}»")
    elif not prefijo and comentario.startswith("IP por"):
        errores.append("el comentario no debe empezar por «IP por»: el IP sale de la lengua local")
    return errores


def errores_de_pos(pos, niveles):
    """Los de paises_pos.csv: IP es el máximo de las lenguas, IP local el de la primera, y el comentario
    empieza por «IP por…» solo si la mejor lengua supera a la local."""
    errores = []
    for linea, f in pos:
        errores += errores_de_fila("paises_pos.csv", linea, f, ESCALAS_POS, [])
        if not error_de_columnas("paises_pos.csv", linea, f):  # si no, ya está anotado y le faltan columnas
            errores += [f"{donde('paises_pos.csv', linea, f)}: {e}" for e in errores_de_lenguas_del_pais(f, niveles)]
    return errores
