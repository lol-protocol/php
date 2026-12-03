"""Lo que se comprueba y se informa al final: validación de los archivos, hojas de revisión y resumen."""
from qa import hoja_de_contacto, hoja_de_miniaturas, validar_jpg, validar_svg
from . import ajustes
from .ajustes import DENSIDAD_ALTA

RESUMEN = {}  # recuento de la última ejecución (reutilizadas / rehechas), para los tests


def validar_archivos(lote):
    """Validaciones de los archivos (todos, también los reutilizados: es barato). Devuelve cuántos problemas hay."""
    errores = 0
    for e in lote.generados:
        ruta = lote.rutas[e["id"]]
        for problema in (validar_svg(ruta) if e["formato"] == "svg" else validar_jpg(ruta)):
            errores += 1
            print(f"  ✗ {e['id']}: {problema}")
        if e["formato"] == "jpg":
            for problema in validar_jpg(ajustes.RAIZ / e["archivo_2x"], DENSIDAD_ALTA):
                errores += 1
                print(f"  ✗ {e['id']} (2x): {problema}")
    return errores


def hacer_hojas(lote, rehechos):
    """Hojas de contacto (una por autor) y de miniaturas (una por movimiento): solo si cambió algo. Devuelve cuántas hizo."""
    por_autor = {}
    for e in lote.generados:
        por_autor.setdefault((e["movimiento"], e["autor_id"]), []).append(e)
    hojas_hechas = 0
    for (mov_id, autor_id), grupo in sorted(por_autor.items()):
        hoja = ajustes.CATALOGO / "revision" / f"hoja-{mov_id}-{autor_id}.jpg"
        if hoja.exists() and not any(e["id"] in lote.rehechas for e in grupo):
            continue
        hoja_de_contacto([(f"{e['obra']}  [{e['formato']}]", lote.revisiones[e["id"]]) for e in grupo], hoja)
        hojas_hechas += 1
    for mov_id in sorted(rehechos):
        propias = [e for e in lote.generados if e["movimiento"] == mov_id]
        hoja = ajustes.CATALOGO / "revision" / f"miniaturas-{mov_id}.jpg"
        if hoja.exists() and not any(e["id"] in lote.rehechas for e in propias):
            continue
        hoja_de_miniaturas([(f"{e['autor_id'][:3]}{e['variante']:02d}", lote.miniaturas[e["id"]]) for e in propias], hoja)
        hojas_hechas += 1
    return hojas_hechas


def imprimir_resumen(lote, hojas_hechas, errores, total_manifest):
    generados, rehechas = lote.generados, lote.rehechas
    RESUMEN.clear()
    RESUMEN.update(reutilizadas=len(generados) - len(rehechas), rehechas=len(rehechas), ids_rehechas=list(rehechas),
                   hojas=hojas_hechas)
    calmadas = sum(1 for e in generados if e.get("calma_cielo"))
    print(f"  franja de texto: {len(generados) - len(lote.con_velo) - calmadas} piezas la leen tal cual, "
          f"{calmadas} con el cielo calmado en la franja y {len(lote.con_velo)} con velo")
    for aviso in lote.avisos_texto:
        print(f"  ⚠ {aviso}")
    jpg = sum(1 for e in generados if e["formato"] == "jpg")
    print(f"\nGenerados: {len(generados)} (jpg: {jpg}, svg: {len(generados) - jpg}): "
          f"{len(rehechas)} rehechas, {len(generados) - len(rehechas)} reutilizadas de la caché, {hojas_hechas} hojas. "
          f"Errores de validación: {errores}. Manifest total: {total_manifest}.")
