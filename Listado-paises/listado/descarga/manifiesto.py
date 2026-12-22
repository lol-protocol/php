"""El SHA-256 de cada fuente bajada y su comparación con datos/estaticos/fuentes.sha256."""
import hashlib

from listado.descarga.catalogo import SIN_HASH
from listado.rutas import RUTAS

MANIFIESTO = RUTAS.fuentes_sha256


def sha256(ruta):
    return hashlib.sha256(ruta.read_bytes()).hexdigest()


def sumas_de(destino):
    """ruta relativa -> SHA-256 de cada archivo bajado a `destino`, menos los de SIN_HASH."""
    archivos = sorted(p for p in destino.rglob("*") if p.is_file() and p.relative_to(destino).as_posix() not in SIN_HASH)
    return {p.relative_to(destino).as_posix(): sha256(p) for p in archivos}


def escribir(sumas):
    MANIFIESTO.write_text("".join(f"{suma}  {ruta}\n" for ruta, suma in sorted(sumas.items())), encoding="utf-8")
    print(f"{MANIFIESTO.name}: {len(sumas)} archivos")


def comprobar(sumas):
    """Falla si alguna fuente bajada no coincide con el manifiesto o falta."""
    esperadas = dict(reversed(linea.split("  ", 1)) for linea in MANIFIESTO.read_text(encoding="utf-8").splitlines())
    distintas = sorted(r for r, s in esperadas.items() if sumas.get(r) != s)
    if distintas:
        raise SystemExit(f"{len(distintas)} archivos no coinciden con {MANIFIESTO.name}: {', '.join(distintas[:10])}")
    print(f"{len(esperadas)} archivos verificados contra {MANIFIESTO.name}")
