"""La caché se lee entera aunque otro proceso la esté reescribiendo."""
import threading
from construccion.cache import cargar_cache, guardar_cache

from apoyo_paralelo import pieza_de_prueba, catalogo  # noqa: F401  (fixture de pytest)


def test_leer_la_cache_mientras_otro_proceso_la_escribe_nunca_falla(catalogo):
    """Regresión de la CI: un proceso que arrancaba leía piezas.json justo cuando otro lo reescribía y veía el
    archivo vacío (JSONDecodeError). La escritura es atómica: se lee siempre el contenido viejo o el nuevo."""
    grande = {f"m-{n}": pieza_de_prueba("m", n) for n in range(4000)}
    guardar_cache(grande)
    fin = threading.Event()
    errores = []

    def escribir():
        while not fin.is_set():
            guardar_cache(grande)

    def leer():
        for _ in range(300):
            try:
                assert len(cargar_cache()) == 4000
            except Exception as e:  # noqa: BLE001
                errores.append(repr(e))
                break

    escritor = threading.Thread(target=escribir)
    escritor.start()
    leer()
    fin.set()
    escritor.join()
    assert errores == []
    assert not list(catalogo.glob(".cache/*.tmp"))  # no quedan temporales
