"""Lo que se escribe al terminar: el manifest y las muestras (datos/generados/) y la limpieza de archivos huérfanos (salida/)."""
import json
import shutil

from nucleo.archivos import escribir_atomico
from nucleo.rutas import cargar_json

from . import ajustes
from .ajustes import VERSION_GENERADOR
from .cache import bloqueo_de_cache
from .seleccion import movimiento_de


def escribir_manifest(generados):
    """El manifest conserva los movimientos que no se regeneraron. Devuelve las entradas escritas."""
    manifiesto = ajustes.GENERADOS / "manifest.json"
    rehechos = {e["movimiento"] for e in generados}
    with bloqueo_de_cache():  # leer y escribir, sin que otro proceso (otro movimiento) lo haga en medio
        previas_manifest = []
        if manifiesto.exists():
            previas_manifest = cargar_json(manifiesto)["entradas"]
        entradas = sorted(
            [e for e in previas_manifest if e["movimiento"] not in rehechos] + generados,
            key=lambda e: e["id"],
        )
        escribir_atomico(manifiesto, json.dumps({"version_generador": VERSION_GENERADOR, "total": len(entradas),
                                                  "entradas": entradas}, ensure_ascii=False, indent=2) + "\n")
    return entradas


def retirar_huerfanos(generados, rehechos, ids_movimientos):
    """Archivos huérfanos (obras quitadas de la taxonomía) de los movimientos regenerados."""
    vigentes = {e["id"] for e in generados}
    for sub in ("svg", "jpg", "jpg2x"):
        for f in sorted((ajustes.SALIDA / sub).glob("*")) if (ajustes.SALIDA / sub).exists() else []:
            if movimiento_de(f.stem, ids_movimientos) in rehechos and f.stem not in vigentes:
                f.unlink()
                print(f"  - huérfano eliminado: {f.relative_to(ajustes.RAIZ)}")


def copiar_muestras(generados, rutas, por_movimiento=3):
    """Copia unas pocas piezas (las primeras del primer autor de cada movimiento) a
    datos/generados/muestras/, que sí se versiona: el catálogo completo va como artefacto de CI."""
    for mov_id in sorted({e["movimiento"] for e in generados}):
        destino = ajustes.GENERADOS / "muestras" / mov_id
        destino.mkdir(parents=True, exist_ok=True)
        for viejo in destino.glob("*"):
            viejo.unlink()
        propias = [e for e in generados if e["movimiento"] == mov_id]
        primero = propias[0]["autor_id"]
        for e in [x for x in propias if x["autor_id"] == primero][:por_movimiento]:
            shutil.copy2(rutas[e["id"]], destino / rutas[e["id"]].name)
