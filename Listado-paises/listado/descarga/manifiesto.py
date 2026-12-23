"""El SHA-256 de cada fuente bajada y su comparación con datos/estaticos/fuentes.sha256."""
import hashlib

from listado.comun import escribir_texto
from listado.descarga.catalogo import SIN_HASH
from listado.rutas import RUTAS

MANIFIESTO = RUTAS.fuentes_sha256


def sha256(ruta):
    return hashlib.sha256(ruta.read_bytes()).hexdigest()


def sumas_de(destino):
    """ruta relativa -> SHA-256 de cada archivo bajado a `destino`, menos los de SIN_HASH."""
    archivos = sorted(p for p in destino.rglob("*") if p.is_file() and p.relative_to(destino).as_posix() not in SIN_HASH)
    return {p.relative_to(destino).as_posix(): sha256(p) for p in archivos}


def sin_sobrantes(sumas, bajadas):
    """Falla si en la carpeta hay archivos que no se acaban de bajar: un treebank que quedó de otra versión de
    UD se sumaría a las palabras de su lengua sin avisar, y --escribir-manifiesto lo daría por bueno."""
    sobran = sorted(set(sumas) - set(bajadas))
    if sobran:
        raise SystemExit(f"{len(sobran)} archivos de más en la carpeta: {', '.join(sobran[:10])}. "
                         "Usa una carpeta --destino vacía")


def escribir(sumas):
    escribir_texto(MANIFIESTO, "".join(f"{suma}  {ruta}\n" for ruta, suma in sorted(sumas.items())))
    print(f"{MANIFIESTO.name}: {len(sumas)} archivos")


def comprobar(sumas):
    """Falla si alguna fuente bajada no coincide con el manifiesto o falta, o si se bajó una que no está en él."""
    esperadas = dict(reversed(linea.split("  ", 1)) for linea in MANIFIESTO.read_text(encoding="utf-8").splitlines())
    distintas = sorted(r for r, s in esperadas.items() if sumas.get(r) != s)
    if distintas:
        raise SystemExit(f"{len(distintas)} archivos no coinciden con {MANIFIESTO.name}: {', '.join(distintas[:10])}")
    nuevas = sorted(set(sumas) - set(esperadas))
    if nuevas:
        raise SystemExit(f"{len(nuevas)} archivos que no están en {MANIFIESTO.name}: {', '.join(nuevas[:10])}. "
                         "Si se agregó una fuente, rehazlo con --escribir-manifiesto")
    print(f"{len(esperadas)} archivos verificados contra {MANIFIESTO.name}")
