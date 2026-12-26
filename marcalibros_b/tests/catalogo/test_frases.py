"""Las frases de las piezas: dominio público, reparto, autoría y firma."""

import pytest
from construccion.frases import cargar_frases, elegir_frase

from apoyo_generador import CONFIG
from nucleo.piezas import id_de_pieza
from nucleo.rutas import RAIZ, del_manifest


def test_frases_en_dominio_publico_y_dibujables():
    import texto
    from qa import validar_frases
    datos = cargar_frases()
    assert validar_frases(datos, texto.soporta) == []
    for lista in datos["movimientos"].values():
        for q in lista:
            _, alto = texto.componer(q["texto"], "" if q.get("original") else q["autor"], (16, 440, 184, 860), idioma=q.get("idioma"))
            assert alto <= 380, f"«{q['texto']}» no cabe en la franja"


def test_una_autoria_con_derechos_se_rechaza():
    import texto
    from qa import validar_frases
    datos = {"movimientos": {"x": [{"texto": "hola", "autor": "A", "obra": "o", "idioma": "es", "muerte": 2014, "estado": "sin_verificar"}]}}
    assert any("derechos" in p for p in validar_frases(datos, texto.soporta))


def test_reparto_de_frases_es_reproducible_y_ronda_la_mitad():
    frases = cargar_frases()
    ids = [id_de_pieza(m["id"], a["id"], v) for m in CONFIG["movimientos"] for a in m["autores"] for v in range(1, 11)]
    primera = [elegir_frase(i, i.split("-")[0], frases) is not None for i in ids]
    assert primera == [elegir_frase(i, i.split("-")[0], frases) is not None for i in ids]
    assert 0.4 < sum(primera) / len(primera) < 0.6


def test_realismo_magico_solo_lleva_frases_originales():
    import texto
    from qa import validar_frases
    frases = cargar_frases()
    lista = frases["movimientos"]["realismo-magico"]
    assert len(lista) >= 12 and all(q["original"] and q["autor"] == "Marcalibros" for q in lista)
    assert validar_frases(frases, texto.soporta) == []
    # una «original» que cite a un autor real se rechaza
    mala = {"movimientos": {"x": [{"texto": "hola", "autor": "Gabriel García Márquez", "obra": "o", "idioma": "es", "original": True, "estado": "original"}]}}
    assert validar_frases(mala, texto.soporta)


@pytest.mark.lento  # lee los SVG de salida/: hay que haber generado el catálogo
def test_las_piezas_con_frase_la_llevan_dibujada():
    manifiesto = del_manifest()
    con = [e for e in manifiesto["entradas"] if e.get("frase")]
    assert 0.4 < len(con) / len(manifiesto["entradas"]) < 0.6  # alrededor de la mitad de las piezas
    for e in con[:25]:
        svg = (RAIZ / e["archivo"]).read_text(encoding="utf-8") if e["formato"] == "svg" else None
        if svg:
            assert "<use " in svg and "fill-rule" in svg, e["id"]


def test_frases_originales_van_sin_firma_y_las_demas_firmadas():
    import texto
    manifiesto = del_manifest()
    for e in manifiesto["entradas"]:
        if e.get("frase"):
            assert e["frase"]["firmada"] == (e["movimiento"] not in ("realismo-magico", "surrealismo")), e["id"]  # solo estos llevan frases originales
    solo, _ = texto.componer("Lee despacio", "", (16, 440, 184, 860))
    con, _ = texto.componer("Lee despacio", "Yo", (16, 440, 184, 860))
    assert len(solo) == 1 and len(con) == 2  # sin autoría no hay segundo bloque


def test_la_proporcion_de_frases_por_movimiento():
    frases = cargar_frases()
    por_mov = frases["reparto"].get("proporcion_por_movimiento", {})
    ids = {m["id"] for m in CONFIG["movimientos"]}
    assert set(por_mov) <= ids and all(0 <= p <= 1 for p in por_mov.values())
    for mov, proporcion in por_mov.items():
        piezas = [id_de_pieza(mov, a["id"], v) for m in CONFIG["movimientos"] if m["id"] == mov for a in m["autores"] for v in range(1, 11)]
        con = [elegir_frase(i, mov, frases) for i in piezas]
        usadas = [f["texto"] for f in con if f]
        assert abs(len(usadas) / len(piezas) - proporcion) < 0.1, (mov, len(usadas))
        # el objetivo: ninguna frase se repite mucho más que la media
        repeticion = max(usadas.count(t) for t in set(usadas))
        assert repeticion <= 2 * len(usadas) / len(set(usadas)) + 1, (mov, repeticion)
