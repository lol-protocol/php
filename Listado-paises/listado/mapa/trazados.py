"""De los rasgos de Natural Earth a las filas de mapa_paises.csv: codigo, trazado SVG, x, y."""
from listado.mapa.geometria import TOLERANCIA, area, centro, simplificar
from listado.mapa.proyeccion import proyectar

# Natural Earth separa estas zonas; en la tabla son parte del país.
UNIR = {"Somaliland": "SO", "N. Cyprus": "CY"}
OMITIR = {"AQ", "Siachen Glacier"}
# Sin polígono propio en Natural Earth (Reunión va dentro de Francia): latitud y longitud de Gapminder.
PUNTOS = {"GI": (36.14474, -5.35257), "RE": (-20.88231, 55.4504)}


def anillos_por_pais(datos, nuestros):
    """codigo -> lista de anillos proyectados; los territorios que no están en la tabla van bajo ""."""
    anillos = {}
    for rasgo in datos["features"]:
        props, geom = rasgo["properties"], rasgo["geometry"]
        codigo = UNIR.get(props["NAME"], props["ISO_A2_EH"])
        if codigo in OMITIR or props["NAME"] in OMITIR:
            continue
        poligonos = geom["coordinates"] if geom["type"] == "MultiPolygon" else [geom["coordinates"]]
        for poligono in poligonos:
            for anillo in poligono:
                anillos.setdefault(codigo if codigo in nuestros else "", []).append(
                    [proyectar(lon, lat) for lon, lat in anillo])
    return anillos


def trazado(lista, mayor):
    """El trazado SVG de los anillos de un país: simplificados, sin las islas más chicas que un punto."""
    partes = []
    for anillo in lista:
        simple = simplificar(anillo[:-1], TOLERANCIA)
        if len(simple) >= 3 and (area(simple) >= 0.2 or anillo is mayor):
            partes.append("M" + " ".join(f"{x:.1f},{y:.1f}" for x, y in simple) + "Z")
    return "".join(partes)


def filas_del_mapa(anillos):
    """Una fila por país: [codigo, trazado, x, y] del centro de su anillo más grande, y los PUNTOS."""
    filas = []
    for codigo, lista in sorted(anillos.items()):
        mayor = max(lista, key=area)
        x, y = centro(mayor)
        filas.append([codigo, trazado(lista, mayor), f"{x:.1f}", f"{y:.1f}"])
    for codigo, (lat, lon) in PUNTOS.items():
        x, y = proyectar(lon, lat)
        filas.append([codigo, "", f"{x:.1f}", f"{y:.1f}"])
    return filas
