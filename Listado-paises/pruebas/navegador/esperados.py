"""Lo que vista.html debería mostrar, calculado desde los CSV del proyecto."""
import unicodedata

from listado.comun import filas_csv
from listado.niveles import lenguas_de
from listado.rutas import RUTAS
from listado.sugerencias.desvios import desvios_por_pais
from listado.tablas.escenarios import ESCENARIOS_GEN, ESCENARIOS_POS


def plano(texto):
    return "".join(c for c in unicodedata.normalize("NFD", texto) if not unicodedata.combining(c)).lower()


def esperados():
    """Lo que la página debería mostrar, calculado desde los CSV."""
    paises = {f["codigo"]: f for f in filas_csv(RUTAS.paises)}
    pos = {f["codigo"]: f for f in filas_csv(RUTAS.paises_pos)}
    niveles = {f["lengua"]: f for f in filas_csv(RUTAS.niveles_lenguas)}
    registros = []
    for c, f in paises.items():
        p = pos[c]
        local = lenguas_de(p)[0]
        registros.append({
            "c": c, "n": f["pais"], "r": f["region"], "ig": int(f["indice_genealogia"]),
            "io": int(f["indice_operabilidad"]), "il": int(p["indice_lectura"]), "ip": int(p["indice_pos"]),
            "ipl": int(p["indice_pos_local"]), "local": local, "palabras": niveles[local]["palabras_anotadas"],
            **{k: float(f[col]) if f[col] else None for k, col in (
                ("emi", "emigrantes_pct"), ("idh", "idh"), ("net", "usuarios_internet"),
                ("alf", "alfabetizacion_adultos"), ("cpi", "corrupcion_cpi"), ("eiu", "democracia_eiu"))},
            "fh": f["libertad_fh"], "cg": f["comentarios"], "cp": p["comentarios_pos"],
        })
    marcas = desvios_por_pais(registros)
    return {
        "total": len(registros),
        "poblacion": {c: f["poblacion_millones"] for c, f in paises.items()},
        "regiones": sorted({d["r"] for d in registros}),
        "excluidos_gen": [sum(1 for d in registros if x(d)) for _, _, x in ESCENARIOS_GEN],
        "excluidos_pos": [sum(1 for d in registros if x(d)) for _, _, x in ESCENARIOS_POS],
        "desvios_gen": sum(1 for m in marcas.values() if "ig" in m or "io" in m),
        "desvios_pos": sum(1 for m in marcas.values() if "il" in m),
        "en_mapa": sum(1 for f in filas_csv(RUTAS.mapa) if f["codigo"]),
    }
