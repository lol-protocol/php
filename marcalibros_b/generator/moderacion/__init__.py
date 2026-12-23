"""Moderación de los diseños de usuario y borrado de imágenes en cascada.

Un diseño nace `privado`. Para compartirlo, el dueño lo pide (`pedir_publicacion`): las reglas automáticas
(`evaluar`) lo rechazan, lo aprueban o lo mandan a la cola de revisión humana (`cola`, `aprobar`, `rechazar`).
Solo `aprobar` lo deja `compartido`, y rechazarlo lo devuelve a `privado` con el motivo. Los diseños no se
editan: si se corrige algo, se crea otro (`guardar` no acepta un id que ya existe ni un diseño ya moderado).

Las imágenes subidas pueden estar en uso por diseños (propios o compartidos): `borrar_imagen` avisa de cuáles
antes de borrar y, con `forzar`, los borra también (las marcas guardadas en un texto no se tocan: solo
referencian el diseño por id, y `resolver_diseno` las resuelve a un diseño existente o a ninguno)."""
from .reglas import ErrorModeracion, reglas, ENLACE, CORREO, TELEFONO, ahora_utc, revisar_texto, evaluar
from .disenos import AlmacenDisenos, pedir_publicacion, cola, aprobar, rechazar
from .imagenes import usos_de_imagen, borrar_imagen, resolver_diseno

__all__ = ["ErrorModeracion", "reglas", "ENLACE", "CORREO", "TELEFONO", "ahora_utc", "revisar_texto", "evaluar", "AlmacenDisenos", "pedir_publicacion", "cola", "aprobar", "rechazar", "usos_de_imagen", "borrar_imagen", "resolver_diseno"]
