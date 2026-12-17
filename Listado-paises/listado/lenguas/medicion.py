"""De los recursos de cada lengua, su nivel (1 a 5) y los IP de cada país."""
import re

from listado.niveles import nivel_por_palabras, prefijo_ip

PREFIJO = re.compile(r"^IP por .*? \(mejor recurso listado\)\.\s*")


def medir_lenguas(lenguas, ud, masakha, web):
    """Escribe en cada fila de niveles_lenguas.csv sus palabras, treebanks, texto web y nivel.

    Devuelve lengua -> nivel. `ud` es código -> [palabras, treebanks]; `masakha`, código -> palabras;
    `web`, código -> porcentaje de páginas.
    """
    niveles = {}
    for fila in lenguas:
        codigos = fila["codigos"].split()
        palabras = sum(ud.get(c, [0, 0])[0] + masakha.get(c, 0) for c in codigos)
        fila["palabras_anotadas"] = str(palabras)
        fila["treebanks_ud"] = str(sum(ud.get(c, [0, 0])[1] for c in codigos))
        presentes = [web[c] for c in codigos if c in web]
        fila["paginas_web_pct"] = f"{sum(presentes):.4f}" if presentes else ""
        fila["nivel"] = str(nivel_por_palabras(palabras))
        niveles[fila["lengua"]] = int(fila["nivel"])
    return niveles


def poner_ip(paises, niveles):
    """Escribe en cada país su IP (el nivel más alto de sus lenguas), su IP local y el prefijo del comentario."""
    for fila in paises:
        lenguas_pais = [l.strip() for l in fila["idioma_principal"].split(";")]
        sin_nivel = [l for l in lenguas_pais if l not in niveles]
        if sin_nivel:
            raise SystemExit(f"paises_pos.csv ({fila['codigo']}): lenguas que no están en "
                             f"niveles_lenguas.csv: {sin_nivel}")
        fila["indice_pos"] = str(max(niveles[l] for l in lenguas_pais))
        fila["indice_pos_local"] = str(niveles[lenguas_pais[0]])
        resto = PREFIJO.sub("", fila["comentarios_pos"])
        fila["comentarios_pos"] = (prefijo_ip(lenguas_pais, niveles) + " " + resto).strip()
