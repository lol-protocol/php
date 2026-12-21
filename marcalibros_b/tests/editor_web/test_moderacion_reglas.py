"""Las reglas de texto, los veredictos y la publicación automática."""
import modelo
import moderacion as mod
import pytest

from apoyo_moderacion import PIEZAS, diseno_de_prueba, almacen  # noqa: F401  (fixture de pytest)


@pytest.mark.parametrize("texto,esperado", [
    ("Lee despacio.", []),
    ("Visita www.ejemplo.com", ["enlace"]),
    ("https://x.org/a", ["enlace"]),
    ("escríbeme a yo@correo.com", ["correo"]),
    ("llama al +34 612 345 678", ["telefono"]),
    ("una de MARCALIBROS", ["suplantacion"]),
    ("Plataforma  POS oficial", ["suplantacion"]),
    ("HOLA A TODOS LOS AMIGOS", ["mayusculas"]),
    ("holaaaaaaaaaaa", ["repeticion"]),
    ("Año 1984, página 12 y 15", []),  # números sueltos no son un teléfono
])
def test_reglas_de_texto(texto, esperado):
    assert mod.revisar_texto(texto) == esperado


def test_veredictos(almacen):
    assert mod.evaluar(diseno_de_prueba()) == {"veredicto": "aprobar", "motivos": []}
    v = mod.evaluar(diseno_de_prueba(frase="mira www.x.com"))
    assert v == {"veredicto": "rechazar", "motivos": ["enlace"]}
    v = mod.evaluar(diseno_de_prueba(fondo={"tipo": "imagen", "imagen": "a" * 32, "recorte": {"x": 0, "y": 0, "ancho": 100, "alto": 700}}))
    assert v == {"veredicto": "revision", "motivos": ["imagen_propia"]}
    assert mod.evaluar(diseno_de_prueba(frase="TODO EN MAYÚSCULAS AQUÍ"))["veredicto"] == "revision"
    # el gancho solo manda a revisión; no aprueba ni rechaza solo
    assert mod.evaluar(diseno_de_prueba(), clasificador=lambda d: ["contenido_sensible"]) == {"veredicto": "revision", "motivos": ["contenido_sensible"]}
    assert mod.evaluar(diseno_de_prueba(frase="www.x.com"), clasificador=lambda d: ["x"])["veredicto"] == "rechazar"


def test_el_almacen_valida_y_solo_guarda_disenos_de_usuario(almacen):
    almacen.guardar(diseno_de_prueba())
    assert almacen.obtener("usr:" + "ab" * 16)["propietario"] == "u1"
    with pytest.raises(mod.ErrorModeracion, match="no válido"):
        almacen.guardar({**diseno_de_prueba(), "html": "<b>"})
    with pytest.raises(mod.ErrorModeracion, match="solo se guardan"):
        almacen.guardar({"id": "cat:romanticismo-becquer-01", "origen": "catalogo", "version": 1, "pieza": "romanticismo-becquer-01"})


def test_publicacion_automatica_y_rechazo_automatico(almacen):
    almacen.guardar(diseno_de_prueba("11" * 16))
    doc, v = mod.pedir_publicacion(almacen, "usr:" + "11" * 16, "u1")
    assert v["veredicto"] == "aprobar" and doc["visibilidad"] == "compartido" and doc["moderacion"] == "aprobado"
    almacen.guardar(diseno_de_prueba("22" * 16, frase="escríbeme a yo@correo.com"))
    doc, v = mod.pedir_publicacion(almacen, "usr:" + "22" * 16, "u1")
    assert doc["moderacion"] == "rechazado" and doc["visibilidad"] == "privado" and doc["moderacion_motivo"] == "correo"
    assert modelo.validar_diseno(doc, PIEZAS) == []
    with pytest.raises(mod.ErrorModeracion, match="ya está"):
        mod.pedir_publicacion(almacen, "usr:" + "11" * 16, "u1")
    with pytest.raises(mod.ErrorModeracion, match="desconocido"):
        mod.pedir_publicacion(almacen, "usr:" + "11" * 16, "otra")  # no es suyo
