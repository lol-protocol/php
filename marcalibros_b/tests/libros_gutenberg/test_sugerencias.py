"""Sugerencias de piezas para un libro: por Gutenberg y por metadatos (autor, años y títulos originales)."""
import modelo

from apoyo_modelo import MANIFIESTO, PIEZAS, RAIZ


def test_sugerencias_solo_con_id_verificado():
    # hoy todo está sin_verificar: el lector no sugiere nada hasta comprobar los ids
    assert modelo.sugerencias_por_gutenberg(MANIFIESTO) == {}
    falso = {"entradas": [{"id": "romanticismo-becquer-01", "gutenberg_estado": "verificado", "gutenberg_id": 1234},
                          {"id": "romanticismo-becquer-02", "gutenberg_estado": "sin_verificar", "gutenberg_id": 99},
                          {"id": "realismo-magico-rulfo-01", "gutenberg_estado": "no_disponible", "gutenberg_id": None}]}
    assert modelo.sugerencias_por_gutenberg(falso) == {"1234": ["cat:romanticismo-becquer-01"]}


def test_sugerencias_por_metadatos_reconocen_autor_y_obra():
    config = __import__("yaml").safe_load((RAIZ / "catalog" / "taxonomia.yaml").read_text(encoding="utf-8"))
    libro = {"title": "Rimas", "authors": [{"name": "Bécquer, Gustavo Adolfo", "birth_year": 1836, "death_year": 1870}]}
    s = modelo.sugerencias_por_metadatos(libro, config)
    assert s and all(x["diseno"].startswith("cat:romanticismo-becquer-") for x in s)
    assert len(s) == 10
    # el título que se parece a una obra del catálogo pone esa pieza primero
    libro["title"] = "El monte de las ánimas"
    primero = modelo.sugerencias_por_metadatos(libro, config)[0]
    assert primero["nivel"] == "obra" and primero["diseno"] == "cat:romanticismo-becquer-02"
    # los diseños sugeridos existen en el manifest
    assert all(x["diseno"][4:] in PIEZAS for x in s)


def test_sugerencias_por_metadatos_no_confunden_autores():
    config = __import__("yaml").safe_load((RAIZ / "catalog" / "taxonomia.yaml").read_text(encoding="utf-8"))
    # mismo apellido, otros años: no es Poe ni Dickens
    assert modelo.sugerencias_por_metadatos({"title": "x", "authors": [{"name": "Poe, Alguien", "birth_year": 1950, "death_year": 2010}]}, config) == []
    assert modelo.sugerencias_por_metadatos({"title": "x", "authors": [{"name": "Anónimo"}]}, config) == []
    # Poe, en el orden de Gutendex
    poe = modelo.sugerencias_por_metadatos({"title": "x", "authors": [{"name": "Poe, Edgar Allan", "birth_year": 1809, "death_year": 1849}]}, config)
    assert poe and all("-poe-" in x["diseno"] for x in poe)
    # otra grafía (Virgil / Virgilio) se reconoce por prefijo y años a. C.; un nombre suelto sin años no basta (Homer)
    homero = modelo.sugerencias_por_metadatos({"title": "The Iliad", "authors": [{"name": "Homer"}]}, config)
    assert homero == []  # sin años ni nombre completo: un solo nombre no basta
    virgilio = modelo.sugerencias_por_metadatos({"title": "Aeneid", "authors": [{"name": "Virgil", "birth_year": -70, "death_year": -19}]}, config)
    assert len(virgilio) == 10 and all("-virgilio-" in x["diseno"] for x in virgilio)  # Virgil ~ Virgilio, y los años a. C. coinciden


def test_titulos_en_idioma_original_reconocen_la_obra():
    config = __import__("yaml").safe_load((RAIZ / "catalog" / "taxonomia.yaml").read_text(encoding="utf-8"))
    poe = {"name": "Poe, Edgar Allan", "birth_year": 1809, "death_year": 1849}
    primero = modelo.sugerencias_por_metadatos({"title": "The Raven", "authors": [poe]}, config)[0]
    assert primero == {"diseno": "cat:romanticismo-poe-01", "nivel": "obra"}
    usher = modelo.sugerencias_por_metadatos({"title": "The Fall of the House of Usher", "authors": [poe]}, config)[0]
    assert usher["diseno"] == "cat:romanticismo-poe-03" and usher["nivel"] == "obra"
    # un título con subtítulo y un tema «de» la obra (La criatura en el bosque, de Frankenstein) también
    shelley = {"name": "Shelley, Mary Wollstonecraft", "birth_year": 1797, "death_year": 1851}
    s = modelo.sugerencias_por_metadatos({"title": "Frankenstein; Or, The Modern Prometheus", "authors": [shelley]}, config)
    assert [x["nivel"] for x in s[:5]] == ["obra"] * 5 and s[0]["diseno"] == "cat:gotico-shelley-mary-01"
    # Dracula (sin tilde) ~ Drácula; un título cualquiera no sube ninguna obra
    stoker = {"name": "Stoker, Bram", "birth_year": 1847, "death_year": 1912}
    assert modelo.sugerencias_por_metadatos({"title": "Dracula", "authors": [stoker]}, config)[0]["nivel"] == "obra"
    assert all(x["nivel"] == "autor" for x in modelo.sugerencias_por_metadatos({"title": "A Different Book", "authors": [stoker]}, config))


def test_los_titulos_originales_apuntan_a_obras_que_existen():
    config = __import__("yaml").safe_load((RAIZ / "catalog" / "taxonomia.yaml").read_text(encoding="utf-8"))
    ids = {a["id"]: {o["id"] for o in a["obras"]} for m in config["movimientos"] for a in m["autores"]}
    for autor, obras in modelo.cargar_titulos_originales().items():
        assert autor in ids, autor
        for obra, titulos in obras.items():
            assert obra in ids[autor], f"{autor}/{obra}"
            assert titulos and all(isinstance(t, str) and t for t in titulos), f"{autor}/{obra}"


def test_informe_de_candidatos_filtra_por_autor_y_marca_las_obras():
    import verificar_gutenberg
    config = __import__("yaml").safe_load((RAIZ / "catalog" / "taxonomia.yaml").read_text(encoding="utf-8"))
    poe = {"id": 2147, "title": "The Raven", "languages": ["en"], "authors": [{"name": "Poe, Edgar Allan", "birth_year": 1809, "death_year": 1849}]}
    otro = {"id": 99, "title": "Poe Studies", "languages": ["en"], "authors": [{"name": "Smith, Jane", "birth_year": 1900, "death_year": 1990}]}
    informe = verificar_gutenberg.informe(config, "romanticismo", buscar=lambda nombre: [poe, otro] if "Poe" in nombre else [])
    bloque = informe.split("## Edgar Allan Poe")[1].split("##")[0]
    assert "1 del autor, 1 descartados" in bloque
    assert "| 2147 | The Raven | en | Poe, Edgar Allan (1809–1849) | El cuervo |" in bloque
    assert "Poe Studies" not in bloque


def test_un_tema_de_una_obra_encuentra_su_obra_base():
    config = __import__("yaml").safe_load((RAIZ / "catalog" / "taxonomia.yaml").read_text(encoding="utf-8"))
    mary = next(a for m in config["movimientos"] if m["id"] == "gotico" for a in m["autores"] if a["id"] == "shelley-mary")
    assert mary["obras"][modelo.obra_base(mary, "Frankenstein")]["id"] == "frankenstein-o-el-moderno-prometeo"
    stoker = next(a for m in config["movimientos"] if m["id"] == "gotico" for a in m["autores"] if a["id"] == "stoker")
    assert stoker["obras"][modelo.obra_base(stoker, "Drácula")]["id"] == "dracula"  # título igual: gana la exacta
    assert modelo.obra_base(stoker, "Una obra inexistente") is None
    # los temas «de» del catálogo tienen obra base salvo los sacados de una colección que no es una obra del catálogo
    sin_base = {(a["id"], o["de"]) for m in config["movimientos"] for a in m["autores"] for o in a["obras"]
                if o.get("de") and modelo.obra_base(a, o["de"]) is None}
    assert sin_base == {("galdos", "Episodios nacionales"), ("flaubert", "Tres cuentos")}
