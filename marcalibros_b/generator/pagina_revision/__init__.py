"""La página de revisión del catálogo: los datos de las piezas y su HTML (web/) con todo dentro."""
from .datos import datos, ids_por_movimiento
from .pagina import pagina_con_datos

__all__ = ["datos", "ids_por_movimiento", "pagina_con_datos"]
