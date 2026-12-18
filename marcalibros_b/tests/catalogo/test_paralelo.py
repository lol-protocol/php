"""Generación en paralelo: el bloqueo de los archivos compartidos y el orquestador (rápidas, sin generar piezas)."""
import os
import subprocess
import time
import construir_paralelo
import threading
from construccion.cache import bloqueo_de_cache, cargar_cache, guardar_cache, guardar_cache_mezclando
from apoyo_paralelo import pieza_de_prueba, catalogo  # noqa: F401  (fixture de pytest)

def test_la_cache_mezclada_no_pisa_los_otros_movimientos(catalogo):
    guardar_cache({"a-1": pieza_de_prueba("a", 1), "a-2": pieza_de_prueba("a", 2), "b-1": pieza_de_prueba("b", 1)})
    guardar_cache_mezclando({"a-3": pieza_de_prueba("a", 3)}, {"a"})  # a se regenera: a-1 y a-2 ya no valen
    assert sorted(cargar_cache()) == ["a-3", "b-1"]
    guardar_cache_mezclando({"b-2": pieza_de_prueba("b", 2)}, {"b"})  # otro proceso, otro movimiento
    assert sorted(cargar_cache()) == ["a-3", "b-2"]


def test_el_bloqueo_evita_que_dos_hilos_se_pisen(catalogo):
    contador = catalogo / "contador.txt"
    contador.write_text("0")

    def sumar():
        for _ in range(15):
            with bloqueo_de_cache(espera=0.001):
                n = int(contador.read_text())  # leer-modificar-escribir: sin bloqueo se pierden sumas
                time.sleep(0.0005)
                contador.write_text(str(n + 1))

    hilos = [threading.Thread(target=sumar) for _ in range(6)]
    [h.start() for h in hilos]
    [h.join() for h in hilos]
    assert int(contador.read_text()) == 90
    assert not (catalogo / ".cache" / "catalogo.lock").exists()  # se libera siempre


def test_un_bloqueo_viejo_de_un_proceso_caido_se_retira(catalogo):
    lock = catalogo / ".cache" / "catalogo.lock"
    lock.parent.mkdir(parents=True)
    lock.write_text("")
    viejo = time.time() - 3600
    os.utime(lock, (viejo, viejo))
    with bloqueo_de_cache(espera=0.001, caduca=60):
        assert lock.exists()  # ahora es el nuestro
    assert not lock.exists()


def test_las_ordenes_son_una_por_movimiento():
    ids = construir_paralelo.movimientos()
    assert len(ids) == 15 and ids[0] == "romanticismo"
    ordenes = construir_paralelo.ordenes(ids)
    assert all(o[-2:] == ["--movimiento", i] for i, o in ordenes.items())
    assert "--forzar" in construir_paralelo.ordenes(["gotico"], forzar=True)["gotico"]
    assert "--forzar" not in ordenes["gotico"]


def test_si_un_movimiento_falla_el_orquestador_devuelve_error(monkeypatch, capsys):
    def falso(orden, **_):
        return subprocess.CompletedProcess(orden, 1 if orden[-1] == "gotico" else 0, stdout="salida", stderr="")

    monkeypatch.setattr(construir_paralelo.subprocess, "run", falso)
    assert construir_paralelo.main(["--procesos", "3"]) == 1
    salida = capsys.readouterr().out
    assert "con errores: gotico" in salida and "14 de 15" in salida
    monkeypatch.setattr(construir_paralelo.subprocess, "run", lambda o, **_: subprocess.CompletedProcess(o, 0, "", ""))
    assert construir_paralelo.main(["--procesos", "3"]) == 0
