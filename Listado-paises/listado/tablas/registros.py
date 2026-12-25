"""De los CSV a las filas de cada tabla: genealogía, POS, priorizacion.csv y los registros de la vista."""
from listado.niveles import lenguas_de
from listado.sugerencias.desvios import desvios_por_pais
from listado.tablas.columnas import NUMERICAS_PAISES, UMBRAL_GENEALOGIA, UMBRAL_POS
from listado.tablas.escenarios import ESCENARIOS_GEN, ESCENARIOS_POS
from listado.tablas.formato import celda, clave_nombre, numero, si_no

# Claves de los registros que la página no lee: no se incrustan en vista.html. La prioridad y la exclusión
# (pg, xg, pp, xp) le llegan por escenario, en eg y ep.
CLAVES_SIN_USO_EN_LA_VISTA = {"pib", "ppa", "pg", "xg", "pp", "xp"}

# Columnas de datos de tabla_genealogia.md, en el orden de sus encabezados (textos.py).
DATOS_DE_GENEALOGIA = ("poblacion_millones", "poblacion_historica_acumulada", "idh", "pib_per_capita_usd",
                       "pib_per_capita_ppa_usd", "usuarios_internet", "emigrantes_pct", "libertad_fh",
                       "democracia_eiu", "corrupcion_cpi")


class Pais:
    """Un país con sus índices, sus prioridades y si está excluido, según la regla vigente.

    La regla vigente es ESCENARIOS_GEN[0] y ESCENARIOS_POS[0]: puntaje y exclusión salen de ahí, no de
    una copia aparte, para que no puedan desincronizarse (escenarios.md los etiqueta «Vigente»).
    """

    def __init__(self, f, p, local):
        self.f, self.p, self.local = f, p, local
        self.ig, self.io = int(f["indice_genealogia"]), int(f["indice_operabilidad"])
        self.il, self.ip, self.ipl = int(p["indice_lectura"]), int(p["indice_pos"]), int(p["indice_pos_local"])
        self.indices = {"ig": self.ig, "io": self.io, "il": self.il, "ip": self.ip, "ipl": self.ipl}
        self.prioridad_gen, self.excluido_gen = ESCENARIOS_GEN[0].evaluar(self.indices)
        self.prioridad_pos, self.excluido_pos = ESCENARIOS_POS[0].evaluar(self.indices)


def ordenadas(filas):
    """Las celdas de cada fila (lo último de cada una), de mayor a menor prioridad y con los excluidos al final."""
    return [celdas for *_, celdas in sorted(filas, key=lambda fila: fila[:3])]


def fila_genealogia(c):
    f = c.f
    return (c.excluido_gen, -c.prioridad_gen, clave_nombre(f["pais"]), [
        f["pais"], f["tipo"], f["region"], *(celda(f[columna]) for columna in DATOS_DE_GENEALOGIA),
        str(c.ig), str(c.io), str(c.prioridad_gen), si_no(c.excluido_gen), f["comentarios"]])


def fila_pos(c):
    f, p, local = c.f, c.p, c.local
    return (c.excluido_pos, -c.prioridad_pos, clave_nombre(f["pais"]), [
        f["pais"], p["idioma_principal"], f["tipo"],
        celda(f["alfabetizacion_adultos"]), celda(f["usuarios_internet"]), str(c.il), str(c.ip), str(c.ipl),
        f"{int(local['palabras_anotadas']):,}".replace(",", " "), celda(local["paginas_web_pct"]),
        str(c.prioridad_pos), si_no(c.excluido_pos), p["comentarios_pos"]])


def registro_de_la_vista(c, banda):
    f, p, local = c.f, c.p, c.local
    minimo, maximo = banda.get(f["codigo"], (None, None))
    return {
        "c": f["codigo"], "n": f["pais"], "t": f["tipo"], "r": f["region"],
        **{clave: numero(f[columna]) for columna, clave in NUMERICAS_PAISES.items()},
        "fh": f["libertad_fh"], "nmin": minimo, "nmax": maximo,
        "ig": c.ig, "io": c.io, "pg": c.prioridad_gen, "xg": c.excluido_gen, "cg": f["comentarios"],
        "lenguas": p["idioma_principal"], "local": local["lengua"], "il": c.il, "ip": c.ip, "ipl": c.ipl,
        "pal": int(local["palabras_anotadas"]), "web": numero(local["paginas_web_pct"]),
        "pp": c.prioridad_pos, "xp": c.excluido_pos, "cp": p["comentarios_pos"]}


def registros_de_la_vista(registros):
    """Los registros con el puntaje y la exclusión de cada escenario, y los índices que se apartan de los datos."""
    marcas = desvios_por_pais(registros)
    return [{**{k: v for k, v in d.items() if k not in CLAVES_SIN_USO_EN_LA_VISTA},
             "eg": [e.evaluar(d) for e in ESCENARIOS_GEN], "ep": [e.evaluar(d) for e in ESCENARIOS_POS],
             "sg": marcas.get(d["c"], {})} for d in registros]


def fila_priorizacion(c):
    f, local = c.f, c.local
    return {
        "codigo": f["codigo"], "pais": f["pais"], "tipo": f["tipo"], "region": f["region"],
        "indice_genealogia": c.ig, "indice_operabilidad": c.io, "prioridad_genealogia": c.prioridad_gen,
        "excluido_genealogia": si_no(c.excluido_gen, sin_acento=True),
        "motivo_exclusion_genealogia":
            f"IO {c.io} (se excluye con IO <= {UMBRAL_GENEALOGIA}): {f['comentarios']}" if c.excluido_gen else "",
        "indice_lectura": c.il, "indice_pos_local": c.ipl, "prioridad_pos": c.prioridad_pos,
        "excluido_pos": si_no(c.excluido_pos, sin_acento=True),
        "motivo_exclusion_pos":
            f"IP local {c.ipl} (se excluye con IP local <= {UMBRAL_POS}) e IO {c.io} (<= {UMBRAL_GENEALOGIA}): "
            f"la lengua local ({local['lengua']}) no tiene palabras anotadas en Universal Dependencies "
            "ni en MasakhaPOS, y el país es inviable para operar" if c.excluido_pos else ""}


def paises_con_indices(paises, pos_por_codigo, lenguas):
    """Un Pais por fila de paises.csv, en su orden, con su fila de paises_pos.csv y su lengua local."""
    pares = [(f, pos_por_codigo[f["codigo"]]) for f in paises]
    return [Pais(f, p, lenguas[lenguas_de(p)[0]]) for f, p in pares]
