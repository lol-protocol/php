"""Los diseños publicados y la cola de revisión: pedir publicación, aprobar y rechazar."""
import modelo
from modelo.almacen import Documentos

from .reglas import ErrorModeracion, ahora_utc, evaluar


class AlmacenDisenos:
    """Diseños de usuario guardados (id → documento), validados con el esquema al guardarlos."""

    def __init__(self, ruta, piezas=None):
        self._docs = Documentos(ruta)
        self.piezas = piezas  # ids del manifest, para validar las plantillas

    def guardar(self, doc):
        errores = modelo.validar_diseno(doc, self.piezas)
        if errores:
            raise ErrorModeracion("diseño no válido: " + "; ".join(errores))
        if doc["origen"] != "usuario":
            raise ErrorModeracion("solo se guardan diseños de usuario (los del catálogo vienen del manifest)")
        if "moderacion" in doc or doc.get("visibilidad") == "compartido":  # si no, quien lo manda se aprobaría solo
            raise ErrorModeracion("un diseño nuevo nace privado y sin moderar: para compartirlo, pedir_publicacion")
        with self._docs.editar() as docs:
            if doc["id"] in docs:  # si no, se cambiaría el contenido de uno ya aprobado (o el de otra persona)
                raise ErrorModeracion("ya existe un diseño con ese id")
            docs[doc["id"]] = doc

    def obtener(self, ident):
        return self._docs.leer().get(ident)

    def todos(self):
        return list(self._docs.leer().values())

    def borrar(self, ident):
        with self._docs.editar() as docs:
            return docs.pop(ident, None) is not None

    def _cambiar(self, ident, cambios):
        with self._docs.editar() as docs:
            if ident not in docs:
                raise ErrorModeracion("diseño desconocido")
            nuevo = {k: v for k, v in {**docs[ident], **cambios}.items() if v is not None}  # None quita el campo
            errores = modelo.validar_diseno(nuevo, self.piezas)
            if errores:
                raise ErrorModeracion("el cambio deja el diseño no válido: " + "; ".join(errores))
            docs[ident] = nuevo
            return nuevo


def pedir_publicacion(almacen, ident, usuario, clasificador=None):
    """El dueño pide compartir un diseño privado. Devuelve el diseño y el veredicto de las reglas:
    rechazar → queda rechazado con los motivos; aprobar → queda compartido; revisión → pendiente de una persona."""
    doc = almacen.obtener(ident)
    if doc is None or doc["propietario"] != usuario:
        raise ErrorModeracion("diseño desconocido")
    if doc.get("moderacion") in ("pendiente", "aprobado"):
        raise ErrorModeracion("el diseño ya está " + ("pendiente de revisión" if doc["moderacion"] == "pendiente" else "compartido"))
    veredicto = evaluar(doc, clasificador)
    if veredicto["veredicto"] == "rechazar":
        nuevo = almacen._cambiar(ident, {"moderacion": "rechazado", "visibilidad": "privado", "revisado": ahora_utc(),
                                         "moderacion_motivo": ", ".join(veredicto["motivos"])})
    elif veredicto["veredicto"] == "aprobar":
        nuevo = almacen._cambiar(ident, {"moderacion": "aprobado", "visibilidad": "compartido", "revisado": ahora_utc(),
                                         "moderacion_motivo": None})  # sin el motivo de un rechazo anterior
    else:
        nuevo = almacen._cambiar(ident, {"moderacion": "pendiente", "visibilidad": "privado",
                                         "moderacion_motivo": ", ".join(veredicto["motivos"])})
    return nuevo, veredicto


def cola(almacen):
    """Diseños pendientes de revisión humana, del más antiguo al más reciente."""
    return sorted((d for d in almacen.todos() if d.get("moderacion") == "pendiente"), key=lambda d: d["creado"])


def _exigir_pendiente(almacen, ident, accion):
    doc = almacen.obtener(ident)
    if doc is None or doc.get("moderacion") != "pendiente":
        raise ErrorModeracion(f"solo se {accion} un diseño pendiente de revisión")


def aprobar(almacen, ident):
    _exigir_pendiente(almacen, ident, "aprueba")
    return almacen._cambiar(ident, {"moderacion": "aprobado", "visibilidad": "compartido", "revisado": ahora_utc()})


def rechazar(almacen, ident, motivo):
    _exigir_pendiente(almacen, ident, "rechaza")
    if not motivo.strip():
        raise ErrorModeracion("hace falta un motivo para rechazar")
    return almacen._cambiar(ident, {"moderacion": "rechazado", "visibilidad": "privado", "revisado": ahora_utc(),
                                    "moderacion_motivo": motivo.strip()[:200]})
