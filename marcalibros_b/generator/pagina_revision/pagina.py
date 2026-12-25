"""El HTML de la página de revisión: web/index.html con sus estilos, sus scripts y los datos dentro."""
import json
from pathlib import Path

from datos_editor.incrustar import incrustar

WEB = Path(__file__).with_name("web")
HUECO = "/*__DATOS__*/null"


def pagina_con_datos(datos):
    """Un solo archivo. En el JSON cada `<` va escapado: un título con «</script>» no puede cerrar el script."""
    html = incrustar((WEB / "index.html").read_text(encoding="utf-8"), WEB)
    if HUECO not in html:
        raise ValueError(f"web/index.html no tiene el hueco de los datos ({HUECO})")
    return html.replace(HUECO, json.dumps(datos, ensure_ascii=False, separators=(",", ":")).replace("<", "\\u003c"), 1)
