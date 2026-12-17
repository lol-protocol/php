#!/usr/bin/env python3
"""Arma los paquetes de contornos de chino, japonés y coreano que el proyecto incluye en `fuentes/cjk/`.

Es una herramienta de desarrollo: solo hay que correrla si cambian las fuentes o los juegos de letras. Los paquetes
dejan que un título en japonés, coreano o chino salga con `--trazos` sin que la persona tenga que traer una fuente
(para otras letras o para otra fuente sigue valiendo `glifos-extra.py`).

Qué letras entran en cada paquete se saca de los códecs de Python, no de una lista escrita a mano:

  ja  hiragana, katakana, la puntuación y los 2965 kanji del nivel 1 de JIS X 0208 (Noto Sans JP). Cubre el japonés
      corriente y buena parte del chino tradicional.
  ko  las 2350 sílabas de hangul de KS X 1001 (Noto Sans KR).
  zh  los hanzi del nivel 1 de GB2312 (3755) que `ja` no trae, o sea sobre todo los simplificados (Noto Sans SC).

Cada letra tiene un solo contorno: una letra que comparten el chino y el japonés sale con la forma japonesa.

    npm pack @fontsource/noto-sans-jp@5.3.2 @fontsource/noto-sans-kr@5.3.2 @fontsource/noto-sans-sc@5.3.2
    # extrae cada .tgz y pasa su carpeta package/files:
    python3 herramientas/paquete-cjk.py ja carpeta/jp/files
    python3 herramientas/paquete-cjk.py ko carpeta/kr/files
    python3 herramientas/paquete-cjk.py zh carpeta/sc/files
    python3 herramientas/paquete-cjk.py ja carpeta/jp/files --comprobar   # falla si no está al día

Las fuentes son de Google (licencia OFL): ver `fuentes/licencias/ORIGEN.md`.
"""

import argparse
import gzip
import json
import sys
from pathlib import Path

from comun import RAIZ, UNIDADES, contorno_svg
from fontTools.ttLib import TTFont

SALIDA = RAIZ / "fuentes" / "cjk"


def _de_codec(codec: str, filas: range, desde: int = 0xA1, hasta: int = 0xFE) -> list[str]:
    """Las letras de un código de dos bytes (EUC-JP, EUC-KR, GB2312) en las filas dadas."""
    letras = []
    for fila in filas:
        for columna in range(desde, hasta + 1):
            try:
                letras.append(bytes([fila, columna]).decode(codec))
            except UnicodeDecodeError:
                pass
    return letras


def juego(nombre: str) -> list[int]:
    """Los códigos de las letras de un paquete."""
    if nombre == "ja":
        # Filas 1 a 8 de JIS X 0208 (símbolos, kana) y 16 a 47 (los 2965 kanji del nivel 1, los de uso corriente).
        letras = _de_codec("euc_jp", range(0xA1, 0xA9)) + _de_codec("euc_jp", range(0xB0, 0xD0))
        letras = [c for c in letras if ord(c) >= 0x3000 or ord(c) in (0xB7, 0xD7, 0xF7)]
    elif nombre == "ko":
        letras = _de_codec("euc_kr", range(0xB0, 0xC9))
    elif nombre == "zh":
        propias = set(juego("ja"))
        return sorted(ord(c) for c in _de_codec("gb2312", range(0xB0, 0xD8)) if ord(c) not in propias)
    else:
        raise SystemExit(f"juego desconocido: {nombre} (ja, ko o zh)")
    return sorted({ord(c) for c in letras})


def contornos(carpeta: Path, codigos: list[int]) -> dict[str, list]:
    """Los contornos de `codigos`, buscados en todos los trozos woff2 de la carpeta (Fontsource corta cada fuente en trozos)."""
    pendientes = set(codigos)
    resultado: dict[str, list] = {}
    for archivo in sorted(carpeta.glob("*-400-normal.woff2")):
        if not pendientes:
            break
        fuente = TTFont(archivo, recalcTimestamp=False)
        cmap = fuente.getBestCmap()
        propias = sorted(pendientes & set(cmap))
        if not propias:
            continue
        glifos = fuente.getGlyphSet()
        escala = UNIDADES / fuente["head"].unitsPerEm
        for codigo in propias:
            nombre = cmap[codigo]
            resultado[str(codigo)] = [round(fuente["hmtx"][nombre][0] * escala), contorno_svg(glifos, nombre, escala)]
        pendientes -= set(propias)
    if pendientes:
        print(f"la fuente no tiene {len(pendientes)} letras: {''.join(chr(c) for c in sorted(pendientes)[:40])}…", file=sys.stderr)
    return resultado


def main() -> int:
    ap = argparse.ArgumentParser(description="Arma un paquete de contornos CJK de fuentes/cjk/.")
    ap.add_argument("juego", choices=["ja", "ko", "zh"])
    ap.add_argument("carpeta", type=Path, help="la carpeta package/files de la fuente de Fontsource")
    ap.add_argument("--comprobar", action="store_true", help="no escribe: sale con 1 si el paquete guardado no coincide")
    args = ap.parse_args()

    resultado = contornos(args.carpeta, juego(args.juego))
    texto = json.dumps(resultado, separators=(",", ":"), ensure_ascii=False)
    destino = SALIDA / f"{args.juego}.json.gz"
    if args.comprobar:
        guardado = gzip.decompress(destino.read_bytes()).decode("utf-8") if destino.exists() else ""
        if guardado != texto:
            print(f"{destino.relative_to(RAIZ)} no está al día: corre herramientas/paquete-cjk.py {args.juego} <carpeta>.", file=sys.stderr)
            return 1
        print(f"{destino.relative_to(RAIZ)} al día.", file=sys.stderr)
        return 0
    SALIDA.mkdir(parents=True, exist_ok=True)
    # mtime=0: el mismo contenido da siempre los mismos bytes.
    destino.write_bytes(gzip.compress(texto.encode("utf-8"), 9, mtime=0))
    print(f"{len(resultado)} letras en {destino.relative_to(RAIZ)} ({destino.stat().st_size} bytes)", file=sys.stderr)
    return 0


if __name__ == "__main__":
    sys.exit(main())
