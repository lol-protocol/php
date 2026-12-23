"""Validar paises_pos.csv contra los niveles de las lenguas."""
from listado.niveles import prefijo_ip
from listado.tablas.columnas import ESCALA, ESCALAS_POS
from listado.tablas.lectura import error_de_columnas, errores_de


def errores_de_pos(pos, niveles):
    """Los de paises_pos.csv: IP es el máximo de las lenguas, IP local el de la primera, y el comentario
    empieza por «IP por…» solo si la mejor lengua supera a la local."""
    errores = []
    for linea, f in pos:
        errores += errores_de("paises_pos.csv", linea, f, ESCALAS_POS, [])
        if error_de_columnas("paises_pos.csv", linea, f):
            continue  # ya está anotado, y le faltan columnas que se leen abajo
        langs = [l.strip() for l in f["idioma_principal"].split(";")]
        sin_nivel = [l for l in langs if l not in niveles]
        if sin_nivel:
            errores.append(f"paises_pos.csv línea {linea} ({f['codigo']}): "
                           f"lenguas sin nivel en niveles_lenguas.csv: {sin_nivel}")
        elif f["indice_pos"] in ESCALA:
            esperado = max(niveles[l] for l in langs)
            if int(f["indice_pos"]) != esperado:
                errores.append(f"paises_pos.csv línea {linea} ({f['codigo']}): "
                               f"IP {f['indice_pos']} debería ser {esperado} (máximo de sus lenguas)")
            local = niveles[langs[0]]
            if f["indice_pos_local"] in ESCALA and int(f["indice_pos_local"]) != local:
                errores.append(f"paises_pos.csv línea {linea} ({f['codigo']}): IP local "
                               f"{f['indice_pos_local']} debería ser {local} (nivel de «{langs[0]}»)")
            prefijo, comentario = prefijo_ip(langs, niveles), f["comentarios_pos"]
            if prefijo and not comentario.startswith(prefijo):
                errores.append(f"paises_pos.csv línea {linea} ({f['codigo']}): el comentario debe "
                               f"empezar por «{prefijo}»")
            elif not prefijo and comentario.startswith("IP por"):
                errores.append(f"paises_pos.csv línea {linea} ({f['codigo']}): el comentario no debe "
                               "empezar por «IP por»: el IP sale de la lengua local")
    return errores
