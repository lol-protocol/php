"""Auxiliares de las fichas."""
import zodiaco
from generar_constantes import ANIOS_FICHA, SISTEMAS_LOCALES
from generar_exportar import publicos


def _dia(par):
    mes, dia = par
    return f"{dia:02d}/{mes:02d}"


def _fechas(desde, hasta):
    return f"{_dia(desde)} – {_dia(hasta)}"


def _rango(signo, sistema):
    return _fechas(signo[sistema]["desde"], signo[sistema]["hasta"])


def rasgos(signo, terminos, codigo):
    """Línea de rasgos de un signo en un idioma, separada por «·»."""
    t = lambda clave: terminos[clave][codigo]  # noqa: E731
    if signo["tipo"] == "occidental":
        if codigo in SISTEMAS_LOCALES:
            nombres = SISTEMAS_LOCALES[codigo]
            fechas = f"{nombres['tropical']} {_rango(signo, 'tropical')} · {nombres['sideral']} {_rango(signo, 'sideral')}"
        else:
            fechas = _rango(signo, "tropical")
        return f"{fechas} · {t(signo['elemento'])} · {t(signo['modalidad'])}"
    rama = signo["rama"]
    return f"{rama['hanzi']} {rama['pinyin']} · {t(signo['elemento'])} · {t(signo['polaridad'])}"


def anios(signo, datos, codigo):
    """Años del animal con el elemento de cada año, por ejemplo «1924 Madera · 1936 Fuego · …»."""
    lista = zodiaco.anios_del_animal(signo["id"], *ANIOS_FICHA, datos=datos)
    terminos = datos["terminos"]
    return " · ".join(
        f"{a} {terminos[zodiaco._animal_chino(a, datos)['elemento_del_anio']][codigo]}" for a in lista  # solo lee: sin copiar
    )


def decanatos(signo, datos, codigo):
    """Los tres decanatos de un signo con su regente, por ejemplo «Decanatos: 21/03 – 30/03 Marte · …»."""
    terminos = datos["terminos"]
    tramos = zodiaco.tramos_de_decanatos(signo)
    regentes = zodiaco.regentes_de_decanatos(signo["id"], datos)
    partes = [f"{_fechas(*tramo)} {terminos[r][codigo]}" for tramo, r in zip(tramos, regentes)]
    return f"{terminos['decanatos'][codigo]}: " + " · ".join(partes)


def _fila(*celdas):
    return "| " + " | ".join(str(c).replace("|", "\\|") for c in celdas) + " |"


def texto_de_revision(estado):
    if estado["estado"] == "revisado":
        return f"Traducción revisada por {estado['por']} el {estado['fecha']}."
    return "Traducción sin revisar por una persona nativa."


__all__ = publicos(globals())
