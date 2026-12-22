"""Los juegos de letras de chino, japonés y coreano que se guardan en los paquetes de `paquete-cjk.py`."""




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
