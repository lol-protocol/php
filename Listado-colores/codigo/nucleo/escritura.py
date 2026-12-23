"""Escribir los archivos generados, o comprobar que los del disco están al día."""
from md import exportables, relativa


def comprobar_o_escribir(base, archivos, comprobar, sobrantes=()):
    """Compara contra el disco o escribe los archivos generados (ruta, contenido) de este script.

    Con comprobar=True no escribe nada: devuelve los nombres (relativos a `base`) que no coinciden
    con lo que hay en disco o que faltan, más los de `sobrantes` con el sufijo " (sobra)"; vacía si
    todo está al día. Con comprobar=False escribe cada archivo (creando sus carpetas) y borra los
    sobrantes, y devuelve [].
    """
    archivos = list(archivos)
    if comprobar:
        desfasados = [relativa(ruta, base) for ruta, contenido in archivos
                      if not ruta.exists() or ruta.read_text(encoding="utf-8") != contenido]
        desfasados += [f"{relativa(ruta, base)} (sobra)" for ruta in sobrantes]
        return desfasados
    for ruta, contenido in archivos:
        ruta.parent.mkdir(parents=True, exist_ok=True)
        ruta.write_text(contenido, encoding="utf-8")
    for ruta in sobrantes:
        ruta.unlink()
    return []


__all__ = exportables(globals(), __name__)  # lo definido aquí, no lo importado
