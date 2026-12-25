"""Una pieza sin semilla válida: el build lo dice, sale con error y no la deja en la caché como si fuera buena."""
import construir
from apoyo_incremental import MOV, catalogo  # noqa: F401
from construccion import ajustes, proceso
from construccion.cache import cargar_cache
from construccion.pieza import construir as construir_pieza


def test_una_pieza_fallida_da_error_tambien_en_la_siguiente_ejecucion(catalogo, monkeypatch, capsys):  # noqa: F811
    elegir = proceso.elegir_pieza

    def fallar_la_segunda(config, mov, autor, v, animos, previas):
        if v != 2:
            return elegir(config, mov, autor, v, animos, previas)
        entrada, esc = construir_pieza(config, mov, autor, v, 0, animos)
        return entrada, esc, elegir(config, mov, autor, v, animos, previas)[2], 0, "no queda hueco para la franja de texto"

    monkeypatch.setattr(proceso, "elegir_pieza", fallar_la_segunda)
    for _ in range(2):
        assert construir.main(["--movimiento", MOV]) == 1
        assert "no queda hueco" in capsys.readouterr().out
    assert len(cargar_cache()) == 3 and (ajustes.GENERADOS / "manifest.json").exists()
