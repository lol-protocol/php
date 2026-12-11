"""La taxonomía: coherencia de motivos, ánimos y paletas, y los ids de Gutenberg."""
import yaml

from construccion.asignacion import combinacion
from plantillas import PALETAS
from qa import validar_taxonomia

from apoyo_generador import ANIMOS, CONFIG, ESCENAS, MOTIVOS, RAIZ


def test_taxonomia_coherente():
    assert validar_taxonomia(CONFIG, MOTIVOS, ANIMOS, ESCENAS, PALETAS) == []


def test_taxonomia_rechaza_verificado_sin_id_y_motivo_inexistente():
    import copy
    malo = copy.deepcopy(CONFIG)
    obra = malo["movimientos"][0]["autores"][0]["obras"][0]
    obra["gutenberg"]["estado"] = "verificado"
    obra["motivo"] = "dragon"
    assert len(validar_taxonomia(malo, MOTIVOS, ANIMOS, ESCENAS, PALETAS)) == 2


def test_taxonomia_rechaza_motivos_incoherentes():
    import copy
    malo = copy.deepcopy(CONFIG)
    obra = malo["movimientos"][0]["autores"][0]["obras"][0]
    obra.update(motivo="velero", animo="pastoral")  # velero exige escena marina
    assert any("exige escena" in p for p in validar_taxonomia(malo, MOTIVOS, ANIMOS, ESCENAS, PALETAS))
    obra.update(motivo="luna", animo="auroral")  # luna exige ánimo nocturno
    assert any("exige ánimo" in p for p in validar_taxonomia(malo, MOTIVOS, ANIMOS, ESCENAS, PALETAS))


def test_la_paleta_respeta_el_animo():
    for mov in CONFIG["movimientos"]:
        for autor in mov["autores"]:
            for v, obra in enumerate(autor["obras"], 1):
                assert combinacion(mov, autor, v, ANIMOS)[1] in ANIMOS[obra["animo"]]


def test_informe_gutenberg_con_respuesta_simulada():
    import verificar_gutenberg as vg
    falso = [{"id": 1, "title": "Rimas", "languages": ["es"],
              "authors": [{"name": "Bécquer, Gustavo Adolfo", "birth_year": 1836, "death_year": 1870}]}]
    texto = vg.informe(CONFIG, "romanticismo", buscar=lambda nombre: falso)
    assert "| 1 | Rimas | es | Bécquer, Gustavo Adolfo (1836–1870) |" in texto


def test_gutenberg_no_disponible_no_lleva_id():
    import copy
    malo = copy.deepcopy(CONFIG)
    obra = malo["movimientos"][0]["autores"][0]["obras"][0]
    obra["gutenberg"] = {"id": None, "estado": "no_disponible"}
    assert validar_taxonomia(malo, MOTIVOS, ANIMOS, ESCENAS, PALETAS) == []
    obra["gutenberg"] = {"id": 123, "estado": "no_disponible"}
    assert any("no_disponible" in p for p in validar_taxonomia(malo, MOTIVOS, ANIMOS, ESCENAS, PALETAS))


def test_los_ids_de_autor_repetidos_son_solo_los_conocidos():
    """Varias tablas se indexan por el id del autor a secas (catalog/titulos-originales.yaml, `lengua_por_autor` de
    regiones.yaml): dos autores con el mismo id compartirían entradas. Hoy solo se repite `eliot` (George Eliot en
    Realismo y T. S. Eliot en Vanguardias), sin entradas en esas tablas y con la misma lengua; renombrar uno cambiaría
    los ids de sus 10 piezas y sus hashes. Un id nuevo repetido debe elegirse distinto."""
    from collections import Counter
    ids = Counter(a["id"] for m in CONFIG["movimientos"] for a in m["autores"])
    assert {k for k, n in ids.items() if n > 1} == {"eliot"}
    titulos = yaml.safe_load((RAIZ / "catalog" / "titulos-originales.yaml").read_text(encoding="utf-8")) or {}
    assert "eliot" not in titulos.get("autores", titulos)
